<?php
// E-posta gönderimi. Sürücü config'ten seçilir:
//   'smtp'   → PHPMailer ile SMTP (lib/PHPMailer); varsayılan
//   'gunluk' → yalnızca geliştirme: gerçek gönderim yok; depo/gunluk/eposta.log'a konu, alıcı ve gövde yazılır.
//              Üretim ortamında REDDEDİLİR (e-postalar doğrulama/sıfırlama jetonu içerir; düz metin günlüğe yazılmamalı).
// Gönderim hatası uygulamayı çökertmez: günlüğe yazılır, false döner.

use PHPMailer\PHPMailer\PHPMailer;

class Posta
{
    public static function gonder(string $alici, string $konu, string $metin, string $html): bool
    {
        $surucu = Yapilandirma::al('posta.surucu', 'smtp');
        $hak = null;
        try {
            // Site geneli günlük sınır (UTC günü): doğrulama, sıfırlama, özet, her şey bu tek yoldan geçer
            $hak = self::gunlukHakAyir();
            if ($hak === false) {
                self::sinirUyarisi();
                return false;
            }
            $gitti = false;
            if ($surucu === 'smtp') {
                $gitti = self::smtpIleGonder($alici, $konu, $metin, $html);
            } elseif ($surucu === 'gunluk' && !Yapilandirma::uretimMi()) {
                $gitti = self::gunluguYaz($alici, $konu, $metin);
            } else {
                Gunluk::yaz('hata', 'E-posta gönderilmedi: üretim ortamında "gunluk" sürücüsü kullanılamaz (posta.surucu = smtp olmalı).');
            }
        } catch (Throwable $hata) {
            Gunluk::yaz('hata', 'E-posta gönderilemedi (' . $alici . '): ' . $hata->getMessage());
            $gitti = false;
        }
        if (!$gitti && is_int($hak) && $hak > 0) {
            self::gunlukHakiBirak($hak); // gitmeyen e-posta günlük hakkı yemesin
        }
        return $gitti;
    }

    /** Ayrılan hakkın satır id'si; sınırsızsa 0; sınır doluysa false. Sayaç hatası e-postayı engellemez (günlüğe yazılır, 0 döner). */
    private static function gunlukHakAyir()
    {
        try {
            return SiteSiniri::postaAyir();
        } catch (Throwable $hata) {
            Gunluk::yaz('hata', 'E-posta sayacı çalışmadı: ' . $hata->getMessage());
            return 0;
        }
    }

    private static function gunlukHakiBirak(int $id): void
    {
        try {
            SiteSiniri::kayitBirak($id);
        } catch (Throwable) {
        }
    }

    /** Günlük sınır dolduğunda UTC günü başına en çok bir satır yazar (alıcı adresi yazılmaz). */
    private static function sinirUyarisi(): void
    {
        $isaret = Yapilandirma::depo('onbellek') . '/posta-sinir-' . gmdate('Ymd');
        if (is_file($isaret)) {
            return;
        }
        @touch($isaret);
        Gunluk::yaz('hata', 'E-postalar gönderilmiyor: günlük site sınırına (posta.gunluk_sinir) ulaşıldı; yarın (UTC) sürer.');
    }

    /**
     * Üretimde 'gunluk' sürücüsü seçiliyse günlüğe uyarı yazar; uygulama açılışında çağrılır.
     * İstek başına yazmaması için en çok günde bir kez (depo/onbellek/posta-uyari işaret dosyası).
     */
    public static function yapilandirmaUyarisi(): void
    {
        if (!Yapilandirma::uretimMi() || Yapilandirma::al('posta.surucu', 'smtp') === 'smtp') {
            return;
        }
        $isaret = Yapilandirma::depo('onbellek') . '/posta-uyari';
        if (is_file($isaret) && time() - (int) @filemtime($isaret) < 86400) {
            return;
        }
        @touch($isaret);
        Gunluk::yaz('uyari', 'Üretim ortamında posta.surucu "smtp" değil; e-postalar GÖNDERİLMEZ (kayıt/şifre sıfırlama çalışmaz). config.php\'yi düzeltin.');
    }

    /** Konuya göre e-postayı şablondan çizip gönderir. */
    public static function sablonlaGonder(string $alici, string $konu, string $sablon, array $veri): bool
    {
        [$metin, $html] = Gorunum::eposta($sablon, $veri);
        return self::gonder($alici, $konu, $metin, $html);
    }

    private static function gunluguYaz(string $alici, string $konu, string $metin): bool
    {
        $kayit = "==== " . gmdate('Y-m-d H:i:s') . " UTC ====\n"
            . "Alıcı: $alici\nKonu: $konu\n\n" . rtrim($metin) . "\n\n";
        $yol = Yapilandirma::depo('gunluk') . '/eposta.log';
        return @file_put_contents($yol, $kayit, FILE_APPEND | LOCK_EX) !== false;
    }

    private static function smtpIleGonder(string $alici, string $konu, string $metin, string $html): bool
    {
        $c = Yapilandirma::al('posta', []);
        $posta = new PHPMailer(true);
        $posta->CharSet = 'UTF-8';
        $posta->isSMTP();
        $posta->Host = (string) ($c['smtp_sunucu'] ?? '');
        $posta->Port = (int) ($c['smtp_port'] ?? 587);
        $posta->Timeout = 15;
        $kullanici = (string) ($c['smtp_kullanici'] ?? '');
        if ($kullanici !== '') {
            $posta->SMTPAuth = true;
            $posta->Username = $kullanici;
            $posta->Password = (string) ($c['smtp_sifre'] ?? '');
        }
        // 465 kapı numarası örtük TLS (SMTPS), diğerleri STARTTLS; 'smtp_guvenlik' => 'ssl'|'tls'|'' ile ezilebilir
        $guvenlik = $c['smtp_guvenlik'] ?? ($posta->Port === 465 ? 'ssl' : 'tls');
        if ($guvenlik === 'ssl') {
            $posta->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        } elseif ($guvenlik === 'tls') {
            $posta->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } else {
            $posta->SMTPSecure = '';
            $posta->SMTPAutoTLS = false;
        }
        $posta->setFrom((string) ($c['gonderen_eposta'] ?? ''), (string) ($c['gonderen_ad'] ?? ''));
        $posta->addAddress($alici);
        $posta->Subject = $konu;
        $posta->isHTML(true);
        $posta->Body = $html;
        $posta->AltBody = $metin;
        return $posta->send();
    }
}
