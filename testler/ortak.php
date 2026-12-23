<?php
// Testlerin ortak başlangıcı: sınıf yükleyici + esit(). Yalnızca komut satırı ve geliştirme ortamı.
// Çalıştırma: php testler/takip.php (hata varsa çıkış kodu 1)

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/app/core/yardimcilar.php';
spl_autoload_register(function (string $sinif): void {
    foreach (['core', 'denetleyiciler', 'modeller'] as $dizin) {
        $yol = dirname(__DIR__) . "/app/$dizin/$sinif.php";
        if (is_file($yol)) {
            require $yol;
            return;
        }
    }
});
if (Yapilandirma::uretimMi()) {
    fwrite(STDERR, "Testler üretimde çalışmaz.\n");
    exit(1);
}

function esit(string $ad, mixed $beklenen, mixed $gelen): void
{
    if ($beklenen !== $gelen) {
        throw new RuntimeException("$ad: beklenen " . json_encode($beklenen, JSON_UNESCAPED_UNICODE) . ', gelen ' . json_encode($gelen, JSON_UNESCAPED_UNICODE));
    }
    echo "tamam  $ad\n";
}

/** Geçici kullanıcıyla $is(kullanıcı id) çalıştırır; sonunda (hata olsa da) kullanıcı ve verisi silinir. */
function geciciKullanici(callable $is): void
{
    $kid = Kullanici::kayitOlustur('test-' . bin2hex(random_bytes(6)) . '@ornek.com', 'test-sifre-1', 'Test');
    try {
        $is($kid);
    } finally {
        Veritabani::baglan()->prepare('DELETE FROM asistan_sablonlari WHERE kullanici_id = ?')->execute([$kid]); // fk_soru_tur (RESTRICT) yüzünden önce
        Veritabani::baglan()->prepare('DELETE FROM kullanicilar WHERE id = ?')->execute([$kid]);
    }
}
