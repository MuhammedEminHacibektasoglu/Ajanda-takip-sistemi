<?php
// Temel girdi doğrulama. Kullanım:
//   $hatalar = Dogrula::kontrol($_POST, ['eposta' => 'zorunlu|eposta', 'sifre' => 'zorunlu|en_az:8']);
// Dönen dizi alan => Türkçe mesaj; boşsa hata yok.

class Dogrula
{
    public static function kontrol(array $veri, array $kurallar): array
    {
        $hatalar = [];
        foreach ($kurallar as $alan => $kuralMetni) {
            $deger = trim((string) ($veri[$alan] ?? ''));
            foreach (explode('|', $kuralMetni) as $kural) {
                [$ad, $arguman] = array_pad(explode(':', $kural, 2), 2, null);
                $mesaj = self::dene($ad, $deger, $arguman);
                if ($mesaj !== null) {
                    $hatalar[$alan] = $mesaj;
                    break; // alan başına tek mesaj
                }
            }
        }
        return $hatalar;
    }

    private static function dene(string $kural, string $deger, ?string $arguman): ?string
    {
        // Boş ve zorunlu olmayan alanda diğer kurallara bakılmaz
        if ($kural !== 'zorunlu' && $deger === '') {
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
        }
        throw new InvalidArgumentException("Bilinmeyen doğrulama kuralı: $kural");
    }
}
