<?php
// Takvim sorgusu: bir gün aralığıyla kesişen, ana tarihli, çöpte olmayan notlar.
// Her sorgu kullanici_id ile süzülür. Tarih saklama kuralı (belgeler/mimari-api.md §5b) burada geçerlidir:
//   - saatli tarih (saat_var = 1) UTC saklanır: aralık, kullanıcının saat diliminden UTC'ye çevrilip karşılaştırılır;
//   - saatsiz tarih (saat_var = 0) DÖNÜŞÜMSÜZ 'Y-m-d 00:00:00' saklanır: aralıkla olduğu gibi karşılaştırılır
//     (İstanbul'da 9 Aralık olan saatsiz not New York'ta da 9 Aralık'tır, kaymaz).
// Dönen gün/saat alanları kullanıcının saat dilimindedir.

class Takvim
{
    public const EN_COK_GUN = 400;   // bir istekte en uzun aralık (yıl görünümü + kenar payı)
    public const SINIR = 5000;       // bir istekte en çok not (fazlası kırpılır, yanıtta kesildi: true)

    /**
     * Not öğeleri; yalnızca öğe dizisi (başka modeller için). Kırpılıp kırpılmadığı gerekiyorsa sorgula() kullanılır.
     * @return array<int, array> takvim öğeleri (tarih sırasıyla)
     */
    public static function notlar(int $kullaniciId, string $tz, string $bas, string $bit, ?array $listeIdleri = null): array
    {
        return self::sorgula($kullaniciId, $tz, $bas, $bit, $listeIdleri)['ogeler'];
    }

    /**
     * @param string     $bas, $bit  kullanıcının saat diliminde 'Y-m-d' (ikisi de dahil)
     * @param int[]|null $listeIdleri null: tüm listeler; dizi: yalnızca bu listeler (boşsa sonuç boş)
     * @return array{ogeler: array<int, array>, kesildi: bool} öğeler tarih sırasıyla; en çok SINIR öğe,
     *         fazlası varsa kesildi = true (sessiz kırpma yok: sınırdan bir fazlası çekilip yalnızca varlığı sınanır)
     */
    public static function sorgula(int $kullaniciId, string $tz, string $bas, string $bit, ?array $listeIdleri = null): array
    {
        if ($listeIdleri === []) {
            return ['ogeler' => [], 'kesildi' => false];
        }
        $s = self::hazirla(
            "n.id, n.baslik, n.liste_id, n.onem, n.seri_id, n.tamamlandi_at, l.ad AS liste_ad, l.renk AS liste_renk,
                    e.id AS eklenti_id, e.deger_tarih, e.deger_bitis, e.saat_var",
            $kullaniciId, $tz, $bas, $bit, $listeIdleri, self::SINIR + 1
        );
        $satirlar = $s->fetchAll();
        $kesildi = count($satirlar) > self::SINIR;
        if ($kesildi) {
            $satirlar = array_slice($satirlar, 0, self::SINIR);
        }

        $sonuc = [];
        foreach ($satirlar as $satir) {
            $t = EklentiBicim::deger('tarih', $satir, $tz); // {tarih, saat, bitis_tarih, bitis_saat}
            $sonuc[] = [
                'id' => (int) $satir['id'],
                'baslik' => $satir['baslik'],
                'liste_id' => (int) $satir['liste_id'],
                'liste_ad' => $satir['liste_ad'],
                'liste_renk' => $satir['liste_renk'],
                'onem' => (int) $satir['onem'],
                'seri_id' => $satir['seri_id'] === null ? null : (int) $satir['seri_id'],
                'tamamlandi' => $satir['tamamlandi_at'] !== null,
                'eklenti_id' => (int) $satir['eklenti_id'],
                'tarih' => $t['tarih'],
                'saat' => $t['saat'],
                'bitis_tarih' => $t['bitis_tarih'],
                'bitis_saat' => $t['bitis_saat'],
            ];
        }
        return ['ogeler' => $sonuc, 'kesildi' => $kesildi];
    }

    /**
     * Gün başına not sayısı (Yıl görünümü noktaları): {"Y-m-d": adet}, yalnızca notu olan günler. Çok günlük not kapsadığı her güne
     * sayılır (aralık dışı yok sayılır); kuralı istemcideki T.hazirla/T.gunSayimi ile aynıdır: saatsiz not bitiş gününe kadar,
     * saatli not bitişi başlangıçtan sonraysa son dakikasının gününe kadar (gece yarısında biten not önceki günde biter), değilse tek gün.
     * Notlar yüklenmez (yalnızca üç sütun, sınır yok, satır satır okunur); çok günlüklerin yayılması PHP'de yapılır.
     * @return array<string, int>
     */
    public static function gunSayimi(int $kullaniciId, string $tz, string $bas, string $bit, ?array $listeIdleri = null): array
    {
        if ($listeIdleri === []) {
            return [];
        }
        $s = self::hazirla('e.deger_tarih, e.deger_bitis, e.saat_var', $kullaniciId, $tz, $bas, $bit, $listeIdleri, null, false);
        $zone = new DateTimeZone($tz);
        $utc = new DateTimeZone('UTC');
        $yerel = static fn (string $u): DateTimeImmutable => (new DateTimeImmutable($u, $utc))->setTimezone($zone);
        $sayim = [];
        while (($r = $s->fetch()) !== false) {
            if ((int) $r['saat_var'] === 0) {
                $g1 = substr($r['deger_tarih'], 0, 10);
                $g2 = $r['deger_bitis'] !== null ? max($g1, substr($r['deger_bitis'], 0, 10)) : $g1;
            } else {
                $b = $yerel($r['deger_tarih']);
                $g1 = $b->format('Y-m-d');
                $g2 = $g1;
                if ($r['deger_bitis'] !== null && $r['deger_bitis'] > $r['deger_tarih']) {
                    $g2 = max($g1, $yerel($r['deger_bitis'])->modify('-1 minute')->format('Y-m-d'));
                }
            }
            $g1 = max($g1, $bas);
            $g2 = min($g2, $bit);
            for ($g = new DateTimeImmutable($g1); $g->format('Y-m-d') <= $g2; $g = $g->modify('+1 day')) {
                $k = $g->format('Y-m-d');
                $sayim[$k] = ($sayim[$k] ?? 0) + 1;
            }
        }
        ksort($sayim);
        return $sayim;
    }

    /**
     * Aralıkla kesişen ana tarihli, çöpte olmayan notların sorgusu (çalıştırılmış). $sutunlar yalnızca sabit metindir.
     * $listeTablosu: listeler tablosu katılsın mı (öğe sorgusunda ad/renk için; sayımda gerekmez).
     */
    private static function hazirla(string $sutunlar, int $kullaniciId, string $tz, string $bas, string $bit, ?array $listeIdleri, ?int $sinir, bool $listeTablosu = true): PDOStatement
    {
        $zone = new DateTimeZone($tz);
        $utc = new DateTimeZone('UTC');
        // Saatli not: [bas 00:00, bit+1 gün 00:00) aralığıyla kesişir mi? (kullanıcının yerel gün sınırları UTC'ye çevrilir)
        $utcBas = (new DateTimeImmutable("$bas 00:00:00", $zone))->setTimezone($utc)->format('Y-m-d H:i:s');
        $sonrakiGun = (new DateTimeImmutable($bit, $utc))->modify('+1 day')->format('Y-m-d');
        $utcBit = (new DateTimeImmutable("$sonrakiGun 00:00:00", $zone))->setTimezone($utc)->format('Y-m-d H:i:s');
        // Dizin için kaba üst sınır: UTC kayması ±14 saatten azdır, bu yüzden bit+2 gün her iki türü de kapsar
        $kabaUst = (new DateTimeImmutable($bit, $utc))->modify('+2 days')->format('Y-m-d') . ' 00:00:00';

        $kosul = '';
        // Değerler sorgudaki ? sırasıyla: kullanıcı, kaba üst sınır, saatli (bitiş-sınırı, başlangıç-sınırı), saatsiz (aynı)
        $degerler = [$kullaniciId, $kabaUst, $utcBit, $utcBas, "$sonrakiGun 00:00:00", "$bas 00:00:00"];
        if ($listeIdleri !== null) {
            $kosul = ' AND n.liste_id IN (' . implode(',', array_fill(0, count($listeIdleri), '?')) . ')'; // yalnızca '?' sayısı üretilir
            array_push($degerler, ...$listeIdleri);
        }
        $listeKatilim = $listeTablosu ? 'STRAIGHT_JOIN listeler l ON l.id = n.liste_id' : '';
        $limit = $sinir !== null ? ' LIMIT ' . $sinir : '';
        // Sorgu not_eklentileri'nden (kullanici_id, ana_tarih, deger_tarih) dizinine girer; FORCE INDEX/STRAIGHT_JOIN, küçük listeler tablosundan
        // başlayan kötü plan seçilmesin diye (veri çoğalınca da aynı plan). Bitişi olmayan notta bitiş = başlangıç.
        $s = Veritabani::baglan()->prepare(
            "SELECT $sutunlar
             FROM not_eklentileri e FORCE INDEX (ix_eklenti_takvim)
             STRAIGHT_JOIN notlar n ON n.id = e.not_id
             $listeKatilim
             WHERE e.kullanici_id = ? AND e.ana_tarih = 1 AND n.silindi_at IS NULL AND e.deger_tarih < ?
               AND ((e.saat_var = 1 AND e.deger_tarih < ? AND COALESCE(e.deger_bitis, e.deger_tarih) >= ?)
                 OR (e.saat_var = 0 AND e.deger_tarih < ? AND COALESCE(e.deger_bitis, e.deger_tarih) >= ?))$kosul
             ORDER BY e.deger_tarih, n.id$limit"
        );
        $s->execute($degerler);
        return $s;
    }
}
