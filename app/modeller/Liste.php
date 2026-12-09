<?php
// Liste modeli. Şimdilik yalnızca kayıtta gereken kısım (Aşama 4'te genişler).

class Liste
{
    /**
     * Yeni kullanıcının silinemez "Notlar" listesini ve tek "Genel" bölümünü açar.
     * Çağıran, kendi transaction'ının içinde kullanır.
     */
    public static function sistemListesiKur(int $kullaniciId): int
    {
        $pdo = Veritabani::baglan();
        $pdo->prepare('INSERT INTO listeler (kullanici_id, ad, renk, ikon, sistem, sira) VALUES (?, ?, ?, ?, 1, 0)')
            ->execute([$kullaniciId, 'Notlar', 'adacayi', 'notlar']);
        $listeId = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO bolumler (kullanici_id, liste_id, ad, sira) VALUES (?, ?, ?, 0)')
            ->execute([$kullaniciId, $listeId, 'Genel']);
        return $listeId;
    }

    /** Kullanıcının silinemez "Notlar" listesinin id'si. */
    public static function sistemListesiId(int $kullaniciId): int
    {
        $s = Veritabani::baglan()->prepare('SELECT id FROM listeler WHERE kullanici_id = ? AND sistem = 1');
        $s->execute([$kullaniciId]);
        return (int) $s->fetchColumn();
    }

    /** Listenin ilk bölümünün id'si (sıraya, sonra id'ye göre); liste kullanıcının değilse ya da yoksa 0. */
    public static function ilkBolumId(int $kullaniciId, int $listeId): int
    {
        $s = Veritabani::baglan()->prepare(
            'SELECT id FROM bolumler WHERE kullanici_id = ? AND liste_id = ? ORDER BY sira, id LIMIT 1'
        );
        $s->execute([$kullaniciId, $listeId]);
        return (int) $s->fetchColumn();
    }

    /** Bölümün kullanıcıya ait olduğu listeyi verir; kullanıcının değilse ya da yoksa 0. */
    public static function bolumunListesi(int $kullaniciId, int $bolumId): int
    {
        $s = Veritabani::baglan()->prepare('SELECT liste_id FROM bolumler WHERE id = ? AND kullanici_id = ?');
        $s->execute([$bolumId, $kullaniciId]);
        return (int) $s->fetchColumn();
    }

    /**
     * Salt okunur: kullanıcının listeleri ve bölümleri (seçiciler için). Liste yönetimi Aşama 4'te.
     * @return array<int, array{id:int, ad:string, renk:string, ikon:string, sistem:bool, bolumler:array}>
     */
    public static function hepsi(int $kullaniciId): array
    {
        $pdo = Veritabani::baglan();
        $s = $pdo->prepare('SELECT id, ad, renk, ikon, sistem FROM listeler WHERE kullanici_id = ? ORDER BY sistem DESC, sira, ad');
        $s->execute([$kullaniciId]);
        $listeler = [];
        foreach ($s->fetchAll() as $l) {
            $listeler[(int) $l['id']] = [
                'id' => (int) $l['id'], 'ad' => $l['ad'], 'renk' => $l['renk'], 'ikon' => $l['ikon'],
                'sistem' => (int) $l['sistem'] === 1, 'bolumler' => [],
            ];
        }
        $b = $pdo->prepare('SELECT id, liste_id, ad FROM bolumler WHERE kullanici_id = ? ORDER BY sira, id');
        $b->execute([$kullaniciId]);
        foreach ($b->fetchAll() as $bolum) {
            if (isset($listeler[(int) $bolum['liste_id']])) {
                $listeler[(int) $bolum['liste_id']]['bolumler'][] = ['id' => (int) $bolum['id'], 'ad' => $bolum['ad']];
            }
        }
        return array_values($listeler);
    }
}
