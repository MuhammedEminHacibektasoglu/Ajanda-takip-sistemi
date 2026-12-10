<?php
// İstek bilgisi: istemci IP'si. IP kullanan her yer (hız sınırı, giriş denemeleri) yalnızca Istek::ip() çağırır.
//
// Varsayılan olarak yalnızca REMOTE_ADDR kullanılır: X-Forwarded-For istemci tarafından yazılabilir, körü körüne güvenilmez.
// Site bir ters vekilin (yük dengeleyici, CDN) arkasındaysa config → 'guvenilir_vekiller' içine vekilin adresi (ya da CIDR, ör. '10.0.0.0/8') yazılır.
// REMOTE_ADDR bu listedeyse X-Forwarded-For sağdan sola taranır; güvenilir vekil olmayan ilk adres istemcidir
// (soldaki girdileri istemci uydurabilir, bu yüzden en soldakine değil, en sağdaki güvenilmeyene bakılır).

class Istek
{
    public static function ip(): string
    {
        $uzak = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        if (filter_var($uzak, FILTER_VALIDATE_IP) === false) {
            return '0.0.0.0';
        }
        $vekiller = Yapilandirma::al('guvenilir_vekiller', []);
        $baslik = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '';
        if (!is_array($vekiller) || !$vekiller || !is_string($baslik) || $baslik === '' || !self::guvenilirMi($uzak, $vekiller)) {
            return $uzak;
        }
        $adresler = array_map('trim', explode(',', $baslik));
        for ($i = count($adresler) - 1; $i >= 0; $i--) {
            $adres = $adresler[$i];
            if (filter_var($adres, FILTER_VALIDATE_IP) === false) {
                return $uzak; // bozuk girdi: başlığa güvenilmez
            }
            if (!self::guvenilirMi($adres, $vekiller) || $i === 0) {
                return $adres;
            }
        }
        return $uzak;
    }

    /** Bağlantıyı kuran adres (REMOTE_ADDR) config → 'guvenilir_vekiller' listesinde mi? Vekil başlıklarına (X-Forwarded-*) yalnızca o zaman güvenilir. */
    public static function guvenilirVekilMi(): bool
    {
        $uzak = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $vekiller = Yapilandirma::al('guvenilir_vekiller', []);
        return is_array($vekiller) && $vekiller && filter_var($uzak, FILTER_VALIDATE_IP) !== false && self::guvenilirMi($uzak, $vekiller);
    }

    /** Adres listedeki bir adrese ya da CIDR bloğuna uyuyor mu? */
    private static function guvenilirMi(string $adres, array $vekiller): bool
    {
        foreach ($vekiller as $vekil) {
            if (!is_string($vekil) || $vekil === '') {
                continue;
            }
            if (!str_contains($vekil, '/')) {
                if (inet_pton($vekil) !== false && inet_pton($vekil) === inet_pton($adres)) {
                    return true;
                }
                continue;
            }
            [$ag, $uzunluk] = explode('/', $vekil, 2);
            $a = inet_pton($adres);
            $b = inet_pton($ag);
            if ($a === false || $b === false || strlen($a) !== strlen($b) || !ctype_digit($uzunluk) || (int) $uzunluk > strlen($a) * 8) {
                continue;
            }
            $bit = (int) $uzunluk;
            $tam = intdiv($bit, 8);
            if (substr($a, 0, $tam) !== substr($b, 0, $tam)) {
                continue;
            }
            $kalan = $bit % 8;
            if ($kalan === 0) {
                return true;
            }
            $maske = (0xFF << (8 - $kalan)) & 0xFF;
            if ((ord($a[$tam]) & $maske) === (ord($b[$tam]) & $maske)) {
                return true;
            }
        }
        return false;
    }
}
