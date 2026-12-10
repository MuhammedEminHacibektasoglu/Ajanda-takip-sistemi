<?php
// Güvenli oturum başlatma, giriş bilgisi ve tek seferlik (flash) mesajlar.
// Oturum tembel başlar: çerez yoksa ve sayfa jeton/flash gerektirmiyorsa hiç açılmaz
// (Csrf::jeton() ve flash() oturumu kendileri başlatır).

class Oturum
{
    public const AD = 'ajanda_oturum';
    public const OMUR_SN = 7200;   // oturum dosyası bu süre dokunulmazsa ölüdür (cron temizliği de bunu kullanır)

    public static function baslat(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        session_name(self::AD);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) self::OMUR_SN);
        // Önbellek başlıklarını Yanit yönetir
        session_cache_limiter('');
        // Oturum dosyaları paylaşımlı hostingte başkalarının temizlik ayarına bağlı kalmasın
        $dizin = __DIR__ . '/../../depo/oturumlar';
        if (!is_dir($dizin)) {
            @mkdir($dizin, 0700, true);
        }
        if (is_dir($dizin) && is_writable($dizin)) {
            session_save_path($dizin);
        }
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => self::httpsMi(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    /** İstekte oturum çerezi geldi mi? (index.php oturumu yalnızca o zaman açar.) */
    public static function cerezVarMi(): bool
    {
        return isset($_COOKIE[self::AD]);
    }

    /** Çerez Secure olsun mu / HSTS gönderilsin mi? İstek HTTPS ise ya da config → uygulama.zorla_https açıksa. */
    public static function httpsMi(): bool
    {
        return self::istekHttpsMi() || Yapilandirma::al('uygulama.zorla_https', false) === true;
    }

    /**
     * Bu istek gerçekten HTTPS ile mi geldi? X-Forwarded-Proto istemci tarafından yazılabilir:
     * yalnızca bağlantıyı kuran adres güvenilir vekil listesindeyse (Istek) dikkate alınır.
     */
    public static function istekHttpsMi(): bool
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return true;
        }
        return strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https' && Istek::guvenilirVekilMi();
    }

    /** Girişte ve yetki değişince çağrılır (oturum sabitlemeyi önler). */
    public static function yenile(): void
    {
        self::baslat();
        session_regenerate_id(true);
    }

    public static function girisYap(array $kullanici): void
    {
        self::yenile();
        // Yeni kimlik, yeni CSRF jetonu
        unset($_SESSION['csrf']);
        $_SESSION['kullanici'] = [
            'id'         => (int) $kullanici['id'],
            'ad'         => $kullanici['ad'] ?? '',
            'rol'        => $kullanici['rol'] ?? 'kullanici',
            'dogrulandi' => !empty($kullanici['eposta_dogrulandi']),
            'surum'      => (int) ($kullanici['oturum_surumu'] ?? 1),
        ];
    }

    /** Şifre değişince geçerli oturum yeni sürümle güncellenir (diğer oturumlar eski sürümde kalıp düşer). */
    public static function surumuGuncelle(int $surum): void
    {
        if (isset($_SESSION['kullanici'])) {
            $_SESSION['kullanici']['surum'] = $surum;
        }
    }

    /** Her istekte veritabanındaki güncel hesap bilgisi oturuma işlenir. */
    public static function kullaniciyiGuncelle(array $kayit): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }
        $_SESSION['kullanici']['ad'] = $kayit['ad'];
        $_SESSION['kullanici']['rol'] = $kayit['rol'];
        $_SESSION['kullanici']['dogrulandi'] = !empty($kayit['eposta_dogrulandi']);
    }

    public static function cikisYap(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            // Tarayıcıdaki oturum çerezi de silinir
            $c = session_get_cookie_params();
            setcookie(self::AD, '', [
                'expires'  => time() - 3600,
                'path'     => $c['path'],
                'domain'   => $c['domain'],
                'secure'   => $c['secure'],
                'httponly' => $c['httponly'],
                'samesite' => $c['samesite'] ?: 'Lax',
            ]);
            session_destroy();
        }
        unset($_COOKIE[self::AD]);
    }

    public static function kullanici(): ?array
    {
        return $_SESSION['kullanici'] ?? null;
    }

    public static function girisliMi(): bool
    {
        return self::kullanici() !== null;
    }

    public static function yoneticiMi(): bool
    {
        return (self::kullanici()['rol'] ?? '') === 'yonetici';
    }

    /** Sonraki sayfada gösterilecek mesaj. $tur: basari | hata | bilgi */
    public static function flash(string $tur, string $mesaj): void
    {
        self::baslat();
        $_SESSION['flash'][] = ['tur' => $tur, 'mesaj' => $mesaj];
    }

    /** Bekleyen mesajları verir ve siler. Oturum yoksa mesaj da yoktur. */
    public static function flashlariAl(): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return [];
        }
        $liste = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $liste;
    }

    /**
     * Doğrulama hatasında POST yanıtı çizilmez, forma yönlendirilir (PRG: sayfa yenilenince "formu yeniden gönder" çıkmaz).
     * Hatalar ve eski değerler (şifre ASLA) bir sonraki GET'e kadar oturumda tutulur.
     */
    public static function formDurumuKoy(string $anahtar, array $veri): void
    {
        self::baslat();
        $_SESSION['form_durumu'][$anahtar] = $veri;
    }

    /** Kaydedilen form durumunu verir ve siler; yoksa boş dizi. */
    public static function formDurumuAl(string $anahtar): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return [];
        }
        $veri = $_SESSION['form_durumu'][$anahtar] ?? [];
        unset($_SESSION['form_durumu'][$anahtar]);
        return is_array($veri) ? $veri : [];
    }

    /** Oturum süresi dolunca (419) forma geri dönerken korunacak alanlar. Şifre asla saklanmaz. */
    public static function eskiGirdiKoy(array $alanlar): void
    {
        self::baslat();
        $_SESSION['eski_girdi'] = $alanlar;
    }

    /** Korunan alanları verir ve siler. */
    public static function eskiGirdiAl(): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return [];
        }
        $girdi = $_SESSION['eski_girdi'] ?? [];
        unset($_SESSION['eski_girdi']);
        return is_array($girdi) ? $girdi : [];
    }
}
