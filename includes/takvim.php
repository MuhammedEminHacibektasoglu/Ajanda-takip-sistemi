<?php
// Takvim yardımcıları: görünüm seçimi, referans gün, gezinme ve saat satırlarına dağıtım.
// Takvim sayfası (public/takvim.php) ve includes/bilesenler/takvim-*.php dosyaları kullanır.
declare(strict_types=1);

const TAKVIM_GORUNUMLERI = ['gun' => 'Gün', 'hafta' => 'Hafta', 'ay' => 'Ay', 'yil' => 'Yıl'];

/** Gezinme düğmelerinin erişilebilir adları için birim: "Önceki gün", "Sonraki hafta"… */
const TAKVIM_BIRIMLERI = ['gun' => 'gün', 'hafta' => 'hafta', 'ay' => 'ay', 'yil' => 'yıl'];

/** Geçersiz ya da eksik görünüm "ay"a düşer (eski davranış). */
function takvimGorunumu(mixed $deger): string
{
    return is_string($deger) && isset(TAKVIM_GORUNUMLERI[$deger]) ? $deger : 'ay';
}

/**
 * Referans gün: ?tarih=Y-m-d. Eski ?ay=Y-m de çalışır (o ay bugünü içeriyorsa bugün, değilse ayın 1'i).
 * Hiçbiri yoksa ya da geçersizse bugün.
 */
function takvimReferans(array $sorgu, string $bugun): string
{
    if (isset($sorgu['tarih'])) {
        return is_string($sorgu['tarih']) ? gecerliTarih($sorgu['tarih'], $bugun) : $bugun;
    }
    $ay = $sorgu['ay'] ?? null;
    if (is_string($ay) && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $ay)) {
        return str_starts_with($bugun, $ay) ? $bugun : "$ay-01";
    }
    return $bugun;
}

/**
 * Referans günü görünümün birimiyle kaydırır: gün ±1, hafta ±7 gün, ay ±1 ay, yıl ±1 yıl.
 * Ay ve yıl kaydırmada gün, hedef ayın son gününe sıkıştırılır (31 Mart → 30 Nisan, 29 Şubat → 28 Şubat).
 */
function takvimKaydir(string $tarih, string $gorunum, int $yon): string
{
    $d = new DateTimeImmutable($tarih);
    if ($gorunum === 'gun' || $gorunum === 'hafta') {
        $gun = ($gorunum === 'hafta' ? 7 : 1) * $yon;
        return $d->modify(($gun > 0 ? '+' : '') . $gun . ' day')->format('Y-m-d');
    }
    $kayma = ($gorunum === 'yil' ? 12 : 1) * $yon;
    $toplam = (int) $d->format('Y') * 12 + ((int) $d->format('n') - 1) + $kayma;
    $yil = intdiv($toplam, 12);
    $ay = $toplam % 12 + 1;
    $sonGun = (int) (new DateTimeImmutable(sprintf('%04d-%02d-01', $yil, $ay)))->format('t');
    return sprintf('%04d-%02d-%02d', $yil, $ay, min((int) $d->format('j'), $sonGun));
}

/** Takvim bağlantısı: görünümü ve (verilirse) referans günü taşır. */
function takvimUrl(string $gorunum, ?string $tarih = null): string
{
    return '/takvim.php?gorunum=' . $gorunum . ($tarih !== null ? '&tarih=' . $tarih : '');
}

/** Haftanın pazartesisi (hafta pazartesi başlar). */
function takvimHaftaBasi(string $tarih): string
{
    return (new DateTimeImmutable($tarih))->modify('monday this week')->format('Y-m-d');
}

/** "2 Aralık 2026" (yıl istenmezse "2 Aralık"). */
function takvimTarih(string $tarih, bool $yilla = true): string
{
    $z = strtotime($tarih);
    return date('j', $z) . ' ' . AYLAR[(int) date('n', $z) - 1] . ($yilla ? ' ' . date('Y', $z) : '');
}

/** Görünümün başlığı: gün "Çarşamba, 2 Aralık 2026"; hafta "30 Kasım – 6 Aralık 2026"; ay "Aralık 2026"; yıl "2026". */
function takvimBasligi(string $tarih, string $gorunum): string
{
    $z = strtotime($tarih);
    switch ($gorunum) {
        case 'gun':
            return GUNLER[(int) date('N', $z)] . ', ' . takvimTarih($tarih);
        case 'hafta':
            $bas = takvimHaftaBasi($tarih);
            $son = date('Y-m-d', strtotime('+6 day', strtotime($bas)));
            if (substr($bas, 0, 4) !== substr($son, 0, 4)) {
                return takvimTarih($bas) . ' – ' . takvimTarih($son);
            }
            if (substr($bas, 0, 7) === substr($son, 0, 7)) {
                return date('j', strtotime($bas)) . ' – ' . takvimTarih($son);
            }
            return takvimTarih($bas, false) . ' – ' . takvimTarih($son);
        case 'yil':
            return date('Y', $z);
        default:
            return AYLAR[(int) date('n', $z) - 1] . ' ' . date('Y', $z);
    }
}

/** Bir not takvimde en çok bu kadar güne yayılır (uç değerlerde sayfa şişmesin). */
const TAKVIM_EN_UZUN_NOT = 366;

/**
 * Silinmemiş ve zamanlı (tarihi olan) notları güne göre gruplar. Bitişi olan çok günlük notlar her güne yayılır:
 * her gün için ayrı bir "gün öğesi" üretilir ve şu alanlar eklenir:
 *   gun_no / gun_toplam : kaçıncı gün / toplam gün
 *   ilk / son           : bu gün notun ilk / son günü mü
 *   zaman_etiketi       : o günün saat metni ("10:00", "10:00–12:00", "→ 12:00"); boşsa "gün boyu"
 *   saat_satiri         : saatli tabloda yerleşeceği "HH:MM" (yalnızca ilk günde ve saat varsa), yoksa ''
 *   gun_etiketi         : çok günlükte "2/3. gün", aralik: "9 Aralık – 11 Aralık"
 *   dosya_ad, dosya_renk, etiket_ayrinti [{ad, renk}] : panel ve çubuklar için hazır
 * Dönen dizi gün (Y-m-d) anahtarlıdır; gün içinde "gün boyu" olanlar önce, sonra saate göre sıralıdır.
 */
function takvimGunlukNotlar(array $notlar, array $dosyaHaritasi, array $etiketHaritasi): array
{
    $gunler = [];
    foreach ($notlar as $not) {
        if ($not['silindi'] || $not['tarih'] === '') {
            continue;   // silinenler ve zamansız notlar takvimde görünmez
        }
        $bas = new DateTimeImmutable($not['tarih']);
        $bitis = $not['bitis_tarih'] !== '' && $not['bitis_tarih'] > $not['tarih'] ? new DateTimeImmutable($not['bitis_tarih']) : $bas;
        $toplam = min((int) $bas->diff($bitis)->days + 1, TAKVIM_EN_UZUN_NOT);
        $gecerliSaat = fn(string $saat): bool => (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $saat);

        $dosya = $dosyaHaritasi[$not['dosya']] ?? null;
        $etiketler = [];
        foreach ($not['etiketler'] as $etiketId) {
            if (isset($etiketHaritasi[$etiketId])) {
                $etiketler[] = ['ad' => $etiketHaritasi[$etiketId]['ad'], 'renk' => $etiketHaritasi[$etiketId]['renk']];
            }
        }

        for ($i = 0; $i < $toplam; $i++) {
            $ilk = $i === 0;
            $son = $i === $toplam - 1;
            if ($toplam === 1) {
                $zaman = $not['saat'] !== '' ? $not['saat'] . ($not['bitis_saat'] !== '' ? '–' . $not['bitis_saat'] : '') : '';
            } elseif ($ilk) {
                $zaman = $not['saat'];
            } elseif ($son) {
                $zaman = $not['bitis_saat'] !== '' ? '→ ' . $not['bitis_saat'] : '';
            } else {
                $zaman = '';
            }
            $gun = $bas->modify("+$i day")->format('Y-m-d');
            $gunler[$gun][] = $not + [
                'gun_no' => $i + 1, 'gun_toplam' => $toplam, 'ilk' => $ilk, 'son' => $son,
                'zaman_etiketi' => $zaman,
                'saat_satiri' => $ilk && $gecerliSaat($not['saat']) ? $not['saat'] : '',
                'gun_etiketi' => $toplam > 1 ? ($i + 1) . '/' . $toplam . '. gün' : '',
                'aralik' => $toplam > 1 ? takvimTarih($not['tarih'], false) . ' – ' . takvimTarih($bitis->format('Y-m-d'), false) : '',
                'dosya_ad' => $dosya['ad'] ?? '', 'dosya_renk' => $dosya['renk'] ?? 'kraft',
                'etiket_ayrinti' => $etiketler,
            ];
        }
    }
    foreach ($gunler as &$liste) {
        usort($liste, fn($a, $b) => strcmp($a['saat_satiri'], $b['saat_satiri']));   // gün boyu olanlar ('') önce
    }
    unset($liste);
    return $gunler;
}

/**
 * Bir günün öğelerini (takvimGunlukNotlar çıktısı) saat satırlarına dağıtır.
 * Dönen dizi: 'saatsiz' => gün boyu olanlar (saati olmayan, ya da çok günlük notun devam eden günleri),
 * 0..23 => o saat satırındaki notlar (16:30 → 16, 23:59 → 23).
 */
function takvimSaatlereDagit(array $oGun): array
{
    $dagilim = ['saatsiz' => []];
    for ($h = 0; $h < 24; $h++) {
        $dagilim[$h] = [];
    }
    foreach ($oGun as $not) {
        if ($not['saat_satiri'] === '') {
            $dagilim['saatsiz'][] = $not;
            continue;
        }
        $dagilim[(int) substr($not['saat_satiri'], 0, 2)][] = $not;
    }
    return $dagilim;
}

/**
 * Saatli tablodaki bir not öğesi. $ayrintili: etiketleri ve özellikleri de göster (gün görünümü).
 * Dar hafta sütununda başlık tek satıra kısaltılır; tam metin title'dadır.
 */
function takvimNotOgesi(array $not, bool $ayrintili): string
{
    $bitti = $not['tamamlandi'];
    $html = '<li class="saatli-not' . ($bitti ? ' saatli-not--bitti' : '') . '" title="' . e($not['baslik']) . '">';
    $html .= '<span class="saatli-not__ust">';
    if ($not['zaman_etiketi'] !== '') {
        $html .= '<span class="saatli-not__saat">' . e($not['zaman_etiketi']) . '</span>';
    }
    if ($not['gun_etiketi'] !== '') {
        $html .= '<span class="saatli-not__gun">' . e($not['gun_etiketi']) . '</span>';
    }
    if ($not['hatirlatici'] !== '') {
        $html .= '<span class="saatli-not__zil">' . ikon('zil', 12)
            . '<span class="gorsel-gizli">Hatırlatıcı: ' . e($not['hatirlatici']) . '</span></span>';
    }
    $html .= '</span>';
    $html .= '<span class="saatli-not__baslik">' . e($not['baslik'])
        . ($bitti ? '<span class="gorsel-gizli"> (bitti)</span>' : '') . '</span>';
    if ($ayrintili && ($not['etiket_ayrinti'] || $not['ozellikler'])) {
        $html .= '<span class="saatli-not__ozellikler">';
        foreach ($not['etiket_ayrinti'] as $etiket) {
            $html .= '<span class="saatli-not__etiket" data-renk="' . e($etiket['renk']) . '"><span class="ls__nokta" aria-hidden="true"></span>' . e($etiket['ad']) . '</span>';
        }
        foreach ($not['ozellikler'] as $ozellik) {
            $html .= ozellikCipi($ozellik);
        }
        $html .= '</span>';
    }
    return $html . '</li>';
}
