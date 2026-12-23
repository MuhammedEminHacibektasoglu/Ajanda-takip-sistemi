<?php
// E-posta özeti (cron): bugünün notları + gecikenler + önümüzdeki N gün + son 24 saatin okunmamış hatırlatıcıları.
// Kimler: durumu aktif, e-postası doğrulanmış, eposta_acik = 1, sıklığı kapalı olmayan kullanıcılar.
// Ne zaman: kullanıcının saat diliminde gönderim_saati geçmiş ve o günün özeti henüz gönderilmemişse (son_ozet, UTC);
// haftalıkta yalnızca pazartesi. Boş özet gönderilmez (o gün kapanır).
// Idempotent: son_ozet önce "sahiplenilir" (UPDATE ... WHERE son_ozet < günün başı, satır sayısı 1 ise devam), sonra e-posta gider;
// sahiplenmeden sonra e-posta gitmeden önce gelen HER hata (istisna dahil) ve gönderim başarısızlığı eski değeri geri yazar,
// sonraki çalıştırmada yeniden denenir (e-posta gittikten sonraki bir hata geri yazmaz: çift özet gitmesin).
// Bir kullanıcıdaki hata diğerlerini durdurmaz. Zaman bütçesi: hepsiniGonder($simdi, $bitis) bitişi aşarsa kalan kullanıcılar
// bir sonraki çalıştırmaya kalır. Bellek koruması: her kullanıcıdan önce kullanılan bellek memory_limit'in %70'ini aşmışsa döngü kesilir
// (kalanlar sonraki çalıştırmaya). Ölümcül hatada (bellek dahil) cron'un kapanış işlevi sahiplenilmiş ama gönderilmemiş özeti
// sahiplenmeyiKurtar() ile geri alır.

class OzetEpostasi
{
    /** Bellek sınırının bu oranı aşılınca özet döngüsü kesilir. */
    private const BELLEK_ORANI = 0.7;

    /** Sahiplenilmiş ama e-postası henüz gönderilmemiş özet: [kullanıcı id, yazılan son_ozet, eski son_ozet]. Yoksa null. */
    private static ?array $bekleyen = null;

    private const AYLAR = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    private const GUNLER = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];

    /**
     * @param DateTimeImmutable $simdi şimdiki an (geliştirmede cron --simdi ile verilebilir)
     * @param float|null $bitis bu anı (microtime) aşan çalıştırma kalan kullanıcıları işlemeden durur
     * @return array{gonderilen:int, bos:int, atlanan:int, hata:int, ertelenen:int} ertelenen: bütçe yüzünden sonraki çalıştırmaya kalan
     */
    public static function hepsiniGonder(DateTimeImmutable $simdi, ?float $bitis = null): array
    {
        $s = Veritabani::baglan()->query(
            "SELECT k.id, k.eposta, k.ad, a.siklik, a.gonderim_saati, a.gun_sayisi, a.son_ozet
             FROM kullanicilar k JOIN bildirim_ayarlari a ON a.kullanici_id = k.id
             WHERE k.durum = 'aktif' AND k.eposta_dogrulandi = 1 AND a.eposta_acik = 1 AND a.siklik <> 'kapali'
             ORDER BY k.id"
        );
        $sonuc = ['gonderilen' => 0, 'bos' => 0, 'atlanan' => 0, 'hata' => 0, 'ertelenen' => 0];
        $kullanicilar = $s->fetchAll();
        foreach ($kullanicilar as $sira => $k) {
            if ($bitis !== null && microtime(true) > $bitis) {
                $sonuc['ertelenen'] = count($kullanicilar) - $sira;
                Gunluk::yaz('uyari', 'Özet e-postası zaman bütçesi aşıldı: ' . $sonuc['ertelenen'] . ' kullanıcı sonraki çalıştırmaya kaldı.', 'cron.log');
                break;
            }
            if (self::bellekDoluMu()) {
                $sonuc['ertelenen'] = count($kullanicilar) - $sira;
                Gunluk::yaz('uyari', 'Özet e-postası bellek sınırına yaklaşıldı (' . round(memory_get_usage(true) / 1048576) . ' MB / ' . ini_get('memory_limit')
                    . '): ' . $sonuc['ertelenen'] . ' kullanıcı sonraki çalıştırmaya kaldı.', 'cron.log');
                break;
            }
            try {
                $sonuc[self::kullaniciIcin($k, $simdi)]++;
            } catch (Throwable $hata) {
                $sonuc['hata']++;
                Gunluk::yaz('hata', 'Özet e-postası (kullanıcı ' . $k['id'] . '): ' . $hata->getMessage(), 'cron.log');
            } finally {
                self::$bekleyen = null;
            }
            gc_collect_cycles();
        }
        return $sonuc;
    }

    /** Kullanılan bellek memory_limit'in %70'ini aştı mı? memory_limit -1 (sınırsız) ise hiç. */
    private static function bellekDoluMu(): bool
    {
        $sinir = self::bayt((string) ini_get('memory_limit'));
        return $sinir > 0 && memory_get_usage(true) > $sinir * self::BELLEK_ORANI;
    }

    /** "128M" / "1G" / "-1" → bayt (sınırsız ya da tanınmayan için 0). */
    private static function bayt(string $deger): int
    {
        $deger = trim($deger);
        if ($deger === '' || $deger === '-1' || !preg_match('/^(\d+)\s*([KMG]?)$/i', $deger, $m)) {
            return 0;
        }
        return (int) $m[1] * ['' => 1, 'K' => 1024, 'M' => 1048576, 'G' => 1073741824][strtoupper($m[2])];
    }

    /**
     * Cron'un kapanış işlevi çağırır: ölümcül hata sahiplenmeden sonra e-posta gitmeden olduysa son_ozet eski değerine döner
     * (yoksa kullanıcının o günkü özeti sessizce kaybolurdu). Bekleyen yoksa hiçbir şey yapmaz.
     */
    public static function sahiplenmeyiKurtar(): bool
    {
        if (self::$bekleyen === null) {
            return false;
        }
        [$kid, $yazilan, $eski] = self::$bekleyen;
        self::$bekleyen = null;
        self::sahiplenmeyiGeriAl($kid, $yazilan, $eski);
        Gunluk::yaz('uyari', 'Özet sahiplenmesi kapanışta geri alındı (kullanıcı ' . $kid . ').', 'cron.log');
        return true;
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
        self::$bekleyen = [$kid, $simdiUtc, $k['son_ozet']];

        $gonderildi = false;
        try {
            $veri = self::icerik($kid, $tz, $bugun, max(1, min(30, (int) $k['gun_sayisi'])), $simdi);
            // Yalnızca eski geciken varsa da boştur: aynı sayı her gün postalanmaz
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
                self::sahiplenmeyiGeriAl($kid, $simdiUtc, $k['son_ozet']);   // sonraki çalıştırmada yeniden denenir
                return 'hata';
            }
            $gonderildi = true;
            self::$bekleyen = null;   // e-posta gitti: kapanışta geri alınmamalı (çift özet olmasın)
            if ($veri['hatirlatici_idleri']) {
                $yer = implode(',', array_fill(0, count($veri['hatirlatici_idleri']), '?'));
                Veritabani::baglan()->prepare("UPDATE bildirimler SET eposta_gonderildi = 1 WHERE kullanici_id = ? AND id IN ($yer)")
                    ->execute(array_merge([$kid], $veri['hatirlatici_idleri']));
            }
            return 'gonderilen';
        } catch (Throwable $hata) {
            // E-posta henüz gitmediyse sahiplenme geri alınır (yoksa kullanıcının o günkü özeti sessizce kaybolurdu)
            if (!$gonderildi) {
                self::sahiplenmeyiGeriAl($kid, $simdiUtc, $k['son_ozet']);
            }
            Gunluk::yaz('hata', 'Özet e-postası (kullanıcı ' . $kid . '): ' . $hata->getMessage() . ($gonderildi ? ' (e-posta gitti, son_ozet korundu)' : ' (son_ozet geri alındı)'), 'cron.log');
            return $gonderildi ? 'gonderilen' : 'hata';
        }
    }

    /** son_ozet'i, bu çalıştırmanın yazdığı değer hâlâ duruyorsa eski değerine döndürür (hata kendini yutmaz ama üstüne bir hata daha eklemez). */
    private static function sahiplenmeyiGeriAl(int $kid, string $simdiUtc, ?string $eski): void
    {
        try {
            Veritabani::baglan()->prepare('UPDATE bildirim_ayarlari SET son_ozet = ? WHERE kullanici_id = ? AND son_ozet = ?')
                ->execute([$eski, $kid, $simdiUtc]);
        } catch (Throwable $h) {
            Gunluk::yaz('hata', 'Özet sahiplenmesi geri alınamadı (kullanıcı ' . $kid . '): ' . $h->getMessage(), 'cron.log');
        }
    }

    /**
     * Özetin içeriği: tamamlanmamış notlar (tamamlananlar özete girmez).
     * @return array{bugun:array, gecikenler:array, eski_geciken:int, yaklasan:array, hatirlaticilar:array, hatirlatici_idleri:int[]}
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
            'eski_geciken' => $gk['eski_gecikenler']['toplam'],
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
        return $zaman . ' · ' . $o['baslik'] . ' (' . $o['liste_ad'] . ')' . ['', ' · düşük önem', ' · orta önem', ' · yüksek önem'][(int) $o['onem']];
    }

    /** Geciken not satırı: "Başlık (Liste) · 3 gün gecikti (8 Aralık)". */
    public static function gecikenSatiri(array $o): string
    {
        return $o['baslik'] . ' (' . $o['liste_ad'] . ') · ' . $o['gecikme_gun'] . ' gün gecikti (' . self::gunMetni(GelenKutusu::sonGun($o), false) . ')';
    }
}
