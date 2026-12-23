<?php
// İstatistik sayfası verisi: son 12 hafta (Pazartesi başlangıçlı) ya da son 12 ay, kullanıcının saat diliminde.
// Çöpteki görevler hiçbir yerde sayılmaz. Takip kayıtları (notlar.takip) ve etkinlikler para/sayı toplamlarına girer, "tamamlanan" ve "zamanında" sayılarına girmez. Her sorgu kullanici_id ile süzülür; SQL yalnızca dar sütun okur,
// dönem kovalarına bölme PHP'dedir (saat dilimi dönüşümü için; MySQL saat dilimi tablosu hostingte olmayabilir).
// Tarih kuralı (belgeler/mimari-api.md §5b): saatli değer UTC'den kullanıcı dilimine çevrilip güne düşer, saatsiz değer dönüşümsüzdür.
// "Görevin zamanı": Zaman eklentisinin başlangıç günü, yoksa oluşturma günü.

class Istatistik
{
    public const DONEM_SAYISI = 12;
    private const AYLAR = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];

    /**
     * @return array{donem:string, kovalar:array, tamamlanan:array, harcama:array, sayilar:array, dagilim:array, zamaninda:array}
     */
    public static function hesapla(int $kid, string $tz, string $donem): array
    {
        $zone = new DateTimeZone($tz);
        $utc = new DateTimeZone('UTC');
        $simdi = new DateTimeImmutable('now', $zone);
        $kovalar = self::kovalar($simdi, $donem);
        $n = count($kovalar);
        $baslar = array_column($kovalar, 'baslangic');
        $pencereBas = $baslar[0];
        $pencereSon = $kovalar[$n - 1]['bitis_haric'];   // yerel gün (hariç)
        // Pencerenin UTC sınırları (saatli değerler için); 1 gün pay, kesin eleme PHP'de yerel güne göre yapılır
        $utcFmt = static fn (DateTimeImmutable $d): string => $d->setTimezone($utc)->format('Y-m-d H:i:s');
        $altUtc = $utcFmt((new DateTimeImmutable("$pencereBas 00:00:00", $zone))->modify('-1 day'));
        $ustUtc = $utcFmt((new DateTimeImmutable("$pencereSon 00:00:00", $zone))->modify('+1 day'));

        // UTC metnini yerel güne çevirir ('Y-m-d')
        $yerelGun = static fn (string $u): string => (new DateTimeImmutable($u, $utc))->setTimezone($zone)->format('Y-m-d');
        // Yerel gün hangi kovaya düşer (-1: pencere dışı)
        $kovaNo = static function (string $gun) use ($baslar, $pencereSon, $n): int {
            if ($gun < $baslar[0] || $gun >= $pencereSon) {
                return -1;
            }
            for ($i = $n - 1; $i >= 0; $i--) {
                if ($gun >= $baslar[$i]) {
                    return $i;
                }
            }
            return -1;
        };
        $sifirlar = array_fill(0, $n, 0);
        $pdo = Veritabani::baglan();

        // 1. Tamamlanan görevler (tamamlanma anına göre)
        $tamamlanan = $sifirlar;
        $s = $pdo->prepare('SELECT tamamlandi_at FROM notlar n WHERE kullanici_id = ? AND takip = 0 AND silindi_at IS NULL AND tamamlandi_at >= ? AND tamamlandi_at < ?
             AND NOT EXISTS (SELECT 1 FROM not_eklentileri e WHERE e.not_id = n.id AND e.guvence = 1)');
        $s->execute([$kid, $altUtc, $ustUtc]);
        while (($satir = $s->fetchColumn()) !== false) {
            $k = $kovaNo($yerelGun($satir));
            if ($k >= 0) {
                $tamamlanan[$k]++;
            }
        }

        // 2-3. Para ve sayı eklentileri; görevin zamanı = ana tarih başlangıcı, yoksa oluşturma
        $paraKova = array_fill(0, $n, 0.0);
        $listeToplam = [];   // liste_id => [ad, toplam]
        $sayiTurleri = [];
        $s = $pdo->prepare("SELECT id, ad, ayarlar FROM eklenti_turleri WHERE kullanici_id = ? AND tip = 'sayi' ORDER BY ad, id");
        $s->execute([$kid]);
        foreach ($s->fetchAll() as $t) {
            $ay = json_decode((string) $t['ayarlar'], true);
            $sayiTurleri[(int) $t['id']] = [
                'tur_id' => (int) $t['id'], 'ad' => $t['ad'], 'birim' => is_array($ay) ? (string) ($ay['birim'] ?? '') : '',
                'toplam' => array_fill(0, $n, 0.0), 'adet' => $sifirlar,
            ];
        }
        $s = $pdo->prepare(
            "SELECT t.id AS tur_id, t.tip, e.deger_sayi, n.liste_id, l.ad AS liste_ad, n.olusturma, z.deger_tarih, z.saat_var
             FROM not_eklentileri e
             JOIN eklenti_turleri t ON t.id = e.tur_id
             JOIN notlar n ON n.id = e.not_id
             JOIN listeler l ON l.id = n.liste_id
             LEFT JOIN not_eklentileri z ON z.not_id = n.id AND z.ana_tarih = 1
             WHERE e.kullanici_id = ? AND n.kullanici_id = ? AND n.silindi_at IS NULL
               AND t.tip IN ('para', 'sayi') AND (t.kullanici_id IS NULL OR t.kullanici_id = ?)
               AND e.deger_sayi IS NOT NULL
               AND COALESCE(z.deger_tarih, n.olusturma) >= ? AND COALESCE(z.deger_tarih, n.olusturma) < ?"
        );
        $s->execute([$kid, $kid, $kid, $altUtc, $ustUtc]);
        while (($r = $s->fetch()) !== false) {
            if ($r['deger_tarih'] === null) {
                $gun = $yerelGun($r['olusturma']);
            } else {
                $gun = (int) $r['saat_var'] === 1 ? $yerelGun($r['deger_tarih']) : substr($r['deger_tarih'], 0, 10);
            }
            $k = $kovaNo($gun);
            if ($k < 0) {
                continue;
            }
            $deger = (float) $r['deger_sayi'];
            if ($r['tip'] === 'para') {
                $paraKova[$k] += $deger;
                $lid = (int) $r['liste_id'];
                $listeToplam[$lid] ??= ['liste_id' => $lid, 'ad' => $r['liste_ad'], 'toplam' => 0.0];
                $listeToplam[$lid]['toplam'] += $deger;
            } elseif (isset($sayiTurleri[(int) $r['tur_id']])) {
                $sayiTurleri[(int) $r['tur_id']]['toplam'][$k] += $deger;
                $sayiTurleri[(int) $r['tur_id']]['adet'][$k]++;
            }
        }
        $listeler = array_values($listeToplam);
        usort($listeler, static fn ($a, $b) => [$b['toplam'], $a['ad']] <=> [$a['toplam'], $b['ad']]);
        foreach ($listeler as &$l) {
            $l['toplam'] = round($l['toplam'], 2);
        }
        unset($l);
        $sayilar = [];
        foreach ($sayiTurleri as $t) {
            $ortalama = [];
            foreach ($t['toplam'] as $i => $top) {
                $ortalama[] = $t['adet'][$i] > 0 ? round($top / $t['adet'][$i], 2) : null;
            }
            $t['toplam'] = array_map(static fn ($x) => round($x, 2), $t['toplam']);
            $t['ortalama'] = $ortalama;
            $sayilar[] = $t;
        }

        // 4. Dağılım: açık görevler, listeye ve öneme göre
        $onem = array_fill(0, 6, 0);
        $liste = [];
        $s = $pdo->prepare(
            'SELECT n.liste_id, l.ad, n.onem, COUNT(*) AS adet FROM notlar n JOIN listeler l ON l.id = n.liste_id
             WHERE n.kullanici_id = ? AND n.silindi_at IS NULL AND n.tamamlandi_at IS NULL GROUP BY n.liste_id, l.ad, n.onem'
        );
        $s->execute([$kid]);
        foreach ($s->fetchAll() as $r) {
            $adet = (int) $r['adet'];
            $onem[min(5, (int) $r['onem'])] += $adet;
            $lid = (int) $r['liste_id'];
            $liste[$lid] ??= ['liste_id' => $lid, 'ad' => $r['ad'], 'sayi' => 0];
            $liste[$lid]['sayi'] += $adet;
        }
        $liste = array_values($liste);
        usort($liste, static fn ($a, $b) => [$b['sayi'], $a['ad']] <=> [$a['sayi'], $b['ad']]);

        // 5. Zamanında tamamlama (zaman eklentili görevler)
        $zamaninda = $sifirlar;
        $gec = $sifirlar;
        $s = $pdo->prepare(
            'SELECT n.tamamlandi_at, e.deger_tarih, e.deger_bitis, e.saat_var
             FROM notlar n JOIN not_eklentileri e ON e.not_id = n.id AND e.ana_tarih = 1
             WHERE n.kullanici_id = ? AND e.kullanici_id = ? AND n.takip = 0 AND e.guvence = 0 AND n.silindi_at IS NULL AND n.tamamlandi_at >= ? AND n.tamamlandi_at < ?'
        );
        $s->execute([$kid, $kid, $altUtc, $ustUtc]);
        while (($r = $s->fetch()) !== false) {
            $k = $kovaNo($yerelGun($r['tamamlandi_at']));
            if ($k < 0) {
                continue;
            }
            // Gün temelli (Gelen Kutusu ile aynı): son günün kendisi zamanında sayılır
            $sonGun = GelenKutusu::sonGun(EklentiBicim::deger('tarih', $r, $tz));
            if ($yerelGun($r['tamamlandi_at']) <= $sonGun) {
                $zamaninda[$k]++;
            } else {
                $gec[$k]++;
            }
        }
        $oran = [];
        foreach ($zamaninda as $i => $z) {
            $t = $z + $gec[$i];
            $oran[] = $t > 0 ? round(100 * $z / $t, 1) : null;
        }

        // Şu an geciken: tamamlanmamış, bitiş (son) günü bugünden önce. Tanım Gelen Kutusu'ndaki "Gecikenler" ile aynıdır
        // (GelenKutusu::sonGun; gün temelli), eski gecikenler dahildir.
        $bugun = $simdi->format('Y-m-d');
        $geciken = 0;
        $s = $pdo->prepare(
            'SELECT e.deger_tarih, e.deger_bitis, e.saat_var
             FROM notlar n JOIN not_eklentileri e ON e.not_id = n.id AND e.ana_tarih = 1
             WHERE n.kullanici_id = ? AND e.kullanici_id = ? AND n.silindi_at IS NULL AND n.tamamlandi_at IS NULL
               AND (e.deger_bitis < ? OR (e.deger_bitis IS NULL AND e.deger_tarih < ?))'
        );
        // Üst sınır: yarın 00:00 (saat dilimi kayması payı; kesin eleme PHP'de), pencere sonu değil
        $yarin = $simdi->setTime(0, 0)->modify('+1 day')->format('Y-m-d H:i:s');
        $s->execute([$kid, $kid, $yarin, $yarin]);
        while (($r = $s->fetch()) !== false) {
            $t = EklentiBicim::deger('tarih', $r, $tz);
            if (GelenKutusu::sonGun($t) < $bugun) {
                $geciken++;
            }
        }

        return [
            'donem' => $donem,
            'kovalar' => array_map(static fn ($b) => ['baslangic' => $b['baslangic'], 'etiket' => $b['etiket'], 'kisa' => $b['kisa']], $kovalar),
            'tamamlanan' => $tamamlanan,
            'harcama' => ['toplam' => array_map(static fn ($x) => round($x, 2), $paraKova), 'listeler' => $listeler],
            'sayilar' => $sayilar,
            'dagilim' => ['listeler' => $liste, 'onem' => $onem],
            'zamaninda' => ['zamaninda' => $zamaninda, 'gec' => $gec, 'oran' => $oran, 'geciken' => $geciken],
        ];
    }

    /** Son 12 dönemin sınırları (eskiden yeniye). baslangic yerel gün, bitis_haric sonraki dönemin başlangıcı. */
    private static function kovalar(DateTimeImmutable $simdi, string $donem): array
    {
        $gun = $simdi->setTime(0, 0);
        $ilk = $donem === 'ay' ? $gun->modify('first day of this month') : $gun->modify('monday this week');
        $adim = $donem === 'ay' ? 'month' : 'week';
        $kovalar = [];
        for ($i = self::DONEM_SAYISI - 1; $i >= 0; $i--) {
            $b = $ilk->modify("-$i $adim");
            $s = $b->modify("+1 $adim");
            $ayAd = self::AYLAR[(int) $b->format('n') - 1];
            if ($donem === 'ay') {
                $etiket = $ayAd . ' ' . $b->format('Y');
                $kisa = $ayAd;
            } else {
                $son = $s->modify('-1 day');
                $sonAy = self::AYLAR[(int) $son->format('n') - 1];
                $etiket = $b->format('j') . ($sonAy === $ayAd ? '' : ' ' . $ayAd) . '–' . $son->format('j') . ' ' . $sonAy;
                $kisa = $b->format('j') . ' ' . $ayAd;
            }
            $kovalar[] = ['baslangic' => $b->format('Y-m-d'), 'bitis_haric' => $s->format('Y-m-d'), 'etiket' => $etiket, 'kisa' => $kisa];
        }
        // Pencere yıl değiştiriyorsa haftalık etiketlere yıl eklenir (aylık etiket zaten yıllı)
        $ilkYil = (new DateTimeImmutable($kovalar[0]['baslangic']))->format('Y');
        $sonYil = (new DateTimeImmutable($kovalar[count($kovalar) - 1]['baslangic']))->modify('+6 days')->format('Y');
        if ($donem !== 'ay' && $ilkYil !== $sonYil) {
            foreach ($kovalar as &$k) {
                $b = new DateTimeImmutable($k['baslangic']);
                $e = $b->modify('+6 days');
                $k['etiket'] = $b->format('Y') === $e->format('Y')
                    ? $k['etiket'] . ' ' . $e->format('Y')
                    : preg_replace('/–/', ' ' . $b->format('Y') . '–', $k['etiket'], 1) . ' ' . $e->format('Y');
            }
            unset($k);
        }
        return $kovalar;
    }
}
