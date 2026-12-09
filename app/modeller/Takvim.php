<?php
// Takvim sorgusu: bir gün aralığıyla kesişen, ana tarihli, çöpte olmayan notlar.
// Her sorgu kullanici_id ile süzülür. Tarih saklama kuralı (CLAUDE.md 5b) burada geçerlidir:
//   - saatli tarih (saat_var = 1) UTC saklanır: aralık, kullanıcının saat diliminden UTC'ye çevrilip karşılaştırılır;
//   - saatsiz tarih (saat_var = 0) DÖNÜŞÜMSÜZ 'Y-m-d 00:00:00' saklanır: aralıkla olduğu gibi karşılaştırılır
//     (İstanbul'da 9 Aralık olan saatsiz not New York'ta da 9 Aralık'tır, kaymaz).
// Dönen gün/saat alanları kullanıcının saat dilimindedir.

class Takvim
{
    public const EN_COK_GUN = 400;   // bir istekte en uzun aralık (yıl görünümü + kenar payı)
    private const SINIR = 5000;      // bir istekte en çok not

    /**
     * @param string     $bas, $bit  kullanıcının saat diliminde 'Y-m-d' (ikisi de dahil)
     * @param int[]|null $listeIdleri null: tüm listeler; dizi: yalnızca bu listeler (boşsa sonuç boş)
     * @return array<int, array> takvim öğeleri (tarih sırasıyla)
     */
    public static function notlar(int $kullaniciId, string $tz, string $bas, string $bit, ?array $listeIdleri = null): array
    {
        if ($listeIdleri === []) {
            return [];
        }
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
        // Sorgu not_eklentileri'nden (kullanici_id, ana_tarih, deger_tarih) dizinine girer; FORCE INDEX/STRAIGHT_JOIN, küçük listeler tablosundan
        // başlayan kötü plan seçilmesin diye (veri çoğalınca da aynı plan). Bitişi olmayan notta bitiş = başlangıç.
        $s = Veritabani::baglan()->prepare(
            "SELECT n.id, n.baslik, n.liste_id, n.onemli, n.tamamlandi_at, l.ad AS liste_ad, l.renk AS liste_renk,
                    e.id AS eklenti_id, e.deger_tarih, e.deger_bitis, e.saat_var
             FROM not_eklentileri e FORCE INDEX (ix_eklenti_takvim)
             STRAIGHT_JOIN notlar n ON n.id = e.not_id
             STRAIGHT_JOIN listeler l ON l.id = n.liste_id
             WHERE e.kullanici_id = ? AND e.ana_tarih = 1 AND n.silindi_at IS NULL AND e.deger_tarih < ?
               AND ((e.saat_var = 1 AND e.deger_tarih < ? AND COALESCE(e.deger_bitis, e.deger_tarih) >= ?)
                 OR (e.saat_var = 0 AND e.deger_tarih < ? AND COALESCE(e.deger_bitis, e.deger_tarih) >= ?))$kosul
             ORDER BY e.deger_tarih, n.id
             LIMIT " . self::SINIR
        );
        $s->execute($degerler);

        $sonuc = [];
        foreach ($s->fetchAll() as $satir) {
            $t = EklentiBicim::deger('tarih', $satir, $tz); // {tarih, saat, bitis_tarih, bitis_saat}
            $sonuc[] = [
                'id' => (int) $satir['id'],
                'baslik' => $satir['baslik'],
                'liste_id' => (int) $satir['liste_id'],
                'liste_ad' => $satir['liste_ad'],
                'liste_renk' => $satir['liste_renk'],
                'onemli' => (int) $satir['onemli'] === 1,
                'tamamlandi' => $satir['tamamlandi_at'] !== null,
                'eklenti_id' => (int) $satir['eklenti_id'],
                'tarih' => $t['tarih'],
                'saat' => $t['saat'],
                'bitis_tarih' => $t['bitis_tarih'],
                'bitis_saat' => $t['bitis_saat'],
            ];
        }
        return $sonuc;
    }
}
