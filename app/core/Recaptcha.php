<?php
// Google reCAPTCHA v2 ("Ben robot değilim" kutusu): yalnızca kayıt ve şifremi unuttum formlarında.
// config → recaptcha.site_anahtari + recaptcha.gizli_anahtar; ikisinden biri boşsa özellik tamamen kapalıdır
// (betik yok, kutu yok, denetim yok, CSP değişmez).
// Doğrulama "kapalı kalır": ağ/JSON hatası ya da başarısız yanıt = doğrulama başarısız.

class Recaptcha
{
    public const MESAJ = 'Robot doğrulaması başarısız oldu, lütfen kutuyu işaretleyip tekrar deneyin.';
    private const ADRES = 'https://www.google.com/recaptcha/api/siteverify';
    private const ZAMAN_ASIMI = 5;

    /** Sınama için: fn(string $adres, array $alanlar): ?string (ham yanıt gövdesi). Null ise gerçek HTTP kullanılır. */
    public static $istemci = null;

    public static function acikMi(): bool
    {
        return self::siteAnahtari() !== '' && self::gizliAnahtar() !== '';
    }

    public static function siteAnahtari(): string
    {
        return trim((string) Yapilandirma::al('recaptcha.site_anahtari', ''));
    }

    private static function gizliAnahtar(): string
    {
        return trim((string) Yapilandirma::al('recaptcha.gizli_anahtar', ''));
    }

    /**
     * Bu sayfa için CSP'yi yalnızca reCAPTCHA'nın gerektirdiği kaynaklarla genişletir (öteki sayfalara dokunulmaz).
     * Mevcut başlığın sonuna yönerge eklenir; script-src/frame-src/connect-src/style-src bu sayfada default-src'ün yerine geçer, bu yüzden 'self' yinelenir.
     */
    public static function cspGenislet(): void
    {
        if (!self::acikMi()) {
            return;
        }
        $mevcut = null;
        foreach (headers_list() as $b) {
            if (stripos($b, 'Content-Security-Policy:') === 0) {
                $mevcut = trim(substr($b, strlen('Content-Security-Policy:')));
            }
        }
        if ($mevcut === null) {
            return;
        }
        header('Content-Security-Policy: ' . $mevcut
            . "; script-src 'self' https://www.google.com https://www.gstatic.com"
            . "; frame-src https://www.google.com https://recaptcha.google.com"
            . "; connect-src 'self' https://www.google.com"
            . "; style-src 'self' https://www.gstatic.com");
    }

    /** İstekteki g-recaptcha-response'u Google'a doğrulatır. Kapalıysa true (denetim yok). */
    public static function dogrula(): bool
    {
        if (!self::acikMi()) {
            return true;
        }
        $yanit = $_POST['g-recaptcha-response'] ?? '';
        if (!is_string($yanit) || $yanit === '' || strlen($yanit) > 4096) {
            return false;
        }
        $govde = self::gonder(self::ADRES, [
            'secret' => self::gizliAnahtar(), 'response' => $yanit, 'remoteip' => Istek::ip(),
        ]);
        $veri = $govde === null ? null : json_decode($govde, true);
        if (!is_array($veri)) {
            Gunluk::yaz('uyari', 'reCAPTCHA doğrulaması yapılamadı (ağ ya da yanıt hatası).');
            return false;
        }
        if (($veri['success'] ?? false) !== true) {
            $kodlar = $veri['error-codes'] ?? [];
            Gunluk::yaz('uyari', 'reCAPTCHA reddedildi: ' . (is_array($kodlar) ? implode(',', array_map('strval', $kodlar)) : '?'));
            return false;
        }
        // Belirteç başka bir sitede üretilmişse reddedilir (yerel adreste denetlenmez)
        $konak = strtolower((string) parse_url((string) Yapilandirma::al('uygulama.url', ''), PHP_URL_HOST));
        if ($konak !== '' && $konak !== 'localhost' && $konak !== '127.0.0.1') {
            if (strtolower((string) ($veri['hostname'] ?? '')) !== $konak) {
                Gunluk::yaz('uyari', 'reCAPTCHA konak adı uyuşmadı: ' . (string) ($veri['hostname'] ?? ''));
                return false;
            }
        }
        return true;
    }

    /** Form alanlarını POST eder; yanıt gövdesi ya da hata durumunda null. curl yoksa akış bağlamı (GitHub.php ile aynı yaklaşım). */
    private static function gonder(string $adres, array $alanlar): ?string
    {
        if (self::$istemci !== null) {
            return (self::$istemci)($adres, $alanlar);
        }
        $govde = http_build_query($alanlar);
        if (function_exists('curl_init')) {
            $c = curl_init($adres);
            curl_setopt_array($c, [
                CURLOPT_POST => true, CURLOPT_POSTFIELDS => $govde, CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => self::ZAMAN_ASIMI, CURLOPT_TIMEOUT => self::ZAMAN_ASIMI,
                CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_HTTPHEADER => ['User-Agent: Ajanda'],
            ]);
            $sonuc = curl_exec($c);
            $kod = (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE);
            curl_close($c);
            return $sonuc !== false && $kod === 200 ? (string) $sonuc : null;
        }
        $baglam = stream_context_create(['http' => [
            'method' => 'POST', 'header' => "Content-Type: application/x-www-form-urlencoded\r\nUser-Agent: Ajanda",
            'content' => $govde, 'timeout' => self::ZAMAN_ASIMI, 'ignore_errors' => true, 'follow_location' => 0,
        ]]);
        $sonuc = @file_get_contents($adres, false, $baglam);
        $durum = $http_response_header[0] ?? '';
        return $sonuc !== false && preg_match('#^HTTP/\S+ 200\b#', $durum) ? $sonuc : null;
    }
}
