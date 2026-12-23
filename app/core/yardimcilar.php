<?php
// Küresel yardımcılar: her sayfada kullanılır, bu yüzden sınıf dışındadır.

/** HTML'e basılan her metin buradan geçer (XSS koruması). */
function e($deger): string
{
    return htmlspecialchars((string) $deger, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** POST alanını metin olarak okur; dizi gibi beklenmedik türler boş metin sayılır. */
function postMetni(string $ad): string
{
    $deger = $_POST[$ad] ?? '';
    return is_string($deger) ? $deger : '';
}

/** E-posta karşılaştırması için kırpılır ve küçük harfe çevrilir. */
function epostaNormallestir(string $eposta): string
{
    return mb_strtolower(trim($eposta));
}

/** <script type="application/json"> içine güvenle gömülecek JSON (etiket/tırnak kaçışlı; CSP satır içi script'i yasaklar, bu yalnızca veridir). */
function jsonGom($veri): string
{
    return json_encode($veri, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}

/** Statik dosya adresi, değişiklik zamanıyla (?v=…): dosya değişince tarayıcı eski önbelleği kullanmaz. Dosya bulunamazsa sürümsüz. */
function varlik(string $yol): string
{
    $zaman = @filemtime($_SERVER['DOCUMENT_ROOT'] . $yol);
    return e($zaman === false ? $yol : $yol . '?v=' . $zaman);
}
