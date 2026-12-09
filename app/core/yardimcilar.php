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

/** İstemci IP'si. Yalnızca REMOTE_ADDR (X-Forwarded-For sahte olabilir). */
function istemciIp(): string
{
    return substr((string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}
