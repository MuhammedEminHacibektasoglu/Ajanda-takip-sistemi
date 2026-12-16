<?php
// Liste ve bölüm modeli. Her sorgu kullanici_id ile süzülür.
//
// Silme kuralı: liste ya da bölüm silinirken notlar ÖNCE başka yere taşınır, sonra satır silinir
// (notlar.liste_id/bolum_id FK'sı CASCADE'dir ama yalnızca hesap silme içindir; notlar bu yolla asla gitmez).

class Liste
{
    public const AD_EN_COK = 24;
    // kod => arayüzdeki ad. Renk kodları tokens.css'teki --liste-<kod> değişkenleridir; simgeler ikon.php'dedir.
    public const RENKLER = ['adacayi' => 'Adaçayı', 'kraft' => 'Kraft', 'hardal' => 'Hardal', 'zeytin' => 'Zeytin', 'mavi' => 'Mavi', 'gul' => 'Gül'];
    public const IKONLAR = [
        'notlar' => 'Görev', 'ev' => 'Ev', 'kitap' => 'Kitap', 'is' => 'İş', 'alisveris' => 'Alışveriş',
        'kalp' => 'Kalp', 'hedef' => 'Hedef', 'bayrak' => 'Bayrak', 'okul' => 'Okul', 'gezi' => 'Gezi',
    ];
    public const GORUNUMLER = ['liste', 'kanban']; // 'zaman' Faz 2'de ayrı sayfaya taşındı; eski kayıtlar okunurken 'liste'ye düşer

    /**
     * Yeni kullanıcının silinemez "Görevlerim" listesini ve tek "Genel" bölümünü açar.
     * Çağıran, kendi transaction'ının içinde kullanır.
     */
    public static function sistemListesiKur(int $kullaniciId): int
    {
        $pdo = Veritabani::baglan();
        $pdo->prepare('INSERT INTO listeler (kullanici_id, ad, renk, ikon, sistem, sira) VALUES (?, ?, ?, ?, 1, 0)')
            ->execute([$kullaniciId, 'Görevlerim', 'adacayi', 'notlar']);
        $listeId = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO bolumler (kullanici_id, liste_id, ad, sira) VALUES (?, ?, ?, 0)')
            ->execute([$kullaniciId, $listeId, 'Genel']);
        return $listeId;
    }

    /** Kullanıcının silinemez "Görevlerim" listesinin id'si. */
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
     * Kullanıcının listeleri ve bölümleri: sistem listesi önce, sonra oluşturma sırasıyla.
     * acik_sayi: çöpte olmayan, tamamlanmamış not sayısı (menü rozeti).
     * @return array<int, array{id:int, ad:string, renk:string, ikon:string, gorunum:string, sistem:bool, acik_sayi:int, bolumler:array}>
     */
    public static function hepsi(int $kullaniciId): array
    {
        $pdo = Veritabani::baglan();
        $s = $pdo->prepare('SELECT id, ad, renk, ikon, gorunum, sistem FROM listeler WHERE kullanici_id = ? ORDER BY sistem DESC, sira, id');
        $s->execute([$kullaniciId]);
        $listeler = [];
        foreach ($s->fetchAll() as $l) {
            $listeler[(int) $l['id']] = [
                'id' => (int) $l['id'], 'ad' => $l['ad'], 'renk' => $l['renk'], 'ikon' => $l['ikon'],
                'gorunum' => in_array($l['gorunum'], self::GORUNUMLER, true) ? $l['gorunum'] : 'liste',
                'sistem' => (int) $l['sistem'] === 1, 'acik_sayi' => 0, 'bolumler' => [],
            ];
        }
        $b = $pdo->prepare('SELECT id, liste_id, ad FROM bolumler WHERE kullanici_id = ? ORDER BY sira, id');
        $b->execute([$kullaniciId]);
        foreach ($b->fetchAll() as $bolum) {
            if (isset($listeler[(int) $bolum['liste_id']])) {
                $listeler[(int) $bolum['liste_id']]['bolumler'][] = ['id' => (int) $bolum['id'], 'ad' => $bolum['ad'], 'liste_id' => (int) $bolum['liste_id']];
            }
        }
        $c = $pdo->prepare(
            'SELECT liste_id, COUNT(*) FROM notlar WHERE kullanici_id = ? AND silindi_at IS NULL AND tamamlandi_at IS NULL GROUP BY liste_id'
        );
        $c->execute([$kullaniciId]);
        foreach ($c->fetchAll(PDO::FETCH_NUM) as [$listeId, $sayi]) {
            if (isset($listeler[(int) $listeId])) {
                $listeler[(int) $listeId]['acik_sayi'] = (int) $sayi;
            }
        }
        return array_values($listeler);
    }

    /** Tek liste nesnesi (bölümleriyle); kullanıcının değilse null. */
    public static function nesne(int $id, int $kullaniciId): ?array
    {
        foreach (self::hepsi($kullaniciId) as $liste) {
            if ($liste['id'] === $id) {
                return $liste;
            }
        }
        return null;
    }

    // ------------------------------------------------------------------
    // Liste yönetimi
    // ------------------------------------------------------------------

    /** Yeni liste; "Genel" bölümüyle başlar, sona eklenir. */
    public static function olustur(int $kullaniciId, array $girdi): array
    {
        $ad = self::adTemizle($girdi['ad'] ?? '', 'ad', 'Liste');
        $renk = self::secenek($girdi['renk'] ?? 'adacayi', array_keys(self::RENKLER), 'renk', 'Geçerli bir renk seçin.');
        $ikon = self::secenek($girdi['ikon'] ?? 'notlar', array_keys(self::IKONLAR), 'ikon', 'Geçerli bir simge seçin.');
        $id = Veritabani::islem(function () use ($kullaniciId, $ad, $renk, $ikon): int {
            $pdo = Veritabani::baglan();
            Kota::kilitle($kullaniciId);
            Kota::listeDenetle($kullaniciId);
            self::adBostaMi($kullaniciId, $ad, null);
            $sira = $pdo->prepare('SELECT COALESCE(MAX(sira), 0) + 1 FROM listeler WHERE kullanici_id = ?');
            $sira->execute([$kullaniciId]);
            try {
                $pdo->prepare('INSERT INTO listeler (kullanici_id, ad, renk, ikon, sira) VALUES (?, ?, ?, ?, ?)')
                    ->execute([$kullaniciId, $ad, $renk, $ikon, (int) $sira->fetchColumn()]);
            } catch (PDOException $h) {
                self::yinelenenAd($h, 'Bu adla bir liste zaten var.');
            }
            $listeId = (int) $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO bolumler (kullanici_id, liste_id, ad, sira) VALUES (?, ?, ?, 0)')
                ->execute([$kullaniciId, $listeId, 'Genel']);
            return $listeId;
        });
        return self::nesne($id, $kullaniciId);
    }

    /**
     * Kısmi güncelleme: ad, renk, ikon. Sistem listesinin adı değişmez (409).
     * @return array|null liste nesnesi; kullanıcının değilse null
     */
    public static function guncelle(int $id, int $kullaniciId, array $girdi): ?array
    {
        $var = Veritabani::islem(function () use ($id, $kullaniciId, $girdi): bool {
            $liste = self::kilitle($id, $kullaniciId);
            if ($liste === null) {
                return false;
            }
            $set = [];
            $deger = [];
            if (array_key_exists('ad', $girdi)) {
                $ad = self::adTemizle($girdi['ad'], 'ad', 'Liste');
                if ((int) $liste['sistem'] === 1 && $ad !== $liste['ad']) {
                    throw new DogrulamaHatasi('"Görevlerim" listesinin adı değiştirilemez.', ['ad' => 'Bu listenin adı değiştirilemez.'], 409);
                }
                if ($ad !== $liste['ad']) {
                    self::adBostaMi($kullaniciId, $ad, $id);
                    $set[] = 'ad = ?';
                    $deger[] = $ad;
                }
            }
            if (array_key_exists('renk', $girdi)) {
                $set[] = 'renk = ?';
                $deger[] = self::secenek($girdi['renk'], array_keys(self::RENKLER), 'renk', 'Geçerli bir renk seçin.');
            }
            if (array_key_exists('ikon', $girdi)) {
                $set[] = 'ikon = ?';
                $deger[] = self::secenek($girdi['ikon'], array_keys(self::IKONLAR), 'ikon', 'Geçerli bir simge seçin.');
            }
            if ($set) {
                $deger[] = $id;
                try {
                    // $set yalnızca yukarıdaki sabit "sütun = ?" parçalarından oluşur
                    Veritabani::baglan()->prepare('UPDATE listeler SET ' . implode(', ', $set) . ' WHERE id = ?')->execute($deger);
                } catch (PDOException $h) {
                    self::yinelenenAd($h, 'Bu adla bir liste zaten var.');
                }
            }
            return true;
        });
        return $var ? self::nesne($id, $kullaniciId) : null;
    }

    /**
     * Listeyi siler; bütün notları (çöptekiler dahil) "Görevlerim" listesinin ilk bölümüne taşınır, sonra liste gider.
     * Sistem listesi silinemez (409).
     * @return array|null {tasinan, hedef_liste_id, hedef_bolum_id}; kullanıcının değilse null
     */
    public static function sil(int $id, int $kullaniciId): ?array
    {
        return Veritabani::islem(function () use ($id, $kullaniciId): ?array {
            $liste = self::kilitle($id, $kullaniciId);
            if ($liste === null) {
                return null;
            }
            if ((int) $liste['sistem'] === 1) {
                throw new DogrulamaHatasi('"Görevlerim" listesi silinemez.', [], 409);
            }
            $pdo = Veritabani::baglan();
            $hedefListe = self::sistemListesiId($kullaniciId);
            $hedefBolum = self::ilkBolumId($kullaniciId, $hedefListe);
            if ($hedefBolum === 0) {
                throw new DogrulamaHatasi('Hedef bölüm bulunamadı.', [], 500);
            }
            // Bölüm sırasına, sonra not sırasına göre taşınır: göreli sıra korunur, hedefin sonuna eklenir
            $s = $pdo->prepare(
                'SELECT n.id FROM notlar n JOIN bolumler b ON b.id = n.bolum_id
                 WHERE n.liste_id = ? AND n.kullanici_id = ? ORDER BY b.sira, b.id, n.sira, n.id FOR UPDATE'
            );
            $s->execute([$id, $kullaniciId]);
            $tasinan = self::notlariTasi($kullaniciId, $s->fetchAll(PDO::FETCH_COLUMN), $hedefListe, $hedefBolum);
            // Bir not bile kalmadığı doğrulanmadan silinmez
            $kalan = $pdo->prepare('SELECT COUNT(*) FROM notlar WHERE liste_id = ?');
            $kalan->execute([$id]);
            if ((int) $kalan->fetchColumn() !== 0) {
                throw new DogrulamaHatasi('Görevler taşınamadı, liste silinmedi.', [], 500);
            }
            $pdo->prepare('DELETE FROM listeler WHERE id = ? AND kullanici_id = ?')->execute([$id, $kullaniciId]);
            return ['tasinan' => $tasinan, 'hedef_liste_id' => $hedefListe, 'hedef_bolum_id' => $hedefBolum];
        });
    }

    /** Listenin son seçilen görünümünü kaydeder. Kullanıcının değilse false. */
    public static function gorunumKaydet(int $id, int $kullaniciId, mixed $gorunum): bool
    {
        $gorunum = self::secenek($gorunum, self::GORUNUMLER, 'gorunum', 'Görünüm liste ya da kanban olmalı.');
        Veritabani::baglan()->prepare('UPDATE listeler SET gorunum = ? WHERE id = ? AND kullanici_id = ?')->execute([$gorunum, $id, $kullaniciId]);
        return self::kullanicininMi($id, $kullaniciId);
    }

    // ------------------------------------------------------------------
    // Bölüm yönetimi
    // ------------------------------------------------------------------

    /** Listenin sonuna bölüm ekler. Liste kullanıcının değilse null. */
    public static function bolumEkle(int $listeId, int $kullaniciId, mixed $adGirdi): ?array
    {
        $ad = self::adTemizle($adGirdi, 'ad', 'Bölüm');
        return Veritabani::islem(function () use ($listeId, $kullaniciId, $ad): ?array {
            if (self::kilitle($listeId, $kullaniciId) === null) {
                return null;
            }
            Kota::bolumDenetle($listeId); // liste satırı kilitli (kilitle): aynı listeye eş zamanlı bölüm eklenemez
            self::bolumAdiBostaMi($listeId, $ad, null);
            $pdo = Veritabani::baglan();
            $sira = $pdo->prepare('SELECT COALESCE(MAX(sira), 0) + 1 FROM bolumler WHERE liste_id = ?');
            $sira->execute([$listeId]);
            try {
                $pdo->prepare('INSERT INTO bolumler (kullanici_id, liste_id, ad, sira) VALUES (?, ?, ?, ?)')
                    ->execute([$kullaniciId, $listeId, $ad, (int) $sira->fetchColumn()]);
            } catch (PDOException $h) {
                self::yinelenenAd($h, 'Bu listede bu adla bir bölüm zaten var.');
            }
            return ['id' => (int) $pdo->lastInsertId(), 'ad' => $ad, 'liste_id' => $listeId];
        });
    }

    /** Bölümü yeniden adlandırır. Bölüm kullanıcının değilse null. */
    public static function bolumAdlandir(int $bolumId, int $kullaniciId, mixed $adGirdi): ?array
    {
        $ad = self::adTemizle($adGirdi, 'ad', 'Bölüm');
        return Veritabani::islem(function () use ($bolumId, $kullaniciId, $ad): ?array {
            $listeId = self::bolumKilitle($bolumId, $kullaniciId);
            if ($listeId === 0) {
                return null;
            }
            self::bolumAdiBostaMi($listeId, $ad, $bolumId);
            try {
                Veritabani::baglan()->prepare('UPDATE bolumler SET ad = ? WHERE id = ?')->execute([$ad, $bolumId]);
            } catch (PDOException $h) {
                self::yinelenenAd($h, 'Bu listede bu adla bir bölüm zaten var.');
            }
            return ['id' => $bolumId, 'ad' => $ad, 'liste_id' => $listeId];
        });
    }

    /**
     * Bölümü siler; notları (çöptekiler dahil) $hedefBolumId'ye taşınır. En az bir bölüm kalmalı (409).
     * Bölümde not varsa hedef zorunludur; hedef aynı listede, başka bir bölüm olmalı.
     * @return array|null {tasinan, hedef_bolum_id}; bölüm kullanıcının değilse null
     */
    public static function bolumSil(int $bolumId, int $kullaniciId, mixed $hedefGirdi): ?array
    {
        return Veritabani::islem(function () use ($bolumId, $kullaniciId, $hedefGirdi): ?array {
            $listeId = self::bolumKilitle($bolumId, $kullaniciId);
            if ($listeId === 0) {
                return null;
            }
            $pdo = Veritabani::baglan();
            $say = $pdo->prepare('SELECT COUNT(*) FROM bolumler WHERE liste_id = ?');
            $say->execute([$listeId]);
            if ((int) $say->fetchColumn() < 2) {
                throw new DogrulamaHatasi('Listede en az bir bölüm kalmalı.', [], 409);
            }
            $s = $pdo->prepare(
                'SELECT id FROM notlar WHERE bolum_id = ? AND kullanici_id = ? ORDER BY sira, id FOR UPDATE'
            );
            $s->execute([$bolumId, $kullaniciId]);
            $notlar = $s->fetchAll(PDO::FETCH_COLUMN);
            $hedef = null;
            if ($notlar || $hedefGirdi !== null) {
                $hata = ['hedef_bolum_id' => 'Görevlerin taşınacağı bir bölüm seçin.'];
                if (!is_int($hedefGirdi) || $hedefGirdi === $bolumId || self::bolumunListesi($kullaniciId, $hedefGirdi) !== $listeId) {
                    throw new DogrulamaHatasi($hata['hedef_bolum_id'], $hata);
                }
                $hedef = $hedefGirdi;
            }
            $tasinan = $hedef === null ? 0 : self::notlariTasi($kullaniciId, $notlar, $listeId, $hedef);
            $pdo->prepare('DELETE FROM bolumler WHERE id = ? AND kullanici_id = ?')->execute([$bolumId, $kullaniciId]);
            return ['tasinan' => $tasinan, 'hedef_bolum_id' => $hedef];
        });
    }

    // ------------------------------------------------------------------

    /** Verilen notları sırayla hedef bölümün sonuna taşır; taşınan sayısını verir. islem() içinde çağrılır. */
    private static function notlariTasi(int $kullaniciId, array $notIdleri, int $hedefListe, int $hedefBolum): int
    {
        $pdo = Veritabani::baglan();
        $son = $pdo->prepare('SELECT COALESCE(MAX(sira), 0) FROM notlar WHERE bolum_id = ?');
        $son->execute([$hedefBolum]);
        $sira = (int) $son->fetchColumn();
        $guncelle = $pdo->prepare('UPDATE notlar SET liste_id = ?, bolum_id = ?, sira = ? WHERE id = ? AND kullanici_id = ?');
        foreach ($notIdleri as $notId) {
            $guncelle->execute([$hedefListe, $hedefBolum, ++$sira, $notId, $kullaniciId]);
        }
        return count($notIdleri);
    }

    /** Liste satırını kilitler ve verir; kullanıcının değilse null. */
    private static function kilitle(int $id, int $kullaniciId): ?array
    {
        $s = Veritabani::baglan()->prepare('SELECT * FROM listeler WHERE id = ? AND kullanici_id = ? FOR UPDATE');
        $s->execute([$id, $kullaniciId]);
        return $s->fetch() ?: null;
    }

    /** Bölümün listesini kilitleyerek (aynı listedeki bölüm işlemleri sıraya girer) verir; kullanıcının değilse 0. */
    private static function bolumKilitle(int $bolumId, int $kullaniciId): int
    {
        $listeId = self::bolumunListesi($kullaniciId, $bolumId);
        return $listeId !== 0 && self::kilitle($listeId, $kullaniciId) !== null ? $listeId : 0;
    }

    /** Liste var ve bu kullanıcının mı? */
    public static function kullanicininMi(int $id, int $kullaniciId): bool
    {
        $s = Veritabani::baglan()->prepare('SELECT 1 FROM listeler WHERE id = ? AND kullanici_id = ?');
        $s->execute([$id, $kullaniciId]);
        return (bool) $s->fetchColumn();
    }

    /** Ad: tek satıra indirilir, kırpılır, ≤24 karakter. $etiket hata iletisi için ("Liste", "Bölüm"). */
    private static function adTemizle(mixed $ad, string $alan, string $etiket): string
    {
        $bos = "$etiket adı boş olamaz.";
        if (!is_string($ad)) {
            throw new DogrulamaHatasi($bos, [$alan => $bos]);
        }
        $ad = trim((string) preg_replace('/[\p{Cc}\p{Cs}\p{Zl}\p{Zp}\s]+/u', ' ', $ad));
        if ($ad === '') {
            throw new DogrulamaHatasi($bos, [$alan => $bos]);
        }
        if (mb_strlen($ad) > self::AD_EN_COK) {
            $m = "$etiket adı en çok " . self::AD_EN_COK . ' karakter olabilir.';
            throw new DogrulamaHatasi($m, [$alan => $m]);
        }
        return $ad;
    }

    private static function secenek(mixed $deger, array $izinli, string $alan, string $mesaj): string
    {
        if (!is_string($deger) || !in_array($deger, $izinli, true)) {
            throw new DogrulamaHatasi($mesaj, [$alan => $mesaj]);
        }
        return $deger;
    }

    /** Kullanıcının başka bir listesi bu adı (büyük/küçük harfe bakmadan) taşıyorsa hata. */
    private static function adBostaMi(int $kullaniciId, string $ad, ?int $haricId): void
    {
        $s = Veritabani::baglan()->prepare('SELECT id, ad FROM listeler WHERE kullanici_id = ?');
        $s->execute([$kullaniciId]);
        self::yinelenenKontrol($s->fetchAll(), $ad, $haricId, 'Bu adla bir liste zaten var.');
    }

    private static function bolumAdiBostaMi(int $listeId, string $ad, ?int $haricId): void
    {
        $s = Veritabani::baglan()->prepare('SELECT id, ad FROM bolumler WHERE liste_id = ?');
        $s->execute([$listeId]);
        self::yinelenenKontrol($s->fetchAll(), $ad, $haricId, 'Bu listede bu adla bir bölüm zaten var.');
    }

    private static function yinelenenKontrol(array $satirlar, string $ad, ?int $haricId, string $mesaj): void
    {
        foreach ($satirlar as $satir) {
            if ((int) $satir['id'] !== $haricId && mb_strtolower($satir['ad']) === mb_strtolower($ad)) {
                throw new DogrulamaHatasi($mesaj, ['ad' => $mesaj], 422);
            }
        }
    }

    /** Veritabanının benzersizlik hatası (1062, yarış ya da harmanlama farkı) kullanıcıya ad çakışması olarak döner. */
    private static function yinelenenAd(PDOException $h, string $mesaj): never
    {
        if (($h->errorInfo[1] ?? 0) === 1062) {
            throw new DogrulamaHatasi($mesaj, ['ad' => $mesaj], 422);
        }
        throw $h;
    }
}
