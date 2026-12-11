<?php
// Ön denetleyici: her istek buradan geçer (.htaccess yönlendirir).

declare(strict_types=1);

// PHP'nin yerleşik sunucusunda gerçek dosyalar (css, js) doğrudan sunulur.
// Yalnızca public/ içindeki, adı nokta ile başlamayan dosyalar sunulur.
if (PHP_SAPI === 'cli-server') {
    $istenen = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    $dosya = realpath(__DIR__ . $istenen);
    $kokDizin = realpath(__DIR__);
    if ($dosya !== false && is_file($dosya) && $dosya !== __FILE__
        && str_starts_with($dosya, $kokDizin . DIRECTORY_SEPARATOR)
        && !preg_match('#(^|/)\.#', substr($dosya, strlen($kokDizin) + 1))) {
        return false;
    }
}

$kok = dirname(__DIR__);
// Kurulum senaryosu B1 (KURULUM.md): public/ içeriği belge kökünde, app/ config/ depo/ ... ise başka bir dizindeyse
// bu dizinin yolu belge kökündeki kok.php dosyasından okunur (kok.php: <?php return '/home/KULLANICI/ajanda';).
if (!is_file($kok . '/app/core/yardimcilar.php') && is_file(__DIR__ . '/kok.php')) {
    $kok = rtrim((string) require __DIR__ . '/kok.php', '/\\');
}
if (!is_file($kok . '/app/core/yardimcilar.php')) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Kurulum hatası: uygulama dizini bulunamadı (KURULUM.md, "Dosyaları yükleme").';
    exit;
}
require $kok . '/app/core/yardimcilar.php';

// Sınıf adı = dosya adı; app/ altındaki üç dizinde aranır. PHPMailer ad alanlı olduğu için lib/'den gelir.
spl_autoload_register(function (string $sinif) use ($kok): void {
    $onek = 'PHPMailer\\PHPMailer\\';
    if (str_starts_with($sinif, $onek)) {
        $yol = $kok . '/lib/PHPMailer/src/' . substr($sinif, strlen($onek)) . '.php';
        if (is_file($yol)) {
            require $yol;
        }
        return;
    }
    foreach (['core', 'denetleyiciler', 'modeller'] as $dizin) {
        $yol = "$kok/app/$dizin/$sinif.php";
        if (is_file($yol)) {
            require $yol;
            return;
        }
    }
});

// Hata ayrıntısı ekrana basılmaz, günlüğe yazılır
ini_set('display_errors', '0');
ini_set('log_errors', '1');
try {
    ini_set('error_log', Yapilandirma::depo('gunluk') . '/php.log');
} catch (Throwable) {
    // depo hazırlanamadı: PHP'nin varsayılan hata günlüğü kullanılır; uygulama kendi hatasını verir
}
error_reporting(E_ALL);
set_error_handler(function (int $no, string $mesaj, string $dosya, int $satir): bool {
    // @ ile susturulmuş ya da error_reporting dışı hatalar yok sayılır
    if (!(error_reporting() & $no)) {
        return false;
    }
    Gunluk::yaz('uyari', "$mesaj ($dosya:$satir)");
    return true;
});
set_exception_handler(function (Throwable $hata): void {
    Gunluk::yaz('hata', get_class($hata) . ': ' . $hata->getMessage() . ' (' . $hata->getFile() . ':' . $hata->getLine() . ')');
    // Yarım çizilmiş bir sayfa sızmasın: açık tüm çıktı tamponları atılır
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    // Yalnızca yapılandırma hatasının mesajı güvenle gösterilebilir; ayrıntı yalnızca geliştirmede
    $mesaj = null;
    if ($hata instanceof YapilandirmaHatasi) {
        $mesaj = $hata->getMessage();
    } else {
        try {
            if (!Yapilandirma::uretimMi()) {
                $mesaj = $hata->getMessage();
            }
        } catch (Throwable) {
        }
    }
    if (!headers_sent()) {
        header_remove('Content-Type');
    }
    Yanit::hata(500, $mesaj);
});
// Ölümcül hatalar (bellek, ayrıştırma…) istisna olmadan biter: günlüğe yaz, sade bir 500 ver
register_shutdown_function(function () use ($kok): void {
    $son = error_get_last();
    if ($son === null || !($son['type'] & (E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR))) {
        return;
    }
    Gunluk::yaz('olumcul', $son['message'] . ' (' . $son['file'] . ':' . $son['line'] . ')');
    while (ob_get_level() > 0) {
        @ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Bir hata oluştu. Lütfen daha sonra tekrar deneyin.';
    }
});

// Yapılandırma sorunları (posta sürücüsü) için günde en çok bir uyarı; yapılandırma dosyası yoksa sayfa kendi hatasını verir
try {
    Posta::yapilandirmaUyarisi();
} catch (Throwable) {
}

// zorla_https: HTTP istekleri HTTPS'e 301 ile gider (host config'teki adresten alınır; Host başlığına güvenilmez)
if (Yapilandirma::al('uygulama.zorla_https', false) === true && !Oturum::istekHttpsMi()) {
    $adres = parse_url((string) Yapilandirma::al('uygulama.url', ''));
    $konak = (string) ($adres['host'] ?? '');
    if ($konak !== '' && preg_match('/^[A-Za-z0-9.\-]+$/', $konak)) {
        $kapi = isset($adres['port']) && $adres['port'] !== 80 && $adres['port'] !== 443 ? ':' . (int) $adres['port'] : '';
        // Satır sonu içeremeyen, "/" ile başlayan yol (başka siteye açık yönlendirme olmasın: "//" ile başlamaz)
        $yol = '/' . ltrim((string) preg_replace('/[\r\n\x00-\x20]/', '', $_SERVER['REQUEST_URI'] ?? '/'), '/');
        header('Location: https://' . $konak . $kapi . $yol, true, 301);
        exit;
    }
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; base-uri 'self'; object-src 'none'; form-action 'self'; frame-ancestors 'none'");
if (Oturum::httpsMi()) {
    header('Strict-Transport-Security: max-age=31536000');
}

// Oturum tembel açılır: çerez geldiyse hemen, gelmediyse form/jeton gerektiren sayfa kendisi açar
if (Oturum::cerezVarMi()) {
    Oturum::baslat();
}

$yonlendirici = new Router();
(require $kok . '/app/yollar.php')($yonlendirici);
$yonlendirici->calistir($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
