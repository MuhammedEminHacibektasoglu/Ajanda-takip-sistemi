<?php
// Temel girdi doğrulama. Kullanım:
//   $hatalar = Dogrula::kontrol($_POST, ['eposta' => 'zorunlu|eposta', 'sifre' => 'zorunlu|ham|en_az:8']);
// Dönen dizi alan => Türkçe mesaj; boşsa hata yok.
//
// Kurallar: zorunlu · eposta · en_az:N · en_cok:N (karakter) · en_cok_bayt:N · sifre_ayni:ALAN · kabul
// "ham": değer kırpılmaz (şifre alanları için; başındaki/sonundaki boşluk şifrenin parçasıdır).

class Dogrula
{
    public static function kontrol(array $veri, array $kurallar): array
    {
        $hatalar = [];
        foreach ($kurallar as $alan => $kuralMetni) {
            $ham = $veri[$alan] ?? '';
            // Dizi/nesne gibi skaler olmayan girdi (ör. sifre[]=x) geçersizdir
            if (!is_scalar($ham) && $ham !== null) {
                $hatalar[$alan] = 'Geçersiz değer.';
                continue;
            }
            $kuralListesi = explode('|', $kuralMetni);
            $deger = in_array('ham', $kuralListesi, true) ? (string) $ham : trim((string) $ham);
            foreach ($kuralListesi as $kural) {
                if ($kural === 'ham') {
                    continue;
                }
                [$ad, $arguman] = array_pad(explode(':', $kural, 2), 2, null);
                $mesaj = self::dene($ad, $deger, $arguman, $veri);
                if ($mesaj !== null) {
                    $hatalar[$alan] = $mesaj;
                    break; // alan başına tek mesaj
                }
            }
        }
        return $hatalar;
    }

    private static function dene(string $kural, string $deger, ?string $arguman, array $veri): ?string
    {
        // Boş ve zorunlu olmayan alanda diğer kurallara bakılmaz
        if ($kural !== 'zorunlu' && $kural !== 'kabul' && $deger === '') {
            return null;
        }
        switch ($kural) {
            case 'zorunlu':
                return $deger === '' ? 'Bu alan zorunludur.' : null;
            case 'eposta':
                return filter_var($deger, FILTER_VALIDATE_EMAIL) ? null : 'Geçerli bir e-posta adresi girin.';
            case 'en_az':
                return mb_strlen($deger) >= (int) $arguman ? null : "En az $arguman karakter olmalı.";
            case 'en_cok':
                return mb_strlen($deger) <= (int) $arguman ? null : "En çok $arguman karakter olabilir.";
            case 'en_cok_bayt':
                return strlen($deger) <= (int) $arguman ? null : "Çok uzun (en çok $arguman bayt; Türkçe harfler 2 bayt sayılır).";
            case 'sifre_ayni':
                $diger = $veri[$arguman] ?? '';
                return (is_string($diger) && hash_equals($diger, $deger)) ? null : 'Şifreler aynı değil.';
            case 'kabul':
                return in_array($deger, ['1', 'on', 'evet'], true) ? null : 'Devam etmek için bunu onaylamanız gerekir.';
        }
        throw new InvalidArgumentException("Bilinmeyen doğrulama kuralı: $kural");
    }
}
