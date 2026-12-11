<?php
// Tanıtım sayfası için herkese açık GitHub deposu bilgisi (yalnızca yıldız sayısı).
// Sayı sunucuda GitHub REST API'den çekilir, depo/onbellek/github.json dosyasında 1 saat tutulur.
// Sayfa hiçbir koşulda beklemez ya da kırılmaz: ağ hatasında son başarılı değer, o da yoksa null döner.
// Yapılandırma: uygulama.github (depo adresi; boşsa özellik kapalı), uygulama.github_api (yalnızca sınama için taban adres).

class GitHub
{
    private const GECERLILIK = 3600;   // başarılı değer 1 saat taze sayılır
    private const YENIDEN_DENEME = 300; // hata sonrası 5 dk ağa gidilmez (her istek 3 sn beklemesin)
    private const ZAMAN_ASIMI = 3;     // sn

    /** Yapılandırmadaki depo: ['sahip', 'ad', 'adres'] ya da geçersiz/boşsa null. */
    public static function depo(): ?array
    {
        $adres = trim((string) Yapilandirma::al('uygulama.github', ''));
        if (!preg_match('#^https://github\.com/([A-Za-z0-9](?:[A-Za-z0-9-]{0,38}))/([A-Za-z0-9._-]{1,100}?)(?:\.git)?/?$#', $adres, $e)) {
            return null;
        }
        return ['sahip' => $e[1], 'ad' => $e[2], 'adres' => 'https://github.com/' . $e[1] . '/' . $e[2]];
    }

    /** Yıldız sayısı; bilinmiyorsa null (sayfada gizlenir). */
    public static function yildizSayisi(): ?int
    {
        $depo = self::depo();
        if ($depo === null) {
            return null;
        }
        $simdi = time();
        $kayit = self::oku($depo['adres']);
        $yildiz = $kayit['yildiz'] ?? null;
        if ($yildiz !== null && $simdi - (int) ($kayit['zaman'] ?? 0) < self::GECERLILIK) {
            return $yildiz;
        }
        if ($simdi - (int) ($kayit['deneme'] ?? 0) < self::YENIDEN_DENEME) {
            return $yildiz; // yakın zamanda denendi ve başarısız oldu: eski değer (varsa)
        }
        $yeni = self::cek($depo);
        if ($yeni !== null) {
            self::yaz(['depo' => $depo['adres'], 'yildiz' => $yeni, 'zaman' => $simdi, 'deneme' => $simdi]);
            return $yeni;
        }
        // Başarısız: son başarılı değeri koru, yalnızca deneme zamanını işle
        $kayit['depo'] = $depo['adres'];
        $kayit['deneme'] = $simdi;
        self::yaz($kayit);
        return $yildiz;
    }

    /** 1234 -> "1,2 B", 1500000 -> "1,5 Mn"; 1000'in altı olduğu gibi. Küçük yana yuvarlanır (şişirmez). */
    public static function kisalt(int $sayi): string
    {
        if ($sayi < 1000) {
            return (string) $sayi;
        }
        [$bolen, $ek] = $sayi >= 1000000 ? [1000000, 'Mn'] : [1000, 'B'];
        $onda = intdiv($sayi * 10, $bolen); // bir ondalık basamak, aşağı yuvarlanmış
        $metin = intdiv($onda, 10) . ($onda % 10 !== 0 ? ',' . ($onda % 10) : '');
        return $metin . ' ' . $ek;
    }

    private static function cek(array $depo): ?int
    {
        $taban = rtrim((string) Yapilandirma::al('uygulama.github_api', 'https://api.github.com'), '/');
        $adres = $taban . '/repos/' . rawurlencode($depo['sahip']) . '/' . rawurlencode($depo['ad']);
        $ust = ['Accept: application/vnd.github+json', 'User-Agent: Ajanda'];
        $govde = false;

        if (function_exists('curl_init')) {
            $c = curl_init($adres);
            curl_setopt_array($c, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CONNECTTIMEOUT => self::ZAMAN_ASIMI,
                CURLOPT_TIMEOUT        => self::ZAMAN_ASIMI,
                CURLOPT_HTTPHEADER     => $ust,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            ]);
            $govde = curl_exec($c);
            $kod = (int) curl_getinfo($c, CURLINFO_RESPONSE_CODE);
            curl_close($c);
            if ($govde === false || $kod !== 200) {
                return null;
            }
        } else {
            $baglam = stream_context_create(['http' => [
                'method' => 'GET', 'header' => implode("\r\n", $ust), 'timeout' => self::ZAMAN_ASIMI,
                'ignore_errors' => true, 'follow_location' => 0,
            ]]);
            $govde = @file_get_contents($adres, false, $baglam);
            $durum = $http_response_header[0] ?? '';
            if ($govde === false || !preg_match('#^HTTP/\S+ 200\b#', $durum)) {
                return null;
            }
        }

        $veri = json_decode((string) $govde, true);
        $yildiz = is_array($veri) ? ($veri['stargazers_count'] ?? null) : null;
        return is_int($yildiz) && $yildiz >= 0 ? $yildiz : null;
    }

    private static function dosya(): string
    {
        return Yapilandirma::depo('onbellek') . '/github.json';
    }

    /** Önbellek kaydı; başka depoya ait, bozuk ya da yoksa boş dizi. */
    private static function oku(string $depoAdresi): array
    {
        $metin = @file_get_contents(self::dosya());
        $veri = $metin === false ? null : json_decode($metin, true);
        if (!is_array($veri) || ($veri['depo'] ?? null) !== $depoAdresi) {
            return [];
        }
        return [
            'yildiz' => isset($veri['yildiz']) && is_int($veri['yildiz']) ? $veri['yildiz'] : null,
            'zaman'  => (int) ($veri['zaman'] ?? 0),
            'deneme' => (int) ($veri['deneme'] ?? 0),
        ];
    }

    /** Yazma hatası sayfayı bozmaz; geçici dosya + rename ile yarım okuma olmaz. */
    private static function yaz(array $kayit): void
    {
        $dosya = self::dosya();
        $dizin = dirname($dosya);
        if (!is_dir($dizin) && !@mkdir($dizin, 0700, true)) {
            return;
        }
        $gecici = $dosya . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($gecici, json_encode($kayit)) === false || !@rename($gecici, $dosya)) {
            @unlink($gecici);
        }
    }
}
