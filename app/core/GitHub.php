<?php
// Tanıtım sayfasındaki GitHub bağlantısı. Yapılandırma: uygulama.github (herkese açık depo adresi; boşsa bağlantı çıkmaz).

class GitHub
{
    /** Yapılandırmadaki depo: ['sahip', 'ad', 'adres'] ya da geçersiz/boşsa null. */
    public static function depo(): ?array
    {
        $adres = trim((string) Yapilandirma::al('uygulama.github', ''));
        if (!preg_match('#^https://github\.com/([A-Za-z0-9](?:[A-Za-z0-9-]{0,38}))/([A-Za-z0-9._-]{1,100}?)(?:\.git)?/?$#', $adres, $e)) {
            return null;
        }
        return ['sahip' => $e[1], 'ad' => $e[2], 'adres' => 'https://github.com/' . $e[1] . '/' . $e[2]];
    }
}
