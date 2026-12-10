<?php
// Eklenti türleri: hazır olanlar (kullanici_id NULL, herkese) ve kullanıcının kendi türleri.

class EklentiTuru
{
    private const AD_EN_COK = 40;

    /** Hazır türler önce (sıraya göre), sonra kullanıcının türleri (ada göre). Her türde kullanım bilgisi vardır. */
    public static function hepsi(int $kullaniciId): array
    {
        $s = Veritabani::baglan()->prepare(
            'SELECT t.id, t.kullanici_id, t.ad, t.tip, t.ayarlar,
                    (SELECT COUNT(*) FROM not_eklentileri e WHERE e.tur_id = t.id AND e.kullanici_id = ?) AS kullanim,
                    EXISTS (SELECT 1 FROM asistan_sorulari q WHERE q.eklenti_turu_id = t.id) AS sablonda
             FROM eklenti_turleri t
             WHERE t.kullanici_id IS NULL OR t.kullanici_id = ?
             ORDER BY (t.kullanici_id IS NULL) DESC, t.sira, t.ad'
        );
        $s->execute([$kullaniciId, $kullaniciId]);
        return array_map([self::class, 'nesne'], $s->fetchAll());
    }

    /** Kullanıcının kullanabileceği (hazır ya da kendi) türün ham satırı. */
    public static function erisilebilir(int $id, int $kullaniciId): ?array
    {
        $s = Veritabani::baglan()->prepare('SELECT * FROM eklenti_turleri WHERE id = ? AND (kullanici_id IS NULL OR kullanici_id = ?)');
        $s->execute([$id, $kullaniciId]);
        return $s->fetch() ?: null;
    }

    public static function nesneBul(int $id, int $kullaniciId): ?array
    {
        foreach (self::hepsi($kullaniciId) as $tur) {
            if ($tur['id'] === $id) {
                return $tur;
            }
        }
        return null;
    }

    /** Ham satırdan (kullanim ve sablonda sütunları varsa onlarla) API nesnesi. */
    private static function nesne(array $t): array
    {
        return [
            'id' => (int) $t['id'], 'ad' => $t['ad'], 'tip' => $t['tip'],
            'ayarlar' => $t['ayarlar'] === null ? new stdClass() : json_decode($t['ayarlar'], true),
            'hazir' => $t['kullanici_id'] === null,
            'kullanim' => (int) ($t['kullanim'] ?? 0),
            'sablonda' => (bool) ($t['sablonda'] ?? false),
        ];
    }

    public static function olustur(int $kullaniciId, string $ad, string $tip, mixed $ayarlar): array
    {
        $ad = self::adiDogrula($kullaniciId, $ad, null);
        if (!isset(EklentiBicim::TIPLER[$tip])) {
            throw new DogrulamaHatasi('Geçerli bir tür seçin.', ['tip' => 'Geçerli bir tür seçin.']);
        }
        $temiz = EklentiBicim::ayarlariTemizle($tip, $ayarlar);
        $pdo = Veritabani::baglan();
        // Kota denetimi ve kayıt aynı transaction'da, kullanıcı satırı kilitliyken
        $id = Veritabani::islem(function () use ($pdo, $kullaniciId, $ad, $tip, $temiz): int {
            Kota::kilitle($kullaniciId);
            Kota::turDenetle($kullaniciId);
            try {
                $pdo->prepare('INSERT INTO eklenti_turleri (kullanici_id, ad, tip, ayarlar) VALUES (?, ?, ?, ?)')
                    ->execute([$kullaniciId, $ad, $tip, $temiz === null ? null : json_encode($temiz, JSON_UNESCAPED_UNICODE)]);
            } catch (PDOException $h) {
                self::yinelenenAdMi($h);
                throw $h;
            }
            return (int) $pdo->lastInsertId();
        });
        return self::nesneBul($id, $kullaniciId);
    }

    /** Yalnızca kullanıcının kendi türü; ad ve ayarlar (seçenekler) değişir, tip değişmez. Yoksa null. */
    public static function guncelle(int $id, int $kullaniciId, array $girdi): ?array
    {
        $tur = self::erisilebilir($id, $kullaniciId);
        if ($tur === null) {
            return null;
        }
        if ($tur['kullanici_id'] === null) {
            throw new DogrulamaHatasi('Hazır türler değiştirilemez.', [], 403);
        }
        $ad = array_key_exists('ad', $girdi) ? self::adiDogrula($kullaniciId, (string) $girdi['ad'], $id) : $tur['ad'];
        $ayarlar = $tur['ayarlar'];
        if (array_key_exists('ayarlar', $girdi)) {
            $temiz = EklentiBicim::ayarlariTemizle($tur['tip'], $girdi['ayarlar']);
            $ayarlar = $temiz === null ? null : json_encode($temiz, JSON_UNESCAPED_UNICODE);
        }
        try {
            Veritabani::baglan()->prepare('UPDATE eklenti_turleri SET ad = ?, ayarlar = ? WHERE id = ? AND kullanici_id = ?')
                ->execute([$ad, $ayarlar, $id, $kullaniciId]);
        } catch (PDOException $h) {
            self::yinelenenAdMi($h);
            throw $h;
        }
        return self::nesneBul($id, $kullaniciId);
    }

    /**
     * Türü ve notlardaki eklentilerini siler. Şablonda kullanılıyorsa silinmez (409).
     * @return int|null silinen eklenti sayısı; tür kullanıcının değilse null
     */
    public static function sil(int $id, int $kullaniciId): ?int
    {
        $tur = self::erisilebilir($id, $kullaniciId);
        if ($tur === null) {
            return null;
        }
        if ($tur['kullanici_id'] === null) {
            throw new DogrulamaHatasi('Hazır türler silinemez.', [], 403);
        }
        $dosyalar = [];
        try {
            $silinen = Veritabani::islem(function () use ($id, $kullaniciId, &$dosyalar): int {
                $pdo = Veritabani::baglan();
                // Etkilenen notlar önce (id sırasıyla, kilitlenme olmasın) kilitlenir: aynı notlara eş zamanlı
                // eklenti ekleme/silme işlemleri sıraya girer, ana tarih kuralı bozulmaz.
                $kilit = $pdo->prepare(
                    'SELECT n.id FROM notlar n
                     WHERE n.kullanici_id = ? AND n.id IN (SELECT e.not_id FROM not_eklentileri e WHERE e.tur_id = ? AND e.kullanici_id = ?)
                     ORDER BY n.id FOR UPDATE'
                );
                $kilit->execute([$kullaniciId, $id, $kullaniciId]);
                $kilit->fetchAll();
                $e = $pdo->prepare('SELECT id, not_id FROM not_eklentileri WHERE tur_id = ? AND kullanici_id = ? FOR UPDATE');
                $e->execute([$id, $kullaniciId]);
                $eklentiler = $e->fetchAll();
                $dosyalar = Yukleme::eklentilerinSatirlariniSil(array_column($eklentiler, 'id'));
                $pdo->prepare('DELETE FROM eklenti_turleri WHERE id = ? AND kullanici_id = ?')->execute([$id, $kullaniciId]);
                // Silinen tür tarihse, ana tarihi gidenlere kalan ilk tarih eklentisi ana olur
                foreach (array_unique(array_column($eklentiler, 'not_id')) as $notId) {
                    NotEklentisi::anaTarihiGarantile((int) $notId);
                    Hatirlatici::yenile((int) $notId, $kullaniciId); // ana tarih gitmiş ya da değişmiş olabilir
                }
                return count($eklentiler);
            });
        } catch (PDOException $h) {
            // 1451: başka bir tablodaki yabancı anahtar (asistan sorusu) engelledi
            if (($h->errorInfo[1] ?? 0) === 1451) {
                throw new DogrulamaHatasi('Bu tür bir asistan şablonunda kullanıldığı için silinemez.', [], 409);
            }
            throw $h;
        }
        Yukleme::dosyalariSil($dosyalar);
        return $silinen;
    }

    private static function adiDogrula(int $kullaniciId, string $ad, ?int $haricId): string
    {
        $ad = trim((string) preg_replace('/[\p{Cc}\p{Cs}\p{Zl}\p{Zp}]+/u', ' ', $ad));
        if ($ad === '') {
            throw new DogrulamaHatasi('Bir ad girin.', ['ad' => 'Bir ad girin.']);
        }
        if (mb_strlen($ad) > self::AD_EN_COK) {
            $m = 'Ad en çok ' . self::AD_EN_COK . ' karakter olabilir.';
            throw new DogrulamaHatasi($m, ['ad' => $m]);
        }
        if (preg_match('/[{}]/u', $ad)) {
            $m = 'Tür adında süslü parantez kullanılamaz.';   // asistan başlık kalıbında {Tür adı} yer tutucusu olarak kullanılır
            throw new DogrulamaHatasi($m, ['ad' => $m]);
        }
        // Hazır türlerle ya da kendi türleriyle aynı ad olmaz (büyük/küçük harf duyarsız)
        $s = Veritabani::baglan()->prepare(
            'SELECT 1 FROM eklenti_turleri WHERE ad = ? AND (kullanici_id IS NULL OR kullanici_id = ?) AND id <> ? LIMIT 1'
        );
        $s->execute([$ad, $kullaniciId, $haricId ?? 0]);
        if ($s->fetchColumn()) {
            $m = 'Bu adda bir eklenti türü zaten var.';
            throw new DogrulamaHatasi($m, ['ad' => $m], 409);
        }
        return $ad;
    }

    /** İki istek aynı anda aynı adı eklerse benzersizlik kuralı 1062 verir: anlaşılır hataya çevrilir. */
    private static function yinelenenAdMi(PDOException $h): void
    {
        if (($h->errorInfo[1] ?? 0) === 1062) {
            $m = 'Bu adda bir eklenti türü zaten var.';
            throw new DogrulamaHatasi($m, ['ad' => $m], 409);
        }
    }
}
