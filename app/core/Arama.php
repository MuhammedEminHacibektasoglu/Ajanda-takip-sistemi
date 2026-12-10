<?php
// Arama metni normalleştirme (Türkçe katlama) ve eşleşen kısımları bulma.
//
// Karar: veritabanı harmanlaması utf8mb4_unicode_ci büyük/küçük harfi, İ/i'yi ve aksanlı harfleri (ş/s, ö/o, ü/u, ç/c, ğ/g)
// zaten eşler; YALNIZCA noktasız ı'yı i'den ayırır (ve "I" ile "ı" da eşleşmez). Bu yüzden SQL'de aranan sütun
// REPLACE(sütun, 'ı', 'i') ile, arama terimi de aşağıdaki katla() ile (ı/I/İ → i) normalleştirilir. Ek sütun, göç ya da
// yazma yolu kancası gerekmez. Eşleşen kısımların işaretlenmesi (<mark>) aynı katlama ile PHP'de yapılır;
// katla() karakter sayısını korur. İşaretleme için ayrıca yaygın Latin aksanları katlanır (é→e, ß→ss …; SQL harmanlaması
// bunların çoğunu zaten eşler); ß/æ/œ gibi uzunluk değiştirenlerde katlanmış→özgün konum haritası tutulur (katlaKonumlu).
// SQL terimi katla() ile kalır: LIKE'ta 'ß' harmanlamada 'ss' ile eşleşmez, terimi 'ss'ye çevirmek 'Straße' satırlarını kaçırırdı.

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

    /** Yalnızca işaretleme için: yaygın Latin aksanları (karakter sayısını korur). */
    private const AKSAN = [
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'ě' => 'e', 'ę' => 'e', 'É' => 'e', 'È' => 'e', 'Ê' => 'e', 'Ë' => 'e', 'Ě' => 'e', 'Ę' => 'e',
        'à' => 'a', 'á' => 'a', 'ä' => 'a', 'ã' => 'a', 'å' => 'a', 'ą' => 'a', 'À' => 'a', 'Á' => 'a', 'Ä' => 'a', 'Ã' => 'a', 'Å' => 'a', 'Ą' => 'a',
        'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'Í' => 'i', 'Ì' => 'i', 'Ï' => 'i',
        'ó' => 'o', 'ò' => 'o', 'õ' => 'o', 'ő' => 'o', 'Ó' => 'o', 'Ò' => 'o', 'Õ' => 'o', 'Ő' => 'o',
        'ú' => 'u', 'ù' => 'u', 'ű' => 'u', 'ů' => 'u', 'Ú' => 'u', 'Ù' => 'u', 'Ű' => 'u', 'Ů' => 'u',
        'ñ' => 'n', 'ń' => 'n', 'ň' => 'n', 'Ñ' => 'n', 'Ń' => 'n', 'Ň' => 'n',
        'ý' => 'y', 'ÿ' => 'y', 'Ý' => 'y', 'Ÿ' => 'y',
        'ć' => 'c', 'č' => 'c', 'Ć' => 'c', 'Č' => 'c', 'ś' => 's', 'Ś' => 's', 'ž' => 'z', 'ź' => 'z', 'ż' => 'z', 'Ž' => 'z', 'Ź' => 'z', 'Ż' => 'z',
        'ř' => 'r', 'Ř' => 'r', 'ď' => 'd', 'Ď' => 'd', 'ť' => 't', 'Ť' => 't',
    ];
    /** Uzunluk değiştirenler (işaretleme için). */
    private const GENISLEME = ['ß' => 'ss', 'ẞ' => 'ss', 'æ' => 'ae', 'Æ' => 'ae', 'œ' => 'oe', 'Œ' => 'oe'];

    /**
     * İşaretleme katlaması: katla() + yaygın Latin aksanları + ß→ss, æ→ae, œ→oe.
     * @return array{0:string, 1:int[]} [katlanmış metin, katlanmış karakter konumu → özgün karakter konumu]
     */
    public static function katlaKonumlu(string $metin): array
    {
        $cikti = '';
        $harita = [];
        foreach (mb_str_split($metin) as $i => $c) {
            $k = self::GENISLEME[$c] ?? self::AKSAN[$c] ?? self::katla($c);
            $cikti .= $k;
            for ($j = mb_strlen($k); $j > 0; $j--) {
                $harita[] = $i;
            }
        }
        return [$cikti, $harita];
    }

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
        [$katli, $harita] = self::katlaKonumlu($metin);
        $isaret = array_fill(0, $uzunluk, false);
        foreach ($terimler as $t) {
            $t = self::katlaKonumlu($t)[0];
            $tu = mb_strlen($t);
            for ($ara = 0; $tu > 0 && ($p = mb_strpos($katli, $t, $ara)) !== false; $ara = $p + 1) {
                for ($i = $harita[$p]; $i <= $harita[$p + $tu - 1]; $i++) {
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

    /** Herhangi bir terimin ilk konumu: [özgün metinde başlangıç, özgün metinde uzunluk] (karakter); yoksa null. */
    public static function ilkKonum(string $metin, array $terimler): ?array
    {
        [$katli, $harita] = self::katlaKonumlu($metin);
        $en = null;
        foreach ($terimler as $t) {
            $t = self::katlaKonumlu($t)[0];
            $tu = mb_strlen($t);
            $p = $tu > 0 ? mb_strpos($katli, $t) : false;
            if ($p !== false) {
                $bas = $harita[$p];
                if ($en === null || $bas < $en[0]) {
                    $en = [$bas, $harita[$p + $tu - 1] - $bas + 1];
                }
            }
        }
        return $en;
    }
}
