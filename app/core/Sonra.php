<?php
// Yanıt istemciye gittikten SONRA çalışacak işler (e-posta gönderimi).
//
// Neden: SMTP yavaştır. E-posta gönderilirse istek uzar, gönderilmezse (hesap yok) kısa sürer; "şifremi unuttum"
// yanıt süresi hesabın var olup olmadığını sezdirir. Yanıt önce gider, iş sonra çalışır: her iki durumda kullanıcı aynı süreyi görür.
//   * PHP-FPM: fastcgi_finish_request() bağlantıyı kapatır.
//   * Diğerleri (Apache mod_php, php -S): yanıt tamponlanır, Content-Length + Connection: close ile gönderilip flush edilir.
// İşler oturumu kullanmamalıdır (oturum kilidi yanıttan önce bırakılır).
// Kullanım: Sonra::ekle(fn() => Posta::gonder(...)); sonra normal yanıt (Yanit::yonlendir exit çağırır, iş yine çalışır).

class Sonra
{
    private static array $isler = [];
    private static bool $kayitli = false;
    private static int $seviye = 0;

    public static function ekle(callable $is): void
    {
        self::$isler[] = $is;
        if (self::$kayitli) {
            return;
        }
        self::$kayitli = true;
        self::$seviye = ob_get_level();
        if (!function_exists('fastcgi_finish_request')) {
            ob_start(); // yanıt, uzunluğu bilinerek tek seferde gönderilsin
        }
        register_shutdown_function([self::class, 'calistir']);
    }

    /** Kapanışta çağrılır: önce yanıtı bitirir, sonra işleri yürütür. */
    public static function calistir(): void
    {
        ignore_user_abort(true);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close(); // oturum kilidi uzun işte tutulmasın (aynı kullanıcının sonraki istekleri beklemesin)
        }
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        } else {
            while (ob_get_level() > self::$seviye + 1) {
                ob_end_flush();
            }
            $icerik = ob_get_level() > self::$seviye ? (string) ob_get_clean() : '';
            if (!headers_sent() && !ini_get('zlib.output_compression')) {
                header('Content-Length: ' . strlen($icerik));
                header('Connection: close');
            }
            echo $icerik;
            flush();
        }
        @set_time_limit(60);
        $isler = self::$isler;
        self::$isler = [];
        foreach ($isler as $is) {
            try {
                $is();
            } catch (Throwable $hata) {
                Gunluk::yaz('hata', 'Yanıt sonrası iş başarısız: ' . $hata->getMessage());
            }
        }
    }
}
