<?php
// Göç 001'den sonra bir kez çalıştırılır: tetik_utc'si henüz boş (NULL) olan hatırlatıcıları doldurur.
//
//   php veritabani/gocler/001b-tetik-doldur.php
//
// 001-hatirlatici-tetik.sql sütunu ekler ama mevcut satırları hesaplamaz; cron yalnızca tetik_utc <= şimdi olanlara baktığı için
// bu betik çalışmazsa eski hatırlatıcılar hiç tetiklenmez. Betik, tetik_utc'si NULL olan satırı bulunan her kullanıcının
// hatırlatıcılarını Hatirlatici::kullaniciyiYenile ile yeniden hesaplar (geçmişe düşen tetikler gonderildi = 1 olur, bildirim üretilmez;
// ana tarihi olmayan notların hatırlatıcıları silinir). Idempotenttir: ikinci çalıştırmada NULL kalmadığı için hiçbir şey yapmaz.
// Yalnızca komut satırından çalışır.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$kok = dirname(__DIR__, 2);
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

try {
    $kullanicilar = Veritabani::baglan()->query('SELECT DISTINCT kullanici_id FROM hatirlaticilar WHERE tetik_utc IS NULL')
        ->fetchAll(PDO::FETCH_COLUMN);
    foreach ($kullanicilar as $kid) {
        Hatirlatici::kullaniciyiYenile((int) $kid);
    }
    $kalan = (int) Veritabani::baglan()->query('SELECT COUNT(*) FROM hatirlaticilar WHERE tetik_utc IS NULL')->fetchColumn();
    echo count($kullanicilar), " kullanıcının hatırlatıcıları yenilendi; tetik_utc boş kalan: $kalan\n";
} catch (Throwable $h) {
    fwrite(STDERR, 'Hata: ' . $h->getMessage() . "\n");
    exit(1);
}
