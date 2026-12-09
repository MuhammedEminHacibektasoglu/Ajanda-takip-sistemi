<?php
// E-posta gönderimi. Sürücü config'ten seçilir:
//   'gunluk' → yerelde gerçek gönderim yok; depo/gunluk/eposta.log'a konu, alıcı ve gövde yazılır
//   'smtp'   → PHPMailer ile SMTP (lib/PHPMailer)
// Gönderim hatası uygulamayı çökertmez: günlüğe yazılır, false döner.

use PHPMailer\PHPMailer\PHPMailer;

class Posta
{
    public static function gonder(string $alici, string $konu, string $metin, string $html): bool
    {
        $surucu = Yapilandirma::al('posta.surucu', 'gunluk');
        try {
            if ($surucu === 'smtp') {
                return self::smtpIleGonder($alici, $konu, $metin, $html);
            }
            return self::gunluguYaz($alici, $konu, $metin);
        } catch (Throwable $hata) {
            Gunluk::yaz('hata', 'E-posta gönderilemedi (' . $alici . '): ' . $hata->getMessage());
            return false;
        }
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
        $yol = __DIR__ . '/../../depo/gunluk/eposta.log';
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
