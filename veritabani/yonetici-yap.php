<?php
// İlk (ya da kurtarma) yöneticisini atar. YALNIZCA komut satırından çalışır (web'den 404).
//
//   php veritabani/yonetici-yap.php eposta@ornek.com [--sahip]
//
// Hesap önceden kayıt sayfasından açılmış olmalı. Kullanıcı yönetici yapılır; askıdaysa etkinleştirilir.
// --sahip: hesap ayrıca sitenin TEK sahibi olur (öbür yöneticiler ona dokunamaz); önceki sahibin işareti kalkar.
// Yetki değişikliği yönetim kayıtlarına düşmez (yönetici hesabı yok); sunucu erişimi gerektirdiği için güvenlidir.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$kok = dirname(__DIR__);
require $kok . '/app/core/yardimcilar.php';
spl_autoload_register(function (string $sinif) use ($kok): void {
    foreach (['core', 'denetleyiciler', 'modeller'] as $dizin) {
        $yol = "$kok/app/$dizin/$sinif.php";
        if (is_file($yol)) {
            require $yol;
            return;
        }
    }
});

$eposta = epostaNormallestir((string) ($argv[1] ?? ''));
$sahip = ($argv[2] ?? '') === '--sahip';
if ($eposta === '' || count($argv) !== ($sahip ? 3 : 2)) {
    fwrite(STDERR, "Kullanım: php veritabani/yonetici-yap.php eposta@ornek.com [--sahip]\n");
    exit(1);
}
$kullanici = Kullanici::epostayaGore($eposta);
if ($kullanici === null) {
    fwrite(STDERR, "Bu e-postayla kayıtlı hesap yok: $eposta (önce kayıt sayfasından hesap açın).\n");
    exit(1);
}
Veritabani::baglan()->prepare("UPDATE kullanicilar SET rol = 'yonetici', durum = 'aktif' WHERE id = ?")->execute([$kullanici['id']]);
if ($sahip) {
    Veritabani::baglan()->prepare('UPDATE kullanicilar SET site_sahibi = (id = ?)')->execute([$kullanici['id']]);
}
echo "$eposta artık " . ($sahip ? 'site sahibi ve ' : '') . "yönetici (id {$kullanici['id']}).\n";
