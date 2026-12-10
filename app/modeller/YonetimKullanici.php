<?php
// Yönetim paneli: kullanıcı listesi, ayrıntı ve yönetici eylemleri. SQL yalnızca burada.
// Eylemler tek transaction'da, ilgili kullanıcı satırları kilitliyken çalışır; kurallar sunucudadır:
//  - yönetici kendi yetkisini alamaz, kendini askıya alamaz/silemez
//  - son aktif yönetici askıya alınamaz, yetkisi alınamaz, silinemez
//  - eylemi yapan hesap, kilit alındıktan sonra hâlâ aktif yönetici mi diye yeniden denetlenir (eşzamanlı yetki alma yarışı)

class YonetimKullanici
{
    public const SAYFA_BOYU = 25;
    /** Sıralama anahtarı => sütun (beyaz liste; sorguya yalnızca bu değerler girer). */
    public const SIRALAMALAR = ['kayit' => 'k.olusturma', 'giris' => 'k.son_giris', 'eposta' => 'k.eposta'];

    /** @return array{toplam:int, yeni7:int, askida:int, yonetici:int} */
    public static function ozet(): array
    {
        $d = Veritabani::baglan()->query(
            "SELECT COUNT(*) AS toplam,
                    COALESCE(SUM(olusturma >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 7 DAY)), 0) AS yeni7,
                    COALESCE(SUM(durum = 'askida'), 0) AS askida,
                    COALESCE(SUM(rol = 'yonetici'), 0) AS yonetici
             FROM kullanicilar"
        )->fetch();
        return array_map('intval', $d);
    }

    /**
     * Süzülmüş, sıralı, sayfalı liste. $suz: q, rol (kullanici|yonetici|''), durum (aktif|askida|''), sirala, yon (asc|desc), sayfa.
     * Bilinmeyen değerler varsayılana düşer. Dönen 'suz' temizlenmiş süzgeçtir.
     * @return array{satirlar:array[], toplam:int, sayfa:int, sayfa_sayisi:int, suz:array}
     */
    public static function liste(array $suz): array
    {
        $q = mb_substr(trim((string) ($suz['q'] ?? '')), 0, 100);
        $rol = in_array($suz['rol'] ?? '', ['kullanici', 'yonetici'], true) ? $suz['rol'] : '';
        $durum = in_array($suz['durum'] ?? '', ['aktif', 'askida'], true) ? $suz['durum'] : '';
        $sirala = isset(self::SIRALAMALAR[$suz['sirala'] ?? '']) ? $suz['sirala'] : 'kayit';
        $yon = ($suz['yon'] ?? '') === 'asc' ? 'asc' : (($suz['yon'] ?? '') === 'desc' ? 'desc' : ($sirala === 'eposta' ? 'asc' : 'desc'));

        $kosul = ['1 = 1'];
        $arg = [];
        if ($q !== '') {
            // LIKE özel karakterleri kaçışlanır ('!' kaçış karakteri)
            $desen = '%' . strtr($q, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
            $kosul[] = "(k.eposta LIKE ? ESCAPE '!' OR k.ad LIKE ? ESCAPE '!')";
            array_push($arg, $desen, $desen);
        }
        if ($rol !== '') {
            $kosul[] = 'k.rol = ?';
            $arg[] = $rol;
        }
        if ($durum !== '') {
            $kosul[] = 'k.durum = ?';
            $arg[] = $durum;
        }
        $nerede = implode(' AND ', $kosul);
        $pdo = Veritabani::baglan();

        $s = $pdo->prepare("SELECT COUNT(*) FROM kullanicilar k WHERE $nerede");
        $s->execute($arg);
        $toplam = (int) $s->fetchColumn();
        $sayfaSayisi = max(1, (int) ceil($toplam / self::SAYFA_BOYU));
        $sayfa = max(1, min($sayfaSayisi, (int) ($suz['sayfa'] ?? 1)));

        $sutun = self::SIRALAMALAR[$sirala];
        $yonSql = $yon === 'asc' ? 'ASC' : 'DESC';
        $s = $pdo->prepare(
            "SELECT k.id, k.eposta, k.ad, k.rol, k.durum, k.eposta_dogrulandi, k.saat_dilimi, k.olusturma, k.son_giris,
                    (SELECT COUNT(*) FROM notlar n WHERE n.kullanici_id = k.id AND n.silindi_at IS NULL) AS not_sayisi
             FROM kullanicilar k WHERE $nerede
             ORDER BY $sutun $yonSql, k.id $yonSql
             LIMIT " . self::SAYFA_BOYU . ' OFFSET ' . (($sayfa - 1) * self::SAYFA_BOYU) // sütun/yön beyaz listeden, sayılar tam sayı
        );
        $s->execute($arg);
        return [
            'satirlar' => $s->fetchAll(), 'toplam' => $toplam, 'sayfa' => $sayfa, 'sayfa_sayisi' => $sayfaSayisi,
            'suz' => ['q' => $q, 'rol' => $rol, 'durum' => $durum, 'sirala' => $sirala, 'yon' => $yon],
        ];
    }

    /** Ayrıntı sayfası için hesap + istatistikler; yoksa null. */
    public static function ayrinti(int $id): ?array
    {
        $k = Kullanici::bul($id);
        if ($k === null) {
            return null;
        }
        $pdo = Veritabani::baglan();
        $s = $pdo->prepare(
            'SELECT (SELECT COUNT(*) FROM notlar WHERE kullanici_id = :k AND silindi_at IS NULL) AS notlar,
                    (SELECT COUNT(*) FROM notlar WHERE kullanici_id = :k2 AND silindi_at IS NOT NULL) AS copte,
                    (SELECT COUNT(*) FROM listeler WHERE kullanici_id = :k3) AS listeler,
                    (SELECT COUNT(*) FROM asistan_sablonlari WHERE kullanici_id = :k4) AS sablonlar,
                    (SELECT COUNT(*) FROM yuklemeler WHERE kullanici_id = :k5) AS yuklemeler,
                    (SELECT COALESCE(SUM(boyut), 0) FROM yuklemeler WHERE kullanici_id = :k6) AS yukleme_bayt'
        );
        $s->execute(['k' => $id, 'k2' => $id, 'k3' => $id, 'k4' => $id, 'k5' => $id, 'k6' => $id]);
        $k['istatistik'] = array_map('intval', $s->fetch());
        return $k;
    }

    /** IP'nin yalnızca ilk iki bölümü (kişisel veri en aza): 192.168.4.7 → 192.168.x.x, 2001:db8:… → 2001:db8:…  */
    public static function ipKisalt(string $ip): string
    {
        $ikili = @inet_pton($ip);
        if ($ikili === false) {
            return '—';
        }
        if (strlen($ikili) === 4) {
            return ord($ikili[0]) . '.' . ord($ikili[1]) . '.x.x';
        }
        $b = str_split(bin2hex($ikili), 4); // IPv6: 8 grup; ::1 gibi kısaltmalar açılır
        return (ltrim($b[0], '0') ?: '0') . ':' . (ltrim($b[1], '0') ?: '0') . ':…';
    }

    /** Hesabın son giriş denemeleri (başarılı + başarısız), en yeni üstte. IP ham döner; gösterimde kısaltılır. */
    public static function sonGirisler(string $eposta, int $sinir = 10): array
    {
        $s = Veritabani::baglan()->prepare('SELECT basarili, ip, zaman FROM giris_denemeleri WHERE eposta = ? ORDER BY id DESC LIMIT ' . max(1, min(50, $sinir)));
        $s->execute([$eposta]);
        return $s->fetchAll();
    }

    // ------------------------------------------------------------------
    // Eylemler. Hata: DogrulamaHatasi (mesaj kullanıcıya gösterilir).
    // ------------------------------------------------------------------

    /** @return array{0:array,1:array} [yönetici, hedef]; kilitler alınmış ve kurallar denetlenmiş. İşlem içinde çağrılır. */
    private static function kilitle(int $yoneticiId, int $hedefId): array
    {
        // Tüm yönetici satırları + hedef, id sırasıyla kilitlenir (tutarlı sıra: kilitlenme riski az)
        $s = Veritabani::baglan()->prepare("SELECT id, eposta, ad, rol, durum, eposta_dogrulandi FROM kullanicilar WHERE rol = 'yonetici' OR id IN (?, ?) ORDER BY id FOR UPDATE");
        $s->execute([$yoneticiId, $hedefId]);
        $satirlar = [];
        foreach ($s->fetchAll() as $r) {
            $satirlar[(int) $r['id']] = $r;
        }
        $yonetici = $satirlar[$yoneticiId] ?? null;
        if ($yonetici === null || $yonetici['rol'] !== 'yonetici' || $yonetici['durum'] !== 'aktif') {
            throw new DogrulamaHatasi('Bu işlem için yönetici yetkiniz kalmadı.', [], 403);
        }
        $hedef = $satirlar[$hedefId] ?? null;
        if ($hedef === null) {
            throw new DogrulamaHatasi('Kullanıcı bulunamadı.', [], 404);
        }
        $hedef['son_aktif_yonetici'] = $hedef['rol'] === 'yonetici' && $hedef['durum'] === 'aktif'
            && count(array_filter($satirlar, fn($r) => $r['rol'] === 'yonetici' && $r['durum'] === 'aktif')) <= 1;
        return [$yonetici, $hedef];
    }

    public static function askiyaAl(int $yoneticiId, int $hedefId, string $gerekce): array
    {
        $hedef = Veritabani::islem(function () use ($yoneticiId, $hedefId, $gerekce): array {
            [$y, $h] = self::kilitle($yoneticiId, $hedefId);
            if ($yoneticiId === $hedefId) {
                throw new DogrulamaHatasi('Kendi hesabınızı askıya alamazsınız.', [], 409);
            }
            if ($h['son_aktif_yonetici']) {
                throw new DogrulamaHatasi('Son aktif yönetici askıya alınamaz.', [], 409);
            }
            if ($h['durum'] === 'askida') {
                throw new DogrulamaHatasi('Hesap zaten askıda.', [], 409);
            }
            Veritabani::baglan()->prepare("UPDATE kullanicilar SET durum = 'askida' WHERE id = ?")->execute([$hedefId]);
            YonetimKaydi::yaz($y, $h, 'askiya_al', $gerekce !== '' ? ['gerekce' => $gerekce] : []);
            return $h;
        });
        return $hedef;
    }

    public static function etkinlestir(int $yoneticiId, int $hedefId): void
    {
        Veritabani::islem(function () use ($yoneticiId, $hedefId): void {
            [$y, $h] = self::kilitle($yoneticiId, $hedefId);
            if ($h['durum'] === 'aktif') {
                throw new DogrulamaHatasi('Hesap zaten aktif.', [], 409);
            }
            Veritabani::baglan()->prepare("UPDATE kullanicilar SET durum = 'aktif' WHERE id = ?")->execute([$hedefId]);
            YonetimKaydi::yaz($y, $h, 'etkinlestir');
        });
    }

    public static function yoneticiYap(int $yoneticiId, int $hedefId): void
    {
        Veritabani::islem(function () use ($yoneticiId, $hedefId): void {
            [$y, $h] = self::kilitle($yoneticiId, $hedefId);
            if ($h['rol'] === 'yonetici') {
                throw new DogrulamaHatasi('Kullanıcı zaten yönetici.', [], 409);
            }
            if ($h['durum'] !== 'aktif') {
                throw new DogrulamaHatasi('Askıdaki hesap yönetici yapılamaz; önce etkinleştirin.', [], 409);
            }
            Veritabani::baglan()->prepare("UPDATE kullanicilar SET rol = 'yonetici' WHERE id = ?")->execute([$hedefId]);
            YonetimKaydi::yaz($y, $h, 'yonetici_yap');
        });
    }

    public static function yetkiyiAl(int $yoneticiId, int $hedefId): void
    {
        Veritabani::islem(function () use ($yoneticiId, $hedefId): void {
            [$y, $h] = self::kilitle($yoneticiId, $hedefId);
            if ($yoneticiId === $hedefId) {
                throw new DogrulamaHatasi('Kendi yönetici yetkinizi alamazsınız.', [], 409);
            }
            if ($h['son_aktif_yonetici']) {
                throw new DogrulamaHatasi('Son aktif yöneticinin yetkisi alınamaz.', [], 409);
            }
            if ($h['rol'] !== 'yonetici') {
                throw new DogrulamaHatasi('Kullanıcı zaten yönetici değil.', [], 409);
            }
            Veritabani::baglan()->prepare("UPDATE kullanicilar SET rol = 'kullanici' WHERE id = ?")->execute([$hedefId]);
            YonetimKaydi::yaz($y, $h, 'yetkiyi_al');
        });
    }

    /**
     * Hesabı ve tüm verisini siler. $onayEposta, hesabın e-postasıyla birebir (büyük/küçük harf duyarsız) aynı olmalı.
     * Sıra: şablonlar (MySQL 5.7 FK sırası) → kullanıcı (CASCADE) → commit → yükleme dosyaları.
     * NOT: Aşama 8'in hesap silme yöntemiyle birleştirilmeli.
     */
    public static function sil(int $yoneticiId, int $hedefId, string $onayEposta): void
    {
        $dosyalar = Veritabani::islem(function () use ($yoneticiId, $hedefId, $onayEposta): array {
            [$y, $h] = self::kilitle($yoneticiId, $hedefId);
            if ($yoneticiId === $hedefId) {
                throw new DogrulamaHatasi('Kendi hesabınızı buradan silemezsiniz.', [], 409);
            }
            if ($h['son_aktif_yonetici']) {
                throw new DogrulamaHatasi('Son aktif yönetici silinemez.', [], 409);
            }
            if (epostaNormallestir($onayEposta) !== epostaNormallestir($h['eposta'])) {
                throw new DogrulamaHatasi('Yazdığınız e-posta adresi hesapla uyuşmuyor; hesap silinmedi.', ['onay_eposta' => 'E-posta adresi uyuşmuyor.'], 422);
            }
            $pdo = Veritabani::baglan();
            $s = $pdo->prepare('SELECT depo_adi FROM yuklemeler WHERE kullanici_id = ?');
            $s->execute([$hedefId]);
            $dosyalar = $s->fetchAll(PDO::FETCH_COLUMN);
            YonetimKaydi::yaz($y, $h, 'sil', ['not_sayisi' => self::notSayisi($hedefId), 'yukleme_sayisi' => count($dosyalar)]);
            $pdo->prepare('DELETE FROM asistan_sablonlari WHERE kullanici_id = ?')->execute([$hedefId]);
            $pdo->prepare('DELETE FROM giris_denemeleri WHERE eposta = ?')->execute([$h['eposta']]);
            $pdo->prepare('DELETE FROM kullanicilar WHERE id = ?')->execute([$hedefId]);
            return $dosyalar;
        });
        // Dosyalar transaction BİTİNCE silinir: geri alınırsa satır ile dosya birbirini tutmaya devam eder
        Yukleme::dosyalariSil($dosyalar);
    }

    private static function notSayisi(int $id): int
    {
        $s = Veritabani::baglan()->prepare('SELECT COUNT(*) FROM notlar WHERE kullanici_id = ?');
        $s->execute([$id]);
        return (int) $s->fetchColumn();
    }

    /** Doğrulama e-postasını yeniden gönderir; dakikada en çok 1. Gönderildiyse true. */
    public static function dogrulamaGonder(int $yoneticiId, int $hedefId): bool
    {
        $yonetici = Kullanici::bul($yoneticiId);
        $hedef = Kullanici::bul($hedefId);
        if ($yonetici === null || $hedef === null) {
            throw new DogrulamaHatasi('Kullanıcı bulunamadı.', [], 404);
        }
        if ($hedef['eposta_dogrulandi']) {
            throw new DogrulamaHatasi('E-posta adresi zaten doğrulanmış.', [], 409);
        }
        $gecen = EpostaJetonu::sonUretimdenBeri($hedefId, EpostaJetonu::DOGRULAMA);
        if ($gecen !== null && $gecen < 60) {
            throw new DogrulamaHatasi('Yeni bağlantı için ' . (60 - $gecen) . ' saniye bekleyin.', [], 429);
        }
        $gitti = HesapPostasi::dogrulamaGonder($hedef);
        YonetimKaydi::yaz($yonetici, $hedef, 'dogrulama_gonder', ['gitti' => $gitti]);
        return $gitti;
    }
}
