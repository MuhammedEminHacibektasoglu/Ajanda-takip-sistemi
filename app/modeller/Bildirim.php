<?php
// Site içi bildirimler (zil). Her sorgu kullanici_id ile süzülür.
// Bildirim bir notu gösterebilir; not silinirse not_id NULL olur (bildirim kalır, bağlantısı olmaz).

class Bildirim
{
    public const LISTE_SINIRI = 30;

    /** Bildirim ekler ($zaman: UTC 'Y-m-d H:i:s'; verilmezse şimdi). Yeni bildirimin id'sini verir. */
    public static function olustur(int $kullaniciId, string $tur, string $mesaj, ?int $notId = null, ?string $zaman = null, ?int $sablonId = null): int
    {
        $pdo = Veritabani::baglan();
        $pdo->prepare('INSERT INTO bildirimler (kullanici_id, tur, mesaj, not_id, sablon_id, olusturma) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$kullaniciId, $tur, mb_substr($mesaj, 0, 255), $notId, $sablonId, $zaman ?? gmdate('Y-m-d H:i:s')]);
        return (int) $pdo->lastInsertId();
    }

    /**
     * Bildirimleri en yeni üstte verir (en çok 30). $sonra: yalnızca bu id'den büyükler (yoklama).
     * Her öğe: {id, tur, mesaj, not_id, liste_id (not yoksa null), okundu, olusturma (UTC ISO Z)}.
     */
    public static function liste(int $kullaniciId, ?int $sonra = null): array
    {
        $s = Veritabani::baglan()->prepare(
            'SELECT b.id, b.tur, b.mesaj, b.not_id, b.okundu, b.olusturma, n.liste_id
             FROM bildirimler b LEFT JOIN notlar n ON n.id = b.not_id AND n.kullanici_id = b.kullanici_id
             WHERE b.kullanici_id = ? AND b.id > ? ORDER BY b.id DESC LIMIT ' . self::LISTE_SINIRI
        );
        $s->execute([$kullaniciId, $sonra ?? 0]);
        return array_map(fn(array $b) => [
            'id' => (int) $b['id'],
            'tur' => $b['tur'],
            'mesaj' => $b['mesaj'],
            'not_id' => $b['not_id'] === null ? null : (int) $b['not_id'],
            'liste_id' => $b['liste_id'] === null ? null : (int) $b['liste_id'],
            'okundu' => (int) $b['okundu'] === 1,
            'olusturma' => str_replace(' ', 'T', $b['olusturma']) . 'Z',
        ], $s->fetchAll());
    }

    public static function okunmamisSayisi(int $kullaniciId): int
    {
        $s = Veritabani::baglan()->prepare('SELECT COUNT(*) FROM bildirimler WHERE kullanici_id = ? AND okundu = 0');
        $s->execute([$kullaniciId]);
        return (int) $s->fetchColumn();
    }

    /** Kullanıcının son bildirim id'si (yoklama bundan sonrasını ister); hiç yoksa 0. */
    public static function sonId(int $kullaniciId): int
    {
        $s = Veritabani::baglan()->prepare('SELECT COALESCE(MAX(id), 0) FROM bildirimler WHERE kullanici_id = ?');
        $s->execute([$kullaniciId]);
        return (int) $s->fetchColumn();
    }

    /** Bildirimi okundu yapar; kullanıcının değilse false. */
    public static function okundu(int $id, int $kullaniciId): bool
    {
        $pdo = Veritabani::baglan();
        $pdo->prepare('UPDATE bildirimler SET okundu = 1 WHERE id = ? AND kullanici_id = ?')->execute([$id, $kullaniciId]);
        $s = $pdo->prepare('SELECT 1 FROM bildirimler WHERE id = ? AND kullanici_id = ?');
        $s->execute([$id, $kullaniciId]);
        return (bool) $s->fetchColumn();
    }

    /** Şablonun okunmamış periyodik soru bildirimlerini okundu yapar (soru cevaplanınca, atlanınca ya da yenisi gelince). */
    public static function sablonunSorulariniOkunduYap(int $kullaniciId, int $sablonId): void
    {
        Veritabani::baglan()->prepare("UPDATE bildirimler SET okundu = 1 WHERE kullanici_id = ? AND sablon_id = ? AND tur = 'periyodik_soru' AND okundu = 0")
            ->execute([$kullaniciId, $sablonId]);
    }

    public static function hepsiniOkunduYap(int $kullaniciId): void
    {
        Veritabani::baglan()->prepare('UPDATE bildirimler SET okundu = 1 WHERE kullanici_id = ? AND okundu = 0')->execute([$kullaniciId]);
    }
}
