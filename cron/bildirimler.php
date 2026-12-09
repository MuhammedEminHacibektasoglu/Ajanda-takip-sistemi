<?php
// Bildirim cron'u (hostingte her 15 dakikada bir). Ayrıntı: cron/BENIOKU.md
//   php cron/bildirimler.php [--ayrinti] [--simdi="2026-12-10 06:00"]
//
//   (a) Zamanı gelmiş hatırlatıcılar → site içi bildirim (Hatirlatici::vadesiGelenleriIsle)
//   (b) E-posta özeti (OzetEpostasi::hepsiniGonder)
//   (c) Periyodik asistan soruları: zamanı gelen şablon için bekleyen kayıt + bildirim (AsistanBekleyen::vadesiGelenleriIsle)
// Tek örnek (flock). Yalnızca komut satırından çalışır; web'den çağrılırsa 404. Hatalar depo/gunluk/cron.log'a yazılır.
// --simdi: şimdiki anı UTC olarak verir (örn. "2026-12-10 06:00"); YALNIZCA geliştirme ortamında (config uygulama.ortam = 'gelistirme').
// --ayrinti: sonuç satırını ekrana da yazar (varsayılan sessiz: cron her çıktıyı e-posta ile bildirir).

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$kok = dirname(__DIR__);
require $kok . '/app/core/yardimcilar.php';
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
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', $kok . '/depo/gunluk/php.log');
error_reporting(E_ALL);

const CRON_GUNLUK = 'cron.log';
$secenekler = getopt('', ['simdi:', 'ayrinti']);
$ayrinti = isset($secenekler['ayrinti']);

try {
    $simdi = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    if (isset($secenekler['simdi'])) {
        if (Yapilandirma::uretimMi()) {
            fwrite(STDERR, "--simdi yalnızca geliştirme ortamında kullanılabilir.\n");
            exit(1);
        }
        $verilen = DateTimeImmutable::createFromFormat('!Y-m-d H:i', (string) $secenekler['simdi'], new DateTimeZone('UTC'));
        if ($verilen === false) {
            fwrite(STDERR, "--simdi biçimi: \"YYYY-AA-GG SS:DD\" (UTC).\n");
            exit(1);
        }
        $simdi = $verilen;
    }

    // Tek örnek: önceki çalıştırma sürüyorsa bu çalıştırma hiçbir şey yapmadan çıkar
    $kilit = fopen($kok . '/depo/gunluk/bildirimler.kilit', 'c');
    if ($kilit === false || !flock($kilit, LOCK_EX | LOCK_NB)) {
        Gunluk::yaz('bilgi', 'Başka bir örnek çalışıyor, çıkıldı.', CRON_GUNLUK);
        exit(0);
    }

    $durum = 0;
    $satirlar = [];
    // Her adım ayrı yakalanır: birinin hatası ötekini durdurmaz
    try {
        $a = Hatirlatici::vadesiGelenleriIsle($simdi);
        $satirlar[] = "hatırlatıcı: {$a['bildirim']} bildirim, {$a['kapatilan']} süresi geçip kapatıldı, {$a['atlanan']} atlandı (tamamlanmış/çöpte), {$a['hata']} hata";
    } catch (Throwable $h) {
        $durum = 1;
        Gunluk::yaz('hata', 'Hatırlatıcılar işlenemedi: ' . $h->getMessage(), CRON_GUNLUK);
    }
    try {
        $b = OzetEpostasi::hepsiniGonder($simdi);
        $satirlar[] = "özet: {$b['gonderilen']} gönderildi, {$b['bos']} boş, {$b['atlanan']} atlandı, {$b['hata']} hata";
    } catch (Throwable $h) {
        $durum = 1;
        Gunluk::yaz('hata', 'Özet e-postaları işlenemedi: ' . $h->getMessage(), CRON_GUNLUK);
    }
    try {
        $c = AsistanBekleyen::vadesiGelenleriIsle($simdi);
        $satirlar[] = "periyodik soru: {$c['olusan']} bekleyen oluştu, {$c['kacirilan']} eskisi kaçırıldı, {$c['hata']} hata";
    } catch (Throwable $h) {
        $durum = 1;
        Gunluk::yaz('hata', 'Periyodik sorular işlenemedi: ' . $h->getMessage(), CRON_GUNLUK);
    }
    $ozet = $simdi->format('Y-m-d H:i') . ' UTC · ' . implode(' · ', $satirlar);
    Gunluk::yaz('bilgi', $ozet, CRON_GUNLUK);
    if ($ayrinti) {
        echo $ozet, "\n";
    }
    exit($durum);
} catch (Throwable $h) {
    Gunluk::yaz('hata', 'Cron çöktü: ' . $h->getMessage() . ' (' . $h->getFile() . ':' . $h->getLine() . ')', CRON_GUNLUK);
    fwrite(STDERR, "Hata: " . $h->getMessage() . "\n");
    exit(1);
}
