<?php
// E-posta özeti (cron): bugünün notları + gecikenler + önümüzdeki N gün + son 24 saatin okunmamış hatırlatıcıları.
// Kimler: durumu aktif, e-postası doğrulanmış, eposta_acik = 1, sıklığı kapalı olmayan kullanıcılar.
// Ne zaman: kullanıcının saat diliminde gönderim_saati geçmiş ve o günün özeti henüz gönderilmemişse (son_ozet, UTC);
// haftalıkta yalnızca pazartesi. Boş özet gönderilmez (o gün kapanır).
// Idempotent: son_ozet önce "sahiplenilir" (UPDATE ... WHERE son_ozet < günün başı, satır sayısı 1 ise devam), sonra e-posta gider;
// gönderim başarısızsa eski değer geri yazılır ve sonraki çalıştırmada yeniden denenir. Bir kullanıcıdaki hata diğerlerini durdurmaz.

class OzetEpostasi
{
    private const AYLAR = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    private const GUNLER = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];

    /**
     * @param DateTimeImmutable $simdi şimdiki an (geliştirmede cron --simdi ile verilebilir)
     * @return array{gonderilen:int, bos:int, atlanan:int, hata:int}
     */
    public static function hepsiniGonder(DateTimeImmutable $simdi): array
    {
        $s = Veritabani::baglan()->query(
            "SELECT k.id, k.eposta, k.ad, a.siklik, a.gonderim_saati, a.gun_sayisi, a.son_ozet
             FROM kullanicilar k JOIN bildirim_ayarlari a ON a.kullanici_id = k.id
             WHERE k.durum = 'aktif' AND k.eposta_dogrulandi = 1 AND a.eposta_acik = 1 AND a.siklik <> 'kapali'
             ORDER BY k.id"
        );
        $sonuc = ['gonderilen' => 0, 'bos' => 0, 'atlanan' => 0, 'hata' => 0];
        foreach ($s->fetchAll() as $k) {
            try {
                $sonuc[self::kullaniciIcin($k, $simdi)]++;
            } catch (Throwable $hata) {
                $sonuc['hata']++;
                Gunluk::yaz('hata', 'Özet e-postası (kullanıcı ' . $k['id'] . '): ' . $hata->getMessage(), 'cron.log');
            }
        }
        return $sonuc;
    }

    /** @return string 'gonderilen' | 'bos' | 'atlanan' | 'hata' */
    private static function kullaniciIcin(array $k, DateTimeImmutable $simdi): string
    {
        $kid = (int) $k['id'];
        $tz = Kullanici::saatDilimi($kid);
        $zone = new DateTimeZone($tz);
        $utc = new DateTimeZone('UTC');
        $yerel = $simdi->setTimezone($zone);
        $bugun = $yerel->format('Y-m-d');
        if ($k['siklik'] === 'haftalik' && $yerel->format('N') !== '1') {
            return 'atlanan';
        }
        $planli = new DateTimeImmutable($bugun . ' ' . substr($k['gonderim_saati'], 0, 5) . ':00', $zone);
        if ($yerel < $planli) {
            return 'atlanan';
        }
        // Günün (yerel gece yarısının) UTC karşılığı: son özet bundan önceyse bugünün özeti henüz gönderilmemiştir
        $gunBasi = (new DateTimeImmutable($bugun . ' 00:00:00', $zone))->setTimezone($utc)->format('Y-m-d H:i:s');
        $simdiUtc = $simdi->setTimezone($utc)->format('Y-m-d H:i:s');
        if ($k['son_ozet'] !== null && $k['son_ozet'] >= $gunBasi) {
            return 'atlanan';
        }
        $sahiplen = Veritabani::baglan()->prepare(
            'UPDATE bildirim_ayarlari SET son_ozet = ? WHERE kullanici_id = ? AND (son_ozet IS NULL OR son_ozet < ?)'
        );
        $sahiplen->execute([$simdiUtc, $kid, $gunBasi]);
        if ($sahiplen->rowCount() !== 1) {
            return 'atlanan';   // aynı anda başka bir çalıştırma sahiplendi
        }

        $veri = self::icerik($kid, $tz, $bugun, max(1, min(30, (int) $k['gun_sayisi'])), $simdi);
        if (!$veri['bugun'] && !$veri['gecikenler'] && !$veri['yaklasan'] && !$veri['hatirlaticilar']) {
            return 'bos';   // boş özet gönderilmez; son_ozet kalır, gün kapanır
        }
        [$metin, $html] = Gorunum::eposta('ozet', $veri + [
            'ad' => $k['ad'],
            'tarih_metni' => self::gunMetni($bugun, true),
            'haftalik' => $k['siklik'] === 'haftalik',
            'gelen_kutusu' => Yapilandirma::url('/gelen-kutusu'),
            'ayar_baglantisi' => Yapilandirma::url('/ayarlar/bildirimler'),
        ]);
        $konu = ($k['siklik'] === 'haftalik' ? 'Haftalık özet' : 'Günlük özet') . ' · ' . self::gunMetni($bugun, false);
        if (!Posta::gonder($k['eposta'], $konu, $metin, $html)) {
            // Gönderilemedi: eski değer geri yazılır, sonraki çalıştırmada yeniden denenir
            Veritabani::baglan()->prepare('UPDATE bildirim_ayarlari SET son_ozet = ? WHERE kullanici_id = ? AND son_ozet = ?')
                ->execute([$k['son_ozet'], $kid, $simdiUtc]);
            return 'hata';
        }
        if ($veri['hatirlatici_idleri']) {
            $yer = implode(',', array_fill(0, count($veri['hatirlatici_idleri']), '?'));
            Veritabani::baglan()->prepare("UPDATE bildirimler SET eposta_gonderildi = 1 WHERE kullanici_id = ? AND id IN ($yer)")
                ->execute(array_merge([$kid], $veri['hatirlatici_idleri']));
        }
        return 'gonderilen';
    }

    /**
     * Özetin içeriği: tamamlanmamış notlar (tamamlananlar özete girmez).
     * @return array{bugun:array, gecikenler:array, yaklasan:array, hatirlaticilar:array, hatirlatici_idleri:int[]}
     */
    public static function icerik(int $kullaniciId, string $tz, string $bugun, int $n, DateTimeImmutable $simdi): array
    {
        $gk = GelenKutusu::veri($kullaniciId, $tz, 'gun', $bugun, $bugun, $n);
        $acik = fn(array $notlar) => array_values(array_filter($notlar, fn(array $o) => !$o['tamamlandi']));
        $bugunNotlari = [];
        $yaklasan = [];
        foreach ($gk['gunler'] as $g) {
            $notlar = $acik($g['notlar']);
            if ($g['tarih'] === $bugun) {
                $bugunNotlari = $notlar;
            } elseif ($notlar) {
                $yaklasan[] = ['tarih_metni' => self::gunMetni($g['tarih'], true), 'notlar' => $notlar];
            }
        }
        $s = Veritabani::baglan()->prepare(
            "SELECT id, mesaj FROM bildirimler WHERE kullanici_id = ? AND tur = 'hatirlatici' AND okundu = 0 AND eposta_gonderildi = 0
               AND olusturma >= ? AND olusturma <= ? ORDER BY id"
        );
        $utc = new DateTimeZone('UTC');
        $s->execute([$kullaniciId, $simdi->setTimezone($utc)->modify('-24 hours')->format('Y-m-d H:i:s'), $simdi->setTimezone($utc)->format('Y-m-d H:i:s')]);
        $hat = $s->fetchAll();
        return [
            'bugun' => $bugunNotlari,
            'gecikenler' => $gk['gecikenler'],
            'yaklasan' => $yaklasan,
            'hatirlaticilar' => array_column($hat, 'mesaj'),
            'hatirlatici_idleri' => array_map('intval', array_column($hat, 'id')),
        ];
    }

    /** "10 Aralık 2026 Perşembe" ($gunAdiyla) ya da "10 Aralık 2026". */
    public static function gunMetni(string $tarih, bool $gunAdiyla): string
    {
        $d = new DateTimeImmutable($tarih, new DateTimeZone('UTC'));
        return (int) $d->format('j') . ' ' . self::AYLAR[(int) $d->format('n') - 1] . ' ' . $d->format('Y')
            . ($gunAdiyla ? ' ' . self::GUNLER[(int) $d->format('w')] : '');
    }

    /** Bir not satırı (düz metin): "08:30 – 10:00 · Başlık (Liste)"; saatsiz "Gün boyu", çok günlüğün son günü "Devam → 14:00". */
    public static function satir(array $o): string
    {
        $zaman = $o['aralik'] === null ? $o['saat_etiketi'] : (str_starts_with($o['aralik'], '→') ? 'Devam ' . $o['aralik'] : $o['aralik']);
        return $zaman . ' · ' . $o['baslik'] . ' (' . $o['liste_ad'] . ')' . ($o['onemli'] ? ' · önemli' : '');
    }

    /** Geciken not satırı: "Başlık (Liste) · 3 gün gecikti (8 Aralık)". */
    public static function gecikenSatiri(array $o): string
    {
        $son = $o['bitis_tarih'] ?? $o['tarih'];
        return $o['baslik'] . ' (' . $o['liste_ad'] . ') · ' . $o['gecikme_gun'] . ' gün gecikti (' . self::gunMetni($son, false) . ')';
    }
}
