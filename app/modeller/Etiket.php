<?php
// Etiketler: kullanıcıya özel, renksiz ad; bir görevde çok etiket. Her sorgu kullanici_id ile süzülür;
// görev–etiket bağı yazılmadan önce hem görevin hem etiketin kullanıcıya ait olduğu doğrulanır.

class Etiket
{
    public const AD_EN_COK = 50;

    /** Kullanıcının etiketleri (ada göre). sayi: çöpte olmayan, tamamlanmamış görev sayısı (liste rozetleriyle aynı kural). */
    public static function hepsi(int $kullaniciId): array
    {
        $s = Veritabani::baglan()->prepare(
            'SELECT e.id, e.ad, COUNT(n.id) AS sayi FROM etiketler e
             LEFT JOIN not_etiketleri ne ON ne.etiket_id = e.id
             LEFT JOIN notlar n ON n.id = ne.not_id AND n.kullanici_id = e.kullanici_id AND n.silindi_at IS NULL AND n.tamamlandi_at IS NULL
             WHERE e.kullanici_id = ? GROUP BY e.id, e.ad ORDER BY e.ad, e.id'
        );
        $s->execute([$kullaniciId]);
        return array_map(fn(array $e) => ['id' => (int) $e['id'], 'ad' => $e['ad'], 'sayi' => (int) $e['sayi']], $s->fetchAll());
    }

    /** @return array{id:int, ad:string}|null kullanıcının değilse null */
    public static function bul(int $id, int $kullaniciId): ?array
    {
        $s = Veritabani::baglan()->prepare('SELECT id, ad FROM etiketler WHERE id = ? AND kullanici_id = ?');
        $s->execute([$id, $kullaniciId]);
        $e = $s->fetch();
        return $e ? ['id' => (int) $e['id'], 'ad' => $e['ad']] : null;
    }

    /** Görevlerin etiketleri: [not_id => [{id, ad}]] (ada göre). */
    public static function notlarIcin(array $notIdler, int $kullaniciId): array
    {
        if (!$notIdler) {
            return [];
        }
        $yer = implode(',', array_fill(0, count($notIdler), '?'));
        $s = Veritabani::baglan()->prepare(
            "SELECT ne.not_id, e.id, e.ad FROM not_etiketleri ne JOIN etiketler e ON e.id = ne.etiket_id
             WHERE e.kullanici_id = ? AND ne.not_id IN ($yer) ORDER BY e.ad, e.id"
        );
        $s->execute(array_merge([$kullaniciId], $notIdler));
        $sonuc = [];
        foreach ($s->fetchAll() as $r) {
            $sonuc[(int) $r['not_id']][] = ['id' => (int) $r['id'], 'ad' => $r['ad']];
        }
        return $sonuc;
    }

    /** Tek satıra indirir, kırpar, doğrular (422, alanlar.ad). */
    public static function adiTemizle(mixed $ad): string
    {
        $ad = is_string($ad) ? trim((string) preg_replace('/[\p{Z}\p{Cc}\p{Cs}]+/u', ' ', $ad)) : '';
        $m = $ad === '' ? 'Etiket adı boş olamaz.'
            : (mb_strlen($ad) > self::AD_EN_COK ? 'Etiket adı en çok ' . self::AD_EN_COK . ' karakter olabilir.' : null);
        if ($m !== null) {
            throw new DogrulamaHatasi($m, ['ad' => $m], 422);
        }
        return $ad;
    }

    public static function olustur(int $kullaniciId, mixed $ad): array
    {
        $ad = self::adiTemizle($ad);
        $id = Veritabani::islem(function () use ($kullaniciId, $ad): int {
            Kota::kilitle($kullaniciId);
            if (self::adlaBul($kullaniciId, $ad) !== null) {
                self::adKullaniliyor();
            }
            return self::ekleIci($kullaniciId, $ad);
        });
        return self::bul($id, $kullaniciId) + ['sayi' => 0];
    }

    /** Yeniden adlandırır; kullanıcının etiketi değilse null. */
    public static function adlandir(int $id, int $kullaniciId, mixed $ad): ?array
    {
        if (self::bul($id, $kullaniciId) === null) {
            return null;
        }
        $ad = self::adiTemizle($ad);
        try {
            Veritabani::baglan()->prepare('UPDATE etiketler SET ad = ? WHERE id = ? AND kullanici_id = ?')->execute([$ad, $id, $kullaniciId]);
        } catch (PDOException $h) {
            if (($h->errorInfo[1] ?? 0) !== 1062) {
                throw $h;
            }
            self::adKullaniliyor();
        }
        return self::bul($id, $kullaniciId);
    }

    /** Etiketi siler; görevlerden de kalkar (CASCADE), görevler silinmez. */
    public static function sil(int $id, int $kullaniciId): bool
    {
        $s = Veritabani::baglan()->prepare('DELETE FROM etiketler WHERE id = ? AND kullanici_id = ?');
        $s->execute([$id, $kullaniciId]);
        return $s->rowCount() > 0;
    }

    /** Göreve adıyla etiket ekler (yoksa oluşturur); zaten ekliyse değişmez. Görev kullanıcının değilse false. */
    public static function goreveEkle(int $notId, int $kullaniciId, mixed $ad): bool
    {
        $ad = self::adiTemizle($ad);
        return Veritabani::islem(function () use ($notId, $kullaniciId, $ad): bool {
            Kota::kilitle($kullaniciId);
            if (!self::gorevDuzenlenebilirMi($notId, $kullaniciId)) {
                return false;
            }
            self::baglaIci($notId, $kullaniciId, $ad);
            return true;
        });
    }

    /** Görevden etiketi kaldırır. Görev ya da etiket kullanıcının değilse false. */
    public static function gorevdenCikar(int $notId, int $etiketId, int $kullaniciId): bool
    {
        return Veritabani::islem(function () use ($notId, $etiketId, $kullaniciId): bool {
            if (self::bul($etiketId, $kullaniciId) === null || !self::gorevDuzenlenebilirMi($notId, $kullaniciId)) {
                return false;
            }
            Veritabani::baglan()->prepare('DELETE FROM not_etiketleri WHERE not_id = ? AND etiket_id = ?')->execute([$notId, $etiketId]);
            return true;
        });
    }

    /**
     * Göreve etiket bağlar. Çağıran: transaction içinde, kullanıcı satırı kilitli, görev kullanıcıya ait,
     * $ad adiTemizle()'den geçmiş olmalı.
     */
    public static function baglaIci(int $notId, int $kullaniciId, string $ad): void
    {
        $id = self::adlaBul($kullaniciId, $ad) ?? self::ekleIci($kullaniciId, $ad);
        $pdo = Veritabani::baglan();
        $s = $pdo->prepare('SELECT etiket_id FROM not_etiketleri WHERE not_id = ?');
        $s->execute([$notId]);
        $mevcut = array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
        if (in_array($id, $mevcut, true)) {
            return;
        }
        Kota::gorevEtiketDenetle(count($mevcut) + 1);
        $pdo->prepare('INSERT INTO not_etiketleri (not_id, etiket_id) VALUES (?, ?)')->execute([$notId, $id]);
    }

    private static function gorevDuzenlenebilirMi(int $notId, int $kullaniciId): bool
    {
        $not = Not::bul($notId, $kullaniciId);
        if ($not !== null && $not['silindi_at'] !== null) {
            throw new DogrulamaHatasi('Çöpteki görev düzenlenemez. Önce geri alın.', [], 409);
        }
        return $not !== null;
    }

    private static function adlaBul(int $kullaniciId, string $ad): ?int
    {
        $s = Veritabani::baglan()->prepare('SELECT id FROM etiketler WHERE kullanici_id = ? AND ad = ?');
        $s->execute([$kullaniciId, $ad]);
        $id = $s->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    private static function ekleIci(int $kullaniciId, string $ad): int
    {
        Kota::etiketDenetle($kullaniciId);
        $pdo = Veritabani::baglan();
        $pdo->prepare('INSERT INTO etiketler (kullanici_id, ad) VALUES (?, ?)')->execute([$kullaniciId, $ad]);
        return (int) $pdo->lastInsertId();
    }

    private static function adKullaniliyor(): never
    {
        $m = 'Bu adda bir etiket zaten var.';
        throw new DogrulamaHatasi($m, ['ad' => $m], 422);
    }
}
