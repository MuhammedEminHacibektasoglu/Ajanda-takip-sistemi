<?php
// Not arama: başlık + metin türü eklentilerin değeri + eklenti türü adı. Her sorgu kullanici_id ile süzülür.
// Türkçe/harf duyarsızlık için bkz. app/core/Arama.php (REPLACE ı→i + utf8mb4_unicode_ci).

class NotArama
{
    public const SAYFA_BOYU = 50;
    public const ALINTI_PAYI = 40;
    // Değeri aranan (metin tabanlı) eklenti tipleri
    private const METIN_TIPLERI = "'uzun_metin','konum'";

    /**
     * İstek girdisini (q, liste, etiket, tamamlanan, baslangic, bitis, sayfa) doğrular.
     * @return array{filtre: array, hatalar: array<string,string>}
     */
    public static function filtreCoz(array $girdi, int $kullaniciId): array
    {
        $hatalar = [];
        $q = $girdi['q'] ?? '';
        $q = is_string($q) ? trim(preg_replace('/\s+/u', ' ', $q)) : '';
        $terimler = [];
        if ($q !== '') {
            if (mb_strlen($q) < Arama::EN_AZ_KARAKTER) {
                $hatalar['q'] = 'En az ' . Arama::EN_AZ_KARAKTER . ' karakter yazın.';
            } elseif (mb_strlen($q) > Arama::EN_COK_KARAKTER) {
                $hatalar['q'] = 'En çok ' . Arama::EN_COK_KARAKTER . ' karakter aranabilir.';
            } else {
                $terimler = Arama::terimler($q);
            }
        }

        $listeId = null;
        $liste = $girdi['liste'] ?? '';
        if (is_string($liste) && $liste !== '') {
            if (!ctype_digit($liste) || strlen($liste) > 10) {
                $hatalar['liste'] = 'Geçersiz liste.';
            } else {
                $listeId = (int) $liste;
                $s = Veritabani::baglan()->prepare('SELECT 1 FROM listeler WHERE id = ? AND kullanici_id = ?');
                $s->execute([$listeId, $kullaniciId]);
                if (!$s->fetchColumn()) {
                    $hatalar['liste'] = 'Böyle bir liste yok.';
                    $listeId = null;
                }
            }
        }

        $etiketId = null;
        $etiket = $girdi['etiket'] ?? '';
        if (is_string($etiket) && $etiket !== '') {
            if (ctype_digit($etiket) && strlen($etiket) <= 10 && Etiket::bul((int) $etiket, $kullaniciId) !== null) {
                $etiketId = (int) $etiket;
            } else {
                $hatalar['etiket'] = 'Böyle bir etiket yok.';
            }
        }

        $gun = static function (string $ad) use ($girdi, &$hatalar): ?string {
            $d = $girdi[$ad] ?? '';
            if (!is_string($d) || $d === '') {
                return null;
            }
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $d, $e) || !checkdate((int) $e[2], (int) $e[3], (int) $e[1]) || $e[1] < 1970 || $e[1] > 2100) {
                $hatalar[$ad] = 'Geçerli bir tarih girin.';
                return null;
            }
            return $d;
        };
        $bas = $gun('baslangic');
        $bit = $gun('bitis');
        if ($bas !== null && $bit !== null && $bit < $bas && !isset($hatalar['baslangic']) && !isset($hatalar['bitis'])) {
            $hatalar['bitis'] = 'Bitiş, başlangıçtan önce olamaz.';
        }

        $sayfa = $girdi['sayfa'] ?? '1';
        $sayfa = is_string($sayfa) && ctype_digit($sayfa) && strlen($sayfa) <= 6 ? max(1, (int) $sayfa) : 1;

        return ['filtre' => [
            'q' => $q, 'terimler' => $terimler, 'liste_id' => $listeId, 'etiket_id' => $etiketId,
            'tamamlanan' => in_array($girdi['tamamlanan'] ?? '', ['1', 'on'], true),
            'baslangic' => $bas, 'bitis' => $bit, 'sayfa' => $sayfa,
        ], 'hatalar' => $hatalar];
    }

    /**
     * @param array $filtre filtreCoz() çıktısı (terimler dolu olmalı)
     * @return array{sonuclar: array, toplam: int, sayfa: int}
     */
    public static function ara(int $kullaniciId, string $tz, array $filtre): array
    {
        $pdo = Veritabani::baglan();
        [$kosul, $degerler, $baslikKosulu, $baslikDegerleri] = self::kosul($kullaniciId, $tz, $filtre);
        $katilim = 'FROM notlar n JOIN listeler l ON l.id = n.liste_id JOIN bolumler b ON b.id = n.bolum_id
                    LEFT JOIN not_eklentileri a ON a.not_id = n.id AND a.ana_tarih = 1';

        $s = $pdo->prepare("SELECT COUNT(*) $katilim WHERE $kosul");
        $s->execute($degerler);
        $toplam = (int) $s->fetchColumn();

        $sayfa = max(1, (int) $filtre['sayfa']);
        $s = $pdo->prepare(
            "SELECT n.id, n.baslik, n.liste_id, n.tamamlandi_at, l.ad AS liste_ad, l.renk AS liste_renk, b.ad AS bolum_ad
             $katilim WHERE $kosul
             ORDER BY ($baslikKosulu) DESC, n.olusturma DESC, n.id DESC
             LIMIT " . self::SAYFA_BOYU . ' OFFSET ' . (($sayfa - 1) * self::SAYFA_BOYU)
        );
        $s->execute(array_merge($degerler, $baslikDegerleri));
        $satirlar = $s->fetchAll();

        $idler = array_map('intval', array_column($satirlar, 'id'));
        $eklentiler = NotEklentisi::notlarIcin($idler, $kullaniciId, $tz);
        $terimler = $filtre['terimler'];
        $sonuclar = [];
        foreach ($satirlar as $n) {
            $ekler = $eklentiler[(int) $n['id']] ?? [];
            $ana = null;
            foreach ($ekler as $e) {
                if ($e['ana_tarih']) {
                    $ana = $e['gosterim'];
                }
            }
            $sonuclar[] = [
                'id' => (int) $n['id'],
                'baslik' => $n['baslik'],
                'baslik_parcalar' => Arama::parcala($n['baslik'], $terimler),
                'liste_id' => (int) $n['liste_id'],
                'liste_ad' => $n['liste_ad'],
                'liste_renk' => $n['liste_renk'],
                'bolum_ad' => $n['bolum_ad'],
                'tamamlandi' => $n['tamamlandi_at'] !== null,
                'ana_tarih' => $ana,
                'alinti' => self::alinti($ekler, $terimler),
                'adres' => '/gorevler/' . (int) $n['liste_id'] . '?not=' . (int) $n['id'],
            ];
        }
        return ['sonuclar' => $sonuclar, 'toplam' => $toplam, 'sayfa' => $sayfa];
    }

    /** WHERE parçası + değerleri; ayrıca sıralama için "başlık tüm terimleri içeriyor" koşulu. Metin birleştirme yalnızca sabit parçalarla. */
    private static function kosul(int $kullaniciId, string $tz, array $f): array
    {
        $kosul = 'n.kullanici_id = ? AND n.silindi_at IS NULL';
        $degerler = [$kullaniciId];
        if (empty($f['tamamlanan'])) {
            $kosul .= ' AND n.tamamlandi_at IS NULL';
        }
        if ($f['liste_id'] !== null) {
            $kosul .= ' AND n.liste_id = ?';
            $degerler[] = $f['liste_id'];
        }
        if ($f['etiket_id'] !== null) {   // sahiplik filtreCoz()'da denetlendi; görevler ayrıca kullanici_id ile süzülür
            $kosul .= ' AND EXISTS (SELECT 1 FROM not_etiketleri ne WHERE ne.not_id = n.id AND ne.etiket_id = ?)';
            $degerler[] = $f['etiket_id'];
        }
        if ($f['baslangic'] !== null || $f['bitis'] !== null) {
            // Ana tarihin başlangıç günü aralıkta mı? Saatli tarih UTC'de, saatsiz tarih dönüşümsüz saklanır (belgeler/mimari-api.md §5b).
            $zone = new DateTimeZone($tz);
            $utc = new DateTimeZone('UTC');
            $saatli = ['a.saat_var = 1'];
            $saatsiz = ['a.saat_var = 0'];
            $d = [];
            $ds = [];
            if ($f['baslangic'] !== null) {
                $saatli[] = 'a.deger_tarih >= ?';
                $saatsiz[] = 'a.deger_tarih >= ?';
                $d[] = (new DateTimeImmutable($f['baslangic'] . ' 00:00:00', $zone))->setTimezone($utc)->format('Y-m-d H:i:s');
                $ds[] = $f['baslangic'] . ' 00:00:00';
            }
            if ($f['bitis'] !== null) {
                $sonraki = (new DateTimeImmutable($f['bitis'], $utc))->modify('+1 day')->format('Y-m-d');
                $saatli[] = 'a.deger_tarih < ?';
                $saatsiz[] = 'a.deger_tarih < ?';
                $d[] = (new DateTimeImmutable($sonraki . ' 00:00:00', $zone))->setTimezone($utc)->format('Y-m-d H:i:s');
                $ds[] = $sonraki . ' 00:00:00';
            }
            $kosul .= ' AND ((' . implode(' AND ', $saatli) . ') OR (' . implode(' AND ', $saatsiz) . '))';
            array_push($degerler, ...$d, ...$ds);
        }

        $baslik = [];
        $baslikDegerleri = [];
        foreach ($f['terimler'] as $t) {
            $like = Arama::likeKacis($t);
            $b = "REPLACE(n.baslik, 'ı', 'i') LIKE ? ESCAPE '!'";
            $kosul .= " AND ($b OR EXISTS (SELECT 1 FROM not_eklentileri e JOIN eklenti_turleri t ON t.id = e.tur_id
                WHERE e.not_id = n.id AND e.kullanici_id = n.kullanici_id AND (
                    (t.tip IN (" . self::METIN_TIPLERI . ") AND REPLACE(e.deger_metin, 'ı', 'i') LIKE ? ESCAPE '!')
                    OR REPLACE(t.ad, 'ı', 'i') LIKE ? ESCAPE '!')))";
            array_push($degerler, $like, $like, $like);
            $baslik[] = $b;
            $baslikDegerleri[] = $like;
        }
        return [$kosul, $degerler, implode(' AND ', $baslik), $baslikDegerleri];
    }

    /**
     * Eşleşen eklentiden kısa alıntı: önce değeri eşleşen, yoksa adı eşleşen eklenti. Başlıkta eşleşip eklentide eşleşme yoksa null.
     * @return array|null {tur_ad, tur_parcalar, parcalar, bas_kesik, son_kesik}
     */
    private static function alinti(array $eklentiler, array $terimler): ?array
    {
        $metinTipleri = ['uzun_metin', 'konum'];
        $adEslesen = null;
        foreach ($eklentiler as $e) {
            $metinli = in_array($e['tip'], $metinTipleri, true);
            $deger = $metinli ? trim((string) preg_replace('/\s+/u', ' ', (string) $e['deger'])) : '';
            if ($metinli && $deger !== '' && ($k = Arama::ilkKonum($deger, $terimler)) !== null) {
                $bas = max(0, $k[0] - self::ALINTI_PAYI);
                $son = min(mb_strlen($deger), $k[0] + $k[1] + self::ALINTI_PAYI);
                return [
                    'tur_ad' => $e['tur_ad'], 'tur_parcalar' => Arama::parcala($e['tur_ad'], $terimler),
                    'parcalar' => Arama::parcala(mb_substr($deger, $bas, $son - $bas), $terimler),
                    'bas_kesik' => $bas > 0, 'son_kesik' => $son < mb_strlen($deger),
                ];
            }
            if ($adEslesen === null && Arama::ilkKonum($e['tur_ad'], $terimler) !== null) {
                $adEslesen = [$e, $deger];
            }
        }
        if ($adEslesen === null) {
            return null;
        }
        [$e, $deger] = $adEslesen;
        $kisa = mb_substr($deger, 0, 2 * self::ALINTI_PAYI);
        return [
            'tur_ad' => $e['tur_ad'], 'tur_parcalar' => Arama::parcala($e['tur_ad'], $terimler),
            'parcalar' => $kisa === '' ? [] : [['t' => $kisa, 'e' => false]],
            'bas_kesik' => false, 'son_kesik' => mb_strlen($deger) > mb_strlen($kisa),
        ];
    }
}
