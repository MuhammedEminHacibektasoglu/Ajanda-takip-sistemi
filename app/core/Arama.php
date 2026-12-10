<?php
// Arama metni normalleştirme (Türkçe katlama) ve eşleşen kısımları bulma.
//
// Karar: veritabanı harmanlaması utf8mb4_unicode_ci büyük/küçük harfi, İ/i'yi ve aksanlı harfleri (ş/s, ö/o, ü/u, ç/c, ğ/g)
// zaten eşler; YALNIZCA noktasız ı'yı i'den ayırır (ve "I" ile "ı" da eşleşmez). Bu yüzden SQL'de aranan sütun
// REPLACE(sütun, 'ı', 'i') ile, arama terimi de aşağıdaki katla() ile (ı/I/İ → i) normalleştirilir. Ek sütun, göç ya da
// yazma yolu kancası gerekmez. Eşleşen kısımların işaretlenmesi (<mark>) aynı katlama ile PHP'de yapılır;
// katla() karakter sayısını korur, böylece katlanmış metindeki konum özgün metne birebir karşılık gelir.

class Arama
{
    public const EN_AZ_KARAKTER = 2;
    public const EN_COK_KARAKTER = 100;
    public const EN_COK_TERIM = 6;

    private const HARITA = [
        'ı' => 'i', 'İ' => 'i', 'I' => 'i', 'î' => 'i', 'Î' => 'i',
        'ş' => 's', 'Ş' => 's', 'ğ' => 'g', 'Ğ' => 'g', 'ü' => 'u', 'Ü' => 'u', 'û' => 'u', 'Û' => 'u',
        'ö' => 'o', 'Ö' => 'o', 'ç' => 'c', 'Ç' => 'c', 'â' => 'a', 'Â' => 'a',
    ];

    /** Küçük harfe çevirir; ı/İ/I → i, ş→s, ğ→g, ü→u, ö→o, ç→c. Karakter sayısı değişmez. */
    public static function katla(string $metin): string
    {
        $cikti = '';
        foreach (mb_str_split($metin) as $c) {
            if (isset(self::HARITA[$c])) {
                $cikti .= self::HARITA[$c];
                continue;
            }
            $k = mb_strtolower($c);
            $cikti .= mb_strlen($k) === 1 ? $k : $c;
        }
        return $cikti;
    }

    /** Boşluklarla ayrılmış kelimeler (katlanmış, yinelenmeden, en çok EN_COK_TERIM). Hepsi aranır (AND). */
    public static function terimler(string $q): array
    {
        $kelimeler = preg_split('/\s+/u', trim($q), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $terimler = [];
        foreach ($kelimeler as $k) {
            $t = self::katla($k);
            if (!in_array($t, $terimler, true)) {
                $terimler[] = $t;
            }
        }
        return array_slice($terimler, 0, self::EN_COK_TERIM);
    }

    /** LIKE içinde %, _ ve kaçış karakterinin (!) kendisi etkisizleştirilir; sorguda ESCAPE '!' kullanılır. */
    public static function likeKacis(string $terim): string
    {
        return '%' . strtr($terim, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
    }

    /**
     * Metni eşleşen/eşleşmeyen parçalara böler: [{t: metin, e: eşleşti mi}]. Arayüz her parçayı textContent ile basar.
     * @param string[] $terimler katlanmış terimler
     */
    public static function parcala(string $metin, array $terimler): array
    {
        $uzunluk = mb_strlen($metin);
        if ($uzunluk === 0) {
            return [];
        }
        $katli = self::katla($metin);
        $isaret = array_fill(0, $uzunluk, false);
        foreach ($terimler as $t) {
            $tu = mb_strlen($t);
            for ($ara = 0; $tu > 0 && ($p = mb_strpos($katli, $t, $ara)) !== false; $ara = $p + 1) {
                for ($i = $p; $i < $p + $tu; $i++) {
                    $isaret[$i] = true;
                }
            }
        }
        $karakterler = mb_str_split($metin);
        $parcalar = [];
        foreach ($karakterler as $i => $c) {
            $son = count($parcalar) - 1;
            if ($son >= 0 && $parcalar[$son]['e'] === $isaret[$i]) {
                $parcalar[$son]['t'] .= $c;
            } else {
                $parcalar[] = ['t' => $c, 'e' => $isaret[$i]];
            }
        }
        return $parcalar;
    }

    /** Katlanmış metinde herhangi bir terimin ilk konumu (karakter); yoksa null. */
    public static function ilkKonum(string $metin, array $terimler): ?array
    {
        $katli = self::katla($metin);
        $en = null;
        foreach ($terimler as $t) {
            $p = mb_strpos($katli, $t);
            if ($p !== false && ($en === null || $p < $en[0])) {
                $en = [$p, mb_strlen($t)];
            }
        }
        return $en;
    }
}
