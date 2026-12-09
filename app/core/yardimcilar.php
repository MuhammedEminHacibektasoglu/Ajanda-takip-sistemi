<?php
// Küresel yardımcılar: her sayfada kullanılır, bu yüzden sınıf dışındadır.

/** HTML'e basılan her metin buradan geçer (XSS koruması). */
function e($deger): string
{
    return htmlspecialchars((string) $deger, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
