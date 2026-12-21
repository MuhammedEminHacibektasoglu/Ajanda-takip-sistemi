<?php
// Gelen Kutusu verisi: bir gün (ya da hafta) için ana tarihli notlar, gecikenler ve önemli işaretliler.
// Tarih kuralı (belgeler/mimari-api.md §5b) Takvim::notlar() içindedir: saatli tarih kullanıcının saat diliminde, saatsiz tarih kaymadan okunur;
// buradaki gün hesapları 'Y-m-d' metinleri üzerinden (UTC takvim günü) yapılır, saat dilimi kayması olmaz.
// Aynı veri e-posta özetinde de kullanılır (OzetEpostasi).

class GelenKutusu
{
    public const GECIKEN_GUN = 30;    // gecikenler en çok bu kadar gün geriye bakar
    private const ONEMLI_SINIRI = 100;
    private const OZET_EN_COK = 3;    // kartta özetlenen eklenti sayısı

    /**
     * Sorgu dizgesinden görünüm ve referans günü çıkarır (geçersiz görünüm → gün, geçersiz tarih → bugün).
     * @return array{0:string, 1:string} [gorunum, ref]
     */
    public static function cozumle(array $get, string $bugun): array
    {
        $gorunum = ($get['gorunum'] ?? '') === 'hafta' ? 'hafta' : 'gun';
        $tarih = $get['tarih'] ?? '';
        $gecerli = is_string($tarih) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tarih, $e)
            && checkdate((int) $e[2], (int) $e[3], (int) $e[1]) && $e[1] >= 1971 && $e[1] <= 2099;
        return [$gorunum, $gecerli ? $tarih : $bugun];
    }

    /**
     * @param string $gorunum 'gun' | 'hafta'
     * @param string $ref     referans gün (kullanıcının saat diliminde 'Y-m-d')
     * @param string $bugun   kullanıcının saat diliminde bugün
     * @param int    $n       "yaklaşan" gün sayısı (gün görünümünde ref .. ref+N)
     * @return array{gorunum:string, tarih:string, bugun:string, gun_sayisi:int, gecikenler:array, gunler:array, onemli:array, kesildi:bool}
     *   kesildi: aralıktaki not sayısı Takvim::SINIR'ı aştı, liste eksik olabilir (arayüz uyarı gösterir)
     *   gunler: [{tarih, notlar:[öğe]}] (gün görünümünde yalnızca notu olan günler + referans gün; haftada 7 günün hepsi)
     *   öğe: takvim öğesi alanları + eklenti_ozeti, saat_etiketi ("Gün boyu"|"Devam"|"08:30"), aralik, gun_etiketi ("2/3. gün")
     */
    public static function veri(int $kullaniciId, string $tz, string $gorunum, string $ref, string $bugun, int $n): array
    {
        $utc = new DateTimeZone('UTC');
        $refGun = new DateTimeImmutable($ref, $utc);
        if ($gorunum === 'hafta') {
            $bas = $refGun->modify('monday this week');
            $bit = $bas->modify('+6 days');
            $gecikenVar = false;
        } else {
            $bas = $refGun;
            $bit = $refGun->modify("+$n days");
            $gecikenVar = $ref === $bugun;   // "Gecikenler" ve "Önemli" yalnızca bugünün gelen kutusunda
        }
        $oku = $gecikenVar ? $bas->modify('-' . self::GECIKEN_GUN . ' days') : $bas;
        $sorgu = Takvim::sorgula($kullaniciId, $tz, $oku->format('Y-m-d'), $bit->format('Y-m-d'));
        $ogeler = $sorgu['ogeler'];
        $ozetler = self::eklentiOzetleri(array_column($ogeler, 'id'), $kullaniciId, $tz);

        $gunler = [];
        for ($g = $bas; $g <= $bit; $g = $g->modify('+1 day')) {
            $gunler[$g->format('Y-m-d')] = [];
        }
        $gecikenler = [];
        foreach ($ogeler as $o) {
            $o['eklenti_ozeti'] = $ozetler[$o['id']] ?? '';
            $ilk = $o['tarih'];
            $son = self::sonGun($o);
            if ($gecikenVar && !$o['tamamlandi'] && $son < $ref && $son >= $oku->format('Y-m-d')) {
                $o['gecikme_gun'] = (int) (new DateTimeImmutable($son, $utc))->diff($refGun)->days;
                $gecikenler[] = $o;
            }
            $dahilBas = max($ilk, $bas->format('Y-m-d'));
            $dahilBit = min($son, $bit->format('Y-m-d'));
            for ($g = new DateTimeImmutable($dahilBas, $utc); $g->format('Y-m-d') <= $dahilBit; $g = $g->modify('+1 day')) {
                $gunler[$g->format('Y-m-d')][] = self::gunOgesi($o, $g->format('Y-m-d'), $son);
            }
        }
        usort($gecikenler, fn($a, $b) => [$b['gecikme_gun'], $a['id']] <=> [$a['gecikme_gun'], $b['id']]); // en eski gecikme üstte

        $sonuc = [];
        foreach ($gunler as $tarih => $notlar) {
            if ($gorunum === 'gun' && !$notlar && $tarih !== $ref) {
                continue;
            }
            usort($notlar, fn($a, $b) => [$a['saat_etiketi'] === 'Gün boyu' || $a['saat_etiketi'] === 'Devam' ? '' : $a['saat_etiketi'], $a['id']]
                <=> [$b['saat_etiketi'] === 'Gün boyu' || $b['saat_etiketi'] === 'Devam' ? '' : $b['saat_etiketi'], $b['id']]);
            $sonuc[] = ['tarih' => $tarih, 'notlar' => $notlar];
        }

        $onemli = [];
        if ($gecikenVar) {
            $gosterilen = array_flip(array_merge(
                array_column($gecikenler, 'id'),
                ...array_map(fn(array $g) => array_column($g['notlar'], 'id'), $sonuc)
            ));
            $onemli = self::onemliler($kullaniciId, $tz, $gosterilen);
        }
        return ['gorunum' => $gorunum, 'tarih' => $ref, 'bugun' => $bugun, 'gun_sayisi' => $n,
            'gecikenler' => $gecikenler, 'gunler' => $sonuc, 'onemli' => $onemli, 'kesildi' => $sorgu['kesildi']];
    }

    /** Notun son günü ('Y-m-d'): bitişi yoksa ilk gün; saatli notun bitişi gece yarısındaysa (00:00) bir önceki gün. */
    public static function sonGun(array $o): string
    {
        $son = $o['bitis_tarih'] ?? $o['tarih'];
        if ($o['saat'] !== null && $o['bitis_saat'] === '00:00' && $son > $o['tarih']) {
            $son = (new DateTimeImmutable($son, new DateTimeZone('UTC')))->modify('-1 day')->format('Y-m-d');
        }
        return max($son, $o['tarih']);
    }

    /** Öğeyi belirli bir gün için biçimler (saat sütunu, saat aralığı, "2/3. gün"). */
    private static function gunOgesi(array $o, string $gun, string $son): array
    {
        $utc = new DateTimeZone('UTC');
        $toplam = (int) (new DateTimeImmutable($o['tarih'], $utc))->diff(new DateTimeImmutable($son, $utc))->days + 1;
        $no = (int) (new DateTimeImmutable($o['tarih'], $utc))->diff(new DateTimeImmutable($gun, $utc))->days + 1;
        $ilk = $gun === $o['tarih'];
        $o['saat_etiketi'] = !$ilk ? 'Devam' : ($o['saat'] ?? 'Gün boyu');
        $o['gun_etiketi'] = $toplam > 1 ? "$no/$toplam. gün" : null;
        $o['aralik'] = null;
        if ($o['saat'] !== null) {
            if ($toplam === 1) {
                $o['aralik'] = $o['bitis_saat'] !== null && $o['bitis_saat'] !== $o['saat'] ? $o['saat'] . ' – ' . $o['bitis_saat'] : null;
            } elseif ($no === $toplam && $o['bitis_saat'] !== null) {
                $o['aralik'] = '→ ' . $o['bitis_saat'];
            }
        }
        return $o;
    }

    /**
     * Önemi 3 ve üstü, tamamlanmamış, çöpte olmayan notlar (tarihsiz ya da gösterilen aralığın dışındakiler).
     * @param array $gosterilen id => (herhangi); bunlar atlanır
     */
    private static function onemliler(int $kullaniciId, string $tz, array $gosterilen): array
    {
        $s = Veritabani::baglan()->prepare(
            'SELECT n.id, n.baslik, n.liste_id, n.onem, n.tamamlandi_at, l.ad AS liste_ad, l.renk AS liste_renk,
                    e.id AS eklenti_id, e.deger_tarih, e.deger_bitis, e.saat_var
             FROM notlar n JOIN listeler l ON l.id = n.liste_id
             LEFT JOIN not_eklentileri e ON e.not_id = n.id AND e.ana_tarih = 1
             WHERE n.kullanici_id = ? AND n.onem >= 3 AND n.silindi_at IS NULL AND n.tamamlandi_at IS NULL
             ORDER BY n.onem DESC, e.deger_tarih IS NULL, e.deger_tarih, n.id LIMIT ' . (self::ONEMLI_SINIRI + count($gosterilen))
        );
        $s->execute([$kullaniciId]);
        // Sınır süzgeçten SONRA uygulanır: sorgu, zaten gösterilenleri karşılayacak kadar fazla satır çeker
        $satirlar = array_slice(array_values(array_filter($s->fetchAll(), fn(array $r) => !isset($gosterilen[(int) $r['id']]))), 0, self::ONEMLI_SINIRI);
        $ozetler = self::eklentiOzetleri(array_map('intval', array_column($satirlar, 'id')), $kullaniciId, $tz);
        return array_map(function (array $r) use ($tz, $ozetler): array {
            $t = $r['eklenti_id'] === null ? ['tarih' => null, 'saat' => null, 'bitis_tarih' => null, 'bitis_saat' => null]
                : EklentiBicim::deger('tarih', $r, $tz);
            return [
                'id' => (int) $r['id'], 'baslik' => $r['baslik'], 'liste_id' => (int) $r['liste_id'], 'liste_ad' => $r['liste_ad'],
                'liste_renk' => $r['liste_renk'], 'onem' => (int) $r['onem'], 'tamamlandi' => false,
                'eklenti_id' => $r['eklenti_id'] === null ? null : (int) $r['eklenti_id'],
                'tarih' => $t['tarih'], 'saat' => $t['saat'], 'bitis_tarih' => $t['bitis_tarih'], 'bitis_saat' => $t['bitis_saat'],
                'eklenti_ozeti' => $ozetler[(int) $r['id']] ?? '',
            ];
        }, $satirlar);
    }

    /**
     * Notların ek eklentilerinin kısa özeti: notId => "Ders: Mat101 · Süre: 1 sa 30 dk · +1". Ana tarih ve uzun metin (açıklama) özete girmez.
     * @param int[] $notIdleri
     */
    private static function eklentiOzetleri(array $notIdleri, int $kullaniciId, string $tz): array
    {
        $sonuc = [];
        foreach (NotEklentisi::notlarIcin(array_values(array_unique($notIdleri)), $kullaniciId, $tz, 300) as $notId => $eklentiler) {
            $parcalar = [];
            foreach ($eklentiler as $e) {
                if ($e['ana_tarih'] || $e['tip'] === 'uzun_metin' || $e['gosterim'] === '') {
                    continue;
                }
                $parcalar[] = $e['tur_ad'] . ': ' . mb_strimwidth($e['gosterim'], 0, 28, '…');
            }
            $fazla = count($parcalar) - self::OZET_EN_COK;
            $parcalar = array_slice($parcalar, 0, self::OZET_EN_COK);
            if ($fazla > 0) {
                $parcalar[] = "+$fazla";
            }
            $sonuc[$notId] = implode(' · ', $parcalar);
        }
        return $sonuc;
    }
}
