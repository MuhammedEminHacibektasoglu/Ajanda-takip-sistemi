<?php
// Site içi bildirimler (Gelen Kutusu bölümü, menü rozeti). Her sorgu kullanici_id ile süzülür.
// Bildirim bir notu gösterebilir; not silinirse not_id NULL olur (bildirim kalır, bağlantısı olmaz).

class Bildirim
{
    public const LISTE_SINIRI = 30;
    public const MESAJ_EN_COK = 255;       // bildirimler.mesaj sütun uzunluğu (karakter)
    public const SAKLAMA_GUN = 90;         // okunmuş bildirimler bu kadar gün sonra silinir (temizle)

    /** Metni $en_cok karakterde keser: kelime ortasında bölmez ve “…” ile bitirir; sığıyorsa olduğu gibi verir. */
    public static function kes(string $metin, int $enCok): string
    {
        $enCok = max(1, $enCok);
        if (mb_strlen($metin) <= $enCok) {
            return $metin;
        }
        $kesik = mb_substr($metin, 0, $enCok - 1);
        // Son kelime yarım kaldıysa (kesim noktasından sonraki harf boşluk değilse) son boşluğa kadar geri gel; çok kısalmasın
        if (!preg_match('/\s/u', mb_substr($metin, $enCok - 1, 1))) {
            $bosluk = mb_strrpos($kesik, ' ');
            if ($bosluk !== false && $bosluk >= (int) ($enCok / 2)) {
                $kesik = mb_substr($kesik, 0, $bosluk);
            }
        }
        return rtrim($kesik, " \t\n\r.,;:") . '…';
    }

    /**
     * Okunmuş ve SAKLAMA_GUN günden eski bildirimleri siler (cron). Okunmamışlara dokunulmaz.
     * Büyük tabloda uzun kilit tutmamak için parça parça silinir; $bitis (microtime) aşılırsa durur.
     * @return int silinen sayısı
     */
    public static function temizle(DateTimeImmutable $simdi, ?float $bitis = null): int
    {
        $sinir = $simdi->setTimezone(new DateTimeZone('UTC'))->modify('-' . self::SAKLAMA_GUN . ' days')->format('Y-m-d H:i:s');
        $s = Veritabani::baglan()->prepare('DELETE FROM bildirimler WHERE okundu = 1 AND olusturma < ? LIMIT 2000');
        $toplam = 0;
        do {
            $s->execute([$sinir]);
            $n = $s->rowCount();
            $toplam += $n;
        } while ($n === 2000 && ($bitis === null || microtime(true) < $bitis));
        return $toplam;
    }

    /** Bildirim ekler ($zaman: UTC 'Y-m-d H:i:s'; verilmezse şimdi). Yeni bildirimin id'sini verir. */
    public static function olustur(int $kullaniciId, string $tur, string $mesaj, ?int $notId = null, ?string $zaman = null, ?int $sablonId = null): int
    {
        $pdo = Veritabani::baglan();
        $pdo->prepare('INSERT INTO bildirimler (kullanici_id, tur, mesaj, not_id, sablon_id, olusturma) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$kullaniciId, $tur, self::kes($mesaj, self::MESAJ_EN_COK), $notId, $sablonId, $zaman ?? gmdate('Y-m-d H:i:s')]);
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
