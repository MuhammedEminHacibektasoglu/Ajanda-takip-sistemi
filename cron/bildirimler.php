<?php
// Bildirim cron'u (hostingte her 15 dakikada bir). Ayrıntı: cron/BENIOKU.md
//   php cron/bildirimler.php [--ayrinti] [--simdi="2026-12-10 06:00"]
//
// Adım sırası: (a), (f), (c), (d), (e), en son (b). Özet en son çalışır: ağır kullanıcı bellek/zaman harcasa da öteki işler tamamlanmış olur.
//   (a) Zamanı gelmiş hatırlatıcılar → site içi bildirim (Hatirlatici::vadesiGelenleriIsle)
//   (b) E-posta özeti (OzetEpostasi::hepsiniGonder); her kullanıcıdan önce bellek memory_limit'in %70'ini aşmışsa kalanlar sonraki çalıştırmaya
//   (c) Periyodik asistan soruları: zamanı gelen şablon için bekleyen kayıt + bildirim (AsistanBekleyen::vadesiGelenleriIsle)
//   (d) Temizlik: okunmuş ve 90 günden eski bildirimler silinir (Bildirim::temizle); 1 yıldan eski yönetim kayıtları silinir (YonetimKaydi::temizle)
//   (e) Eski kayıt temizliği (Temizlik::hepsi): süresi dolmuş/kullanılmış e-posta jetonları (7 gün), başarısız giriş denemeleri ve hız kayıtları (30 gün),
//       bağsız yüklemeler (24 sa; DB + disk), biten periyodik soru kayıtları (90 gün), eski oturum dosyaları (depo/oturumlar/sess_*),
//       7 günden eski doğrulanmamış 'kullanici' hesapları (en çok 100; HesapSilme çekirdeği, denetim kaydı 'otomatik_sil'). Sayılar --ayrinti çıktısında.
//   (f) Bitişi geçmiş etkinlikler tamamlanır (NotEklentisi::gecenEtkinlikleriTamamla); özetten önce ki dünkü ders "gecikenler"e girmesin
// Zaman bütçesi: config cron.butce_sn (varsayılan 240 sn). Aşılınca e-posta özetinde kalan kullanıcılar bir sonraki çalıştırmaya kalır.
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
try {
    ini_set('error_log', Yapilandirma::depo('gunluk') . '/php.log');
} catch (Throwable) {
}
error_reporting(E_ALL);

const CRON_GUNLUK = 'cron.log';

// Ölümcül hata (bellek dolması, ayrıştırma…) istisna atmaz: günlüğe yaz, sahiplenilmiş ama gönderilmemiş özeti geri al
register_shutdown_function(function (): void {
    $son = error_get_last();
    if ($son !== null && ($son['type'] & (E_ERROR | E_PARSE | E_CORE_ERROR | E_COMPILE_ERROR | E_USER_ERROR))) {
        Gunluk::yaz('olumcul', 'Cron ölümcül hata: ' . $son['message'] . ' (' . $son['file'] . ':' . $son['line'] . ')', CRON_GUNLUK);
        try {
            OzetEpostasi::sahiplenmeyiKurtar();
        } catch (Throwable $h) {
            Gunluk::yaz('hata', 'Kapanışta özet sahiplenmesi geri alınamadı: ' . $h->getMessage(), CRON_GUNLUK);
        }
    }
});
$basla = microtime(true);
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
    $kilit = fopen(Yapilandirma::depo('gunluk') . '/bildirimler.kilit', 'c');
    if ($kilit === false) {
        // Kilitsiz çalışmak iki örneğin çakışmasına yol açar: hata verip çıkılır
        Gunluk::yaz('hata', 'Kilit dosyası açılamadı (depo/gunluk/bildirimler.kilit), çıkıldı.', CRON_GUNLUK);
        fwrite(STDERR, "Hata: kilit dosyası açılamadı.\n");
        exit(1);
    }
    if (!flock($kilit, LOCK_EX | LOCK_NB)) {
        Gunluk::yaz('bilgi', 'Başka bir örnek çalışıyor, çıkıldı.', CRON_GUNLUK);
        exit(0);
    }

    $butce = Yapilandirma::al('cron.butce_sn', 240);
    $butce = is_numeric($butce) ? max(10, (int) $butce) : 240;
    $bitis = $basla + $butce;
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
        $satirlar[] = 'etkinlik: ' . NotEklentisi::gecenEtkinlikleriTamamla($simdi) . ' geçmiş etkinlik tamamlandı';
    } catch (Throwable $h) {
        $durum = 1;
        Gunluk::yaz('hata', 'Geçen etkinlikler tamamlanamadı: ' . $h->getMessage(), CRON_GUNLUK);
    }
    try {
        $c = AsistanBekleyen::vadesiGelenleriIsle($simdi);
        $satirlar[] = "periyodik soru: {$c['olusan']} bekleyen oluştu, {$c['kacirilan']} eskisi kaçırıldı, {$c['hata']} hata";
    } catch (Throwable $h) {
        $durum = 1;
        Gunluk::yaz('hata', 'Periyodik sorular işlenemedi: ' . $h->getMessage(), CRON_GUNLUK);
    }
    try {
        $d = Bildirim::temizle($simdi, $bitis);
        $satirlar[] = "temizlik: $d eski bildirim silindi";
    } catch (Throwable $h) {
        $durum = 1;
        Gunluk::yaz('hata', 'Bildirim temizliği başarısız: ' . $h->getMessage(), CRON_GUNLUK);
    }
    try {
        $y = YonetimKaydi::temizle($simdi, $bitis);
        $satirlar[] = "yönetim kaydı temizliği: $y eski kayıt silindi";
    } catch (Throwable $h) {
        $durum = 1;
        Gunluk::yaz('hata', 'Yönetim kaydı temizliği başarısız: ' . $h->getMessage(), CRON_GUNLUK);
    }
    try {
        // (e) eskiyen kayıt ve dosyalar; hatalı adım -1 verir (ayrıntı cron.log'da)
        $t = Temizlik::hepsi($simdi, $bitis);
        if (in_array(-1, $t, true)) {
            $durum = 1;
        }
        $satirlar[] = "eski kayıt temizliği: {$t['jeton']} jeton, {$t['deneme']} giriş denemesi, {$t['hiz']} hız kaydı, {$t['yukleme']} bağsız yükleme, {$t['bekleyen']} periyodik soru kaydı, {$t['oturum']} oturum dosyası, {$t['hesap']} doğrulanmamış hesap silindi";
    } catch (Throwable $h) {
        $durum = 1;
        Gunluk::yaz('hata', 'Eski kayıt temizliği başarısız: ' . $h->getMessage(), CRON_GUNLUK);
    }
    // (b) en son: bellek/zaman sorunu olsa bile öteki işler yapılmış olur
    try {
        $b = OzetEpostasi::hepsiniGonder($simdi, $bitis);
        $satirlar[] = "özet: {$b['gonderilen']} gönderildi, {$b['bos']} boş, {$b['atlanan']} atlandı, {$b['hata']} hata" . ($b['ertelenen'] ? ", {$b['ertelenen']} zaman bütçesi ya da bellek nedeniyle sonraya kaldı" : '');
    } catch (Throwable $h) {
        $durum = 1;
        Gunluk::yaz('hata', 'Özet e-postaları işlenemedi: ' . $h->getMessage(), CRON_GUNLUK);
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
