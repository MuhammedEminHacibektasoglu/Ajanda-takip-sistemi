<?php
// Ön denetleyici: her istek buradan geçer (.htaccess yönlendirir).

declare(strict_types=1);

// PHP'nin yerleşik sunucusunda gerçek dosyalar (css, js) doğrudan sunulur
if (PHP_SAPI === 'cli-server') {
    $dosya = __DIR__ . rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if (is_file($dosya) && $dosya !== __FILE__) {
        return false;
    }
}

$kok = dirname(__DIR__);
require $kok . '/app/core/yardimcilar.php';

// Sınıf adı = dosya adı; app/ altındaki üç dizinde aranır
spl_autoload_register(function (string $sinif) use ($kok): void {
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
error_reporting(E_ALL);
set_error_handler(function (int $no, string $mesaj, string $dosya, int $satir): bool {
    Gunluk::yaz('uyari', "$mesaj ($dosya:$satir)");
    return true;
});
set_exception_handler(function (Throwable $hata): void {
    Gunluk::yaz('hata', get_class($hata) . ': ' . $hata->getMessage() . ' (' . $hata->getFile() . ':' . $hata->getLine() . ')');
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

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; frame-ancestors 'none'; form-action 'self'");

Oturum::baslat();

$yonlendirici = new Router();
(require $kok . '/app/yollar.php')($yonlendirici);
$yonlendirici->calistir($_SERVER['REQUEST_METHOD'], $_SERVER['REQUEST_URI']);
