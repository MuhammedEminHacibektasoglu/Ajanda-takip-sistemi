<?php
// Her sayfanın en başta yüklediği ortak yardımcılar.
declare(strict_types=1);

date_default_timezone_set('Europe/Istanbul');

require_once __DIR__ . '/ikonlar.php';

const AYLAR = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran',
               'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
const GUNLER = [1 => 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi', 'Pazar'];
const GUNLER_KISA = ['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz'];

/** HTML'e basılan her metin bu fonksiyondan geçer (XSS koruması). */
function e(?string $metin): string
{
    return htmlspecialchars($metin ?? '', ENT_QUOTES, 'UTF-8');
}

/** "2026-11-30" → "30 Kasım Pazartesi" */
function tarihYaz(string $tarih): string
{
    $z = strtotime($tarih);
    return date('j', $z) . ' ' . AYLAR[(int) date('n', $z) - 1] . ' ' . GUNLER[(int) date('N', $z)];
}

/** Bugüne göre kısa tarih: "Bugün", "Yarın", "Dün" ya da "3 Aralık" */
function goreceliTarih(string $tarih): string
{
    if ($tarih === '') {
        return 'Zamansız';
    }
    $fark = (int) round((strtotime($tarih) - strtotime(date('Y-m-d'))) / 86400);
    return match ($fark) {
        0 => 'Bugün',
        1 => 'Yarın',
        -1 => 'Dün',
        default => date('j', strtotime($tarih)) . ' ' . AYLAR[(int) date('n', strtotime($tarih)) - 1],
    };
}

/** Bir nota bağlı özelliği küçük etiket (cip) olarak çizer. */
function ozellikCipi(array $ozellik): string
{
    return '<span class="cip" title="' . e($ozellik['ad'] . ': ' . $ozellik['deger']) . '">'
        . ikon($ozellik['tip'], 14)
        . '<span class="cip__ad">' . e($ozellik['ad']) . '</span>'
        . '<span class="cip__deger">' . e($ozellik['deger']) . '</span>'
        . '</span>';
}

/** PHP verisini JavaScript'e güvenli biçimde aktarır. */
function jsonVeri(string $id, mixed $veri): string
{
    $bayraklar = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
    return '<script type="application/json" id="' . e($id) . '">' . json_encode($veri, $bayraklar) . '</script>';
}

/** Kullanıcıdan gelen Y-m-d değerini doğrular; geçersizse yedeği döndürür. */
function gecerliTarih(?string $deger, string $yedek): string
{
    if ($deger === null || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $deger)) {
        return $yedek;
    }
    [$y, $a, $g] = array_map('intval', explode('-', $deger));
    return checkdate($a, $g, $y) ? $deger : $yedek;
}

/**
 * Notun zamanını kısa metne çevirir (liste satırında gösterilir). JS karşılığı: assets/js/dosya.js `zamanMetni`.
 * "Zamansız" · "Bugün" · "Bugün · 10:00" · "Bugün · 10:00–12:00" · "9 Aralık – 11 Aralık" (çok günlük)
 */
function notZamanMetni(array $not): string
{
    if ($not['tarih'] === '') {
        return 'Zamansız';
    }
    $bitisTarih = $not['bitis_tarih'];
    if ($bitisTarih !== '' && $bitisTarih !== $not['tarih']) {
        $bas = goreceliTarih($not['tarih']) . ($not['saat'] !== '' ? ' ' . $not['saat'] : '');
        $son = goreceliTarih($bitisTarih) . ($not['bitis_saat'] !== '' ? ' ' . $not['bitis_saat'] : '');
        return $bas . ' – ' . $son;
    }
    $metin = goreceliTarih($not['tarih']);
    if ($not['saat'] !== '') {
        $metin .= ' · ' . $not['saat'] . ($not['bitis_saat'] !== '' ? '–' . $not['bitis_saat'] : '');
    }
    return $metin;
}
