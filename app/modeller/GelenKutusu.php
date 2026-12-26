<?php
// Gelen Kutusu verisi: bir gün (ya da hafta) için ana tarihli notlar, gecikenler ve önemli işaretliler.
// Tarih kuralı (belgeler/mimari-api.md §5b) Takvim::notlar() içindedir: saatli tarih kullanıcının saat diliminde, saatsiz tarih kaymadan okunur;
// buradaki gün hesapları 'Y-m-d' metinleri üzerinden (UTC takvim günü) yapılır, saat dilimi kayması olmaz.
// Aynı veri e-posta özetinde de kullanılır (OzetEpostasi).

class GelenKutusu
{
    public const GECIKEN_GUN = 30;    // daha eski gecikenler ayrı, kapalı grupta (eski_gecikenler)
    private const GRUP_SINIRI = 100;  // Önemli, eski gecikenler ve tarihsizlerde gösterilen en çok not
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
     * @return array{gorunum:string, tarih:string, bugun:string, gun_sayisi:int, gecikenler:array, eski_gecikenler:array{toplam:int, notlar:array},
     *   gunler:array, onemli:array, tarihsiz:array{toplam:int, notlar:array}, kesildi:bool}
     *   eski_gecikenler, onemli ve tarihsiz yalnızca bugünün gün görünümünde dolar. Önemli bir eski geciken iki grupta da görünür.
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
        $eski = $tarihsiz = ['toplam' => 0, 'notlar' => []];
        if ($gecikenVar) {
            $gosterilen = array_flip(array_merge(
                array_column($gecikenler, 'id'),
                ...array_map(fn(array $g) => array_column($g['notlar'], 'id'), $sonuc)
            ));
            $onemli = self::onemliler($kullaniciId, $tz, $gosterilen);
            $eski = self::eskiGecikenler($kullaniciId, $tz, $oku->format('Y-m-d'), $bugun);
            $tarihsiz = self::tarihsizler($kullaniciId, $tz, array_column($onemli, 'id'));
        }
        return ['gorunum' => $gorunum, 'tarih' => $ref, 'bugun' => $bugun, 'gun_sayisi' => $n,
            'gecikenler' => $gecikenler, 'eski_gecikenler' => $eski, 'gunler' => $sonuc, 'onemli' => $onemli, 'tarihsiz' => $tarihsiz, 'kesildi' => $sorgu['kesildi']];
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
     * Önemi orta ya da yüksek (≥2), tamamlanmamış, çöpte olmayan notlar (tarihsiz ya da gösterilen aralığın dışındakiler).
     * @param array $gosterilen id => (herhangi); bunlar atlanır
     */
    private static function onemliler(int $kullaniciId, string $tz, array $gosterilen): array
    {
        // Sınır süzgeçten SONRA uygulanır: sorgu, zaten gösterilenleri karşılayacak kadar fazla satır çeker
        $satirlar = self::acikNotlar($kullaniciId, 'AND n.onem >= 2', [], 'n.onem DESC, e.deger_tarih IS NULL, e.deger_tarih, n.id', self::GRUP_SINIRI + count($gosterilen));
        $satirlar = array_values(array_filter($satirlar, fn(array $r) => !isset($gosterilen[(int) $r['id']])));
        return self::ogeler(array_slice($satirlar, 0, self::GRUP_SINIRI), $kullaniciId, $tz);
    }

    /**
     * GECIKEN_GUN'den uzun süredir geciken görevler, en yeni gecikme üstte. toplam gerçek sayıdır, notlar en çok GRUP_SINIRI öğe.
     * @param string $sinirGun son günü bundan önce olanlar ('Y-m-d')
     * @return array{toplam:int, notlar:array}
     */
    private static function eskiGecikenler(int $kullaniciId, string $tz, string $sinirGun, string $bugun): array
    {
        $utc = new DateTimeZone('UTC');
        // Kaba süzgeç (SQL) saat dilimi için bir gün paylıdır; kesin eleme yerel son güne göre PHP'de
        $satirlar = array_filter(
            self::acikNotlar($kullaniciId, 'AND COALESCE(e.deger_bitis, e.deger_tarih) < ?', [(new DateTimeImmutable($sinirGun, $utc))->modify('+1 day')->format('Y-m-d H:i:s')],
                'COALESCE(e.deger_bitis, e.deger_tarih) DESC, n.id'),
            fn(array $r) => self::sonGun(EklentiBicim::deger('tarih', $r, $tz)) < $sinirGun
        );
        $notlar = array_map(function (array $o) use ($utc, $bugun): array {
            $o['gecikme_gun'] = (int) (new DateTimeImmutable(self::sonGun($o), $utc))->diff(new DateTimeImmutable($bugun, $utc))->days;
            return $o;
        }, self::ogeler(array_slice($satirlar, 0, self::GRUP_SINIRI), $kullaniciId, $tz));
        return ['toplam' => count($satirlar), 'notlar' => $notlar];
    }

    /**
     * Zamanı olmayan görevler, en yeni üstte; Önemli grubunda gösterilenler ($gosterilen: id listesi) atlanır.
     * @return array{toplam:int, notlar:array}
     */
    private static function tarihsizler(int $kullaniciId, string $tz, array $gosterilen): array
    {
        $kosul = 'AND e.id IS NULL' . ($gosterilen ? ' AND n.id NOT IN (' . implode(',', array_fill(0, count($gosterilen), '?')) . ')' : '');
        $satirlar = self::acikNotlar($kullaniciId, $kosul, $gosterilen, 'n.id DESC');
        return ['toplam' => count($satirlar), 'notlar' => self::ogeler(array_slice($satirlar, 0, self::GRUP_SINIRI), $kullaniciId, $tz)];
    }

    /** Açık (tamamlanmamış, çöpte olmayan) notların ham satırları. $kosul ve $sira bu sınıfın sabit parçalarıdır; değerler ? ile bağlanır. */
    private static function acikNotlar(int $kullaniciId, string $kosul, array $degerler, string $sira, ?int $sinir = null): array
    {
        $s = Veritabani::baglan()->prepare(
            "SELECT n.id, n.baslik, n.liste_id, n.onem, n.seri_id, l.ad AS liste_ad, l.renk AS liste_renk,
                    e.id AS eklenti_id, e.deger_tarih, e.deger_bitis, e.saat_var
             FROM notlar n JOIN listeler l ON l.id = n.liste_id
             LEFT JOIN not_eklentileri e ON e.not_id = n.id AND e.ana_tarih = 1
             WHERE n.kullanici_id = ? AND n.silindi_at IS NULL AND n.tamamlandi_at IS NULL $kosul
             ORDER BY $sira" . ($sinir === null ? '' : " LIMIT $sinir")
        );
        $s->execute(array_merge([$kullaniciId], $degerler));
        return $s->fetchAll();
    }

    /** acikNotlar() satırlarını kart öğesine çevirir. */
    private static function ogeler(array $satirlar, int $kullaniciId, string $tz): array
    {
        $ozetler = self::eklentiOzetleri(array_map('intval', array_column($satirlar, 'id')), $kullaniciId, $tz);
        return array_map(function (array $r) use ($tz, $ozetler): array {
            $t = $r['eklenti_id'] === null ? ['tarih' => null, 'saat' => null, 'bitis_tarih' => null, 'bitis_saat' => null]
                : EklentiBicim::deger('tarih', $r, $tz);
            return [
                'id' => (int) $r['id'], 'baslik' => $r['baslik'], 'liste_id' => (int) $r['liste_id'], 'liste_ad' => $r['liste_ad'],
                'liste_renk' => $r['liste_renk'], 'onem' => (int) $r['onem'], 'tamamlandi' => false,
                'seri_id' => $r['seri_id'] === null ? null : (int) $r['seri_id'],
                'eklenti_id' => $r['eklenti_id'] === null ? null : (int) $r['eklenti_id'],
                'tarih' => $t['tarih'], 'saat' => $t['saat'], 'bitis_tarih' => $t['bitis_tarih'], 'bitis_saat' => $t['bitis_saat'],
                'eklenti_ozeti' => $ozetler[(int) $r['id']] ?? '',
            ];
        }, array_values($satirlar));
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
