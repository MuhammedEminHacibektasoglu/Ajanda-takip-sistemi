<?php
// Eklenti değerlerinin tek biçimlendirici/doğrulayıcısı. Aşama 4-7 de bunu kullanır.
//
// API'deki "deger" biçimi (tipe göre):
//   metin, uzun_metin, konum, secim  → string
//   baglanti                         → string (yalnızca http/https)
//   sayi, para                       → sayı (para: TL, en çok 2 ondalık; sayi: en çok 4 ondalık)
//   sure                             → tam sayı, DAKİKA
//   evet_hayir                       → true/false
//   tarih                            → {tarih:"Y-m-d", saat:"HH:MM"|null, bitis_tarih:"Y-m-d"|null, bitis_saat:"HH:MM"|null}
//                                      (kullanıcının saat diliminde; veritabanında UTC)
//   dosya (çıktı)                    → {id, ad, boyut, mime, adres:"/dosya/{id}"} ; (girdi) yükleme id'si (tam sayı)
// Veritabanı sütunları: metin-benzerleri deger_metin, sayısallar deger_sayi, tarih deger_tarih/deger_bitis/saat_var.
// Saati olmayan tarih ("tüm gün") saat dilimi dönüşümü OLMADAN 'Y-m-d 00:00:00' olarak saklanır; yoksa
// İstanbul'da 9 Aralık, UTC'de 8 Aralık 21:00 olurdu. Saatli tarih UTC'ye çevrilerek saklanır.

class EklentiBicim
{
    public const TIPLER = [
        'tarih' => 'Tarih', 'metin' => 'Metin', 'uzun_metin' => 'Uzun metin', 'sayi' => 'Sayı',
        'para' => 'Para', 'sure' => 'Süre', 'konum' => 'Konum', 'baglanti' => 'Bağlantı',
        'dosya' => 'Dosya', 'secim' => 'Seçim', 'evet_hayir' => 'Evet / Hayır',
    ];
    private const AYLAR = ['Oca', 'Şub', 'Mar', 'Nis', 'May', 'Haz', 'Tem', 'Ağu', 'Eyl', 'Eki', 'Kas', 'Ara'];
    private const KISA_METIN = 200;
    private const UZUN_METIN = 5000;
    private const BAGLANTI = 500;
    private const SECENEK_SAYISI = 20;
    private const SECENEK_UZUNLUK = 40;

    // ------------------------------------------------------------------
    // Girdi -> veritabanı sütunları
    // ------------------------------------------------------------------

    /**
     * Girdiyi doğrular ve sütunlara çevirir. Her zaman beş anahtar da döner (kullanılmayanlar null).
     * @throws DogrulamaHatasi mesajı doğrudan kullanıcıya gösterilir
     */
    public static function sutunlar(string $tip, array $ayarlar, mixed $girdi, string $tz): array
    {
        $s = ['deger_metin' => null, 'deger_sayi' => null, 'deger_tarih' => null, 'deger_bitis' => null, 'saat_var' => 0];
        if ($tip === 'evet_hayir') {
            $s['deger_sayi'] = self::mantiksal($girdi) ? '1' : '0';
            return $s;
        }
        if ($tip === 'dosya') {
            self::yuklemeId($girdi);
            return $s;
        }
        if ($tip === 'tarih') {
            return self::tarihSutunlari($ayarlar, $girdi, $tz);
        }
        // Geri kalan tiplerde boş değer geçersizdir (eklentiyi silmek için kaldırma düğmesi var)
        if ($girdi === null || (is_string($girdi) && trim($girdi) === '')) {
            throw new DogrulamaHatasi('Bir değer girin.');
        }
        switch ($tip) {
            case 'metin':
            case 'konum':
                $s['deger_metin'] = self::metin($girdi, self::KISA_METIN, false);
                break;
            case 'uzun_metin':
                $s['deger_metin'] = self::metin($girdi, self::UZUN_METIN, true);
                break;
            case 'baglanti':
                $s['deger_metin'] = self::baglanti($girdi);
                break;
            case 'secim':
                $secenekler = $ayarlar['secenekler'] ?? [];
                if (!is_string($girdi) || !in_array($girdi, $secenekler, true)) {
                    throw new DogrulamaHatasi('Listedeki seçeneklerden birini seçin.');
                }
                $s['deger_metin'] = $girdi;
                break;
            case 'sayi':
                $s['deger_sayi'] = self::ondalik($girdi, 4, true);
                break;
            case 'para':
                $s['deger_sayi'] = self::ondalik($girdi, 2, false);
                break;
            case 'sure':
                $s['deger_sayi'] = (string) self::sure($girdi);
                break;
            default:
                throw new InvalidArgumentException("Bilinmeyen eklenti tipi: $tip");
        }
        return $s;
    }

    /** Dosya eklentisinin girdisi: yükleme id'si (tam sayı) ya da {id: …}. */
    public static function yuklemeId(mixed $girdi): int
    {
        if (is_array($girdi)) {
            $girdi = $girdi['id'] ?? null;
        }
        if (is_string($girdi) && ctype_digit($girdi)) {
            $girdi = (int) $girdi;
        }
        if (!is_int($girdi) || $girdi < 1) {
            throw new DogrulamaHatasi('Önce bir dosya yükleyin.');
        }
        return $girdi;
    }

    private static function metin(mixed $girdi, int $en_cok, bool $cokSatir): string
    {
        if (!is_string($girdi)) {
            throw new DogrulamaHatasi('Metin girin.');
        }
        if ($cokSatir) {
            $girdi = str_replace(["\r\n", "\r"], "\n", $girdi);
            $girdi = (string) preg_replace('/(?![\n\t])[\p{Cc}\p{Cs}\p{Zl}\p{Zp}]+/u', '', $girdi); // satır sonu ve sekme kalır; ZWJ/ZWNJ gibi biçim karakterleri (emoji, Farsça) korunur
        } else {
            $girdi = (string) preg_replace('/[\p{Cc}\p{Cs}\p{Zl}\p{Zp}]+/u', ' ', $girdi); // tek satır: satır sonu da boşluğa döner
        }
        $girdi = trim($girdi);
        if ($girdi === '') {
            throw new DogrulamaHatasi('Bir değer girin.');
        }
        if (mb_strlen($girdi) > $en_cok) {
            throw new DogrulamaHatasi("En çok $en_cok karakter olabilir.");
        }
        return $girdi;
    }

    private static function baglanti(mixed $girdi): string
    {
        $hata = 'Geçerli bir http ya da https bağlantısı girin.';
        if (!is_string($girdi)) {
            throw new DogrulamaHatasi($hata);
        }
        $girdi = trim($girdi);
        if (mb_strlen($girdi) > self::BAGLANTI) {
            throw new DogrulamaHatasi('En çok ' . self::BAGLANTI . ' karakter olabilir.');
        }
        // Boşluk ve denetim karakteri yok; şema http/https; sunucu adı dolu
        $parca = preg_match('/[\s\x00-\x1f\x7f]/u', $girdi) ? false : parse_url($girdi);
        if ($parca === false || !in_array(strtolower($parca['scheme'] ?? ''), ['http', 'https'], true) || empty($parca['host'])) {
            throw new DogrulamaHatasi($hata);
        }
        return $girdi;
    }

    /**
     * Sayıyı metin olarak (DECIMAL için) verir. Kabul: 12 · 12,5 · 12.5 (binlik ayırıcı yok).
     * JSON sayısı da gelebilir.
     */
    private static function ondalik(mixed $girdi, int $enCokOndalik, bool $eksiOlabilir): string
    {
        $hata = $enCokOndalik === 2
            ? 'Geçerli bir tutar girin (en çok 2 ondalık basamak; ondalık için virgül kullanın).'
            : 'Geçerli bir sayı girin (binlik ayırıcı olmadan; ondalık için virgül kullanın).';
        if (is_int($girdi) || is_float($girdi)) {
            if (!is_finite((float) $girdi)) {
                throw new DogrulamaHatasi($hata);
            }
            $metin = rtrim(rtrim(number_format((float) $girdi, 6, '.', ''), '0'), '.');
        } elseif (is_string($girdi)) {
            $metin = str_replace(',', '.', trim($girdi));
        } else {
            throw new DogrulamaHatasi($hata);
        }
        if (!preg_match('/^(-?)(\d{1,12})(?:\.(\d{1,6}))?$/', $metin, $e)) {
            throw new DogrulamaHatasi($hata);
        }
        [, $eksi, $tam, $kesir] = $e + [3 => ''];
        $kesir = rtrim($kesir ?? '', '0');
        if (strlen($kesir) > $enCokOndalik || ($eksi !== '' && !$eksiOlabilir)) {
            throw new DogrulamaHatasi($eksi !== '' && !$eksiOlabilir ? 'Tutar eksi olamaz.' : $hata);
        }
        return $eksi . $tam . '.' . str_pad($kesir, 4, '0');
    }

    private static function sure(mixed $girdi): int
    {
        if (is_string($girdi) && ctype_digit($girdi)) {
            $girdi = (int) $girdi;
        }
        if (!is_int($girdi) || $girdi < 0 || $girdi > 1000000) {
            throw new DogrulamaHatasi('Süre, dakika olarak 0 ile 1.000.000 arasında bir tam sayı olmalı.');
        }
        return $girdi;
    }

    private static function mantiksal(mixed $girdi): bool
    {
        if (is_bool($girdi)) {
            return $girdi;
        }
        if (in_array($girdi, [1, '1', 'true'], true)) {
            return true;
        }
        if (in_array($girdi, [0, '0', 'false'], true)) {
            return false;
        }
        throw new DogrulamaHatasi('Evet ya da hayır olmalı.');
    }

    private static function tarihSutunlari(array $ayarlar, mixed $girdi, string $tz): array
    {
        if (!is_array($girdi) || empty($girdi['tarih'])) {
            throw new DogrulamaHatasi('Bir tarih girin.');
        }
        $tarih = self::gun($girdi['tarih']);
        $saat = self::saat($girdi['saat'] ?? null);
        $bitisTarih = ($girdi['bitis_tarih'] ?? null) === null || $girdi['bitis_tarih'] === '' ? null : self::gun($girdi['bitis_tarih']);
        $bitisSaat = self::saat($girdi['bitis_saat'] ?? null);

        if ($saat !== null && ($ayarlar['saat'] ?? true) === false) {
            throw new DogrulamaHatasi('Bu eklenti türünde saat girilemez.');
        }
        if (($bitisTarih !== null || $bitisSaat !== null) && ($ayarlar['bitis'] ?? true) === false) {
            throw new DogrulamaHatasi('Bu eklenti türünde bitiş girilemez.');
        }
        if ($bitisSaat !== null && $saat === null) {
            throw new DogrulamaHatasi('Bitiş saati için başlangıç saatini de girin.');
        }
        if ($bitisSaat !== null && $bitisTarih === null) {
            $bitisTarih = $tarih; // yalnızca bitiş saati verildiyse aynı gün
        }
        if ($bitisTarih !== null && $saat !== null && $bitisSaat === null) {
            $bitisSaat = $saat; // bitiş saati verilmediyse başlangıç saati
        }
        $baslangic = $tarih . ' ' . ($saat ?? '00:00');
        if ($bitisTarih !== null && $bitisTarih . ' ' . ($bitisSaat ?? '00:00') < $baslangic) {
            throw new DogrulamaHatasi('Bitiş, başlangıçtan önce olamaz.');
        }

        $s = ['deger_metin' => null, 'deger_sayi' => null, 'deger_bitis' => null, 'saat_var' => $saat !== null ? 1 : 0];
        if ($saat === null) {
            $s['deger_tarih'] = $tarih . ' 00:00:00';
            $s['deger_bitis'] = $bitisTarih !== null ? $bitisTarih . ' 00:00:00' : null;
        } else {
            $s['deger_tarih'] = self::utcyeCevir($tarih, $saat, $tz);
            $s['deger_bitis'] = $bitisTarih !== null ? self::utcyeCevir($bitisTarih, $bitisSaat, $tz) : null;
        }
        return $s;
    }

    private static function gun(mixed $deger): string
    {
        if (is_string($deger) && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $deger, $e)
            && checkdate((int) $e[2], (int) $e[3], (int) $e[1]) && $e[1] >= 1970 && $e[1] <= 2100) {
            return $deger;
        }
        throw new DogrulamaHatasi('Tarih 1970-2100 arasında geçerli bir gün olmalı (GGGG-AA-GG).');
    }

    private static function saat(mixed $deger): ?string
    {
        if ($deger === null || $deger === '') {
            return null;
        }
        if (is_string($deger) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $deger)) {
            return $deger;
        }
        throw new DogrulamaHatasi('Saat SS:DD biçiminde olmalı.');
    }

    private static function utcyeCevir(string $tarih, string $saat, string $tz): string
    {
        $yerel = new DateTimeImmutable("$tarih $saat:00", new DateTimeZone($tz));
        // Yaz saati geçişinde atlanan saat (ör. 02:30) PHP tarafından sessizce ileri alınır: geri okuyup karşılaştırarak reddederiz
        if ($yerel->format('Y-m-d H:i') !== "$tarih $saat") {
            throw new DogrulamaHatasi('Bu saat, saat dilimindeki yaz saati geçişine denk geliyor.');
        }
        return $yerel->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    // ------------------------------------------------------------------
    // Veritabanı satırı -> API değeri
    // ------------------------------------------------------------------

    /**
     * Satırdan (not_eklentileri + yuklemeler birleşimi: yukleme_id, orijinal_ad, boyut, mime) API değerini çıkarır.
     */
    public static function deger(string $tip, array $satir, string $tz): mixed
    {
        switch ($tip) {
            case 'metin':
            case 'uzun_metin':
            case 'konum':
            case 'baglanti':
            case 'secim':
                return (string) $satir['deger_metin'];
            case 'sayi':
            case 'para':
                return (float) $satir['deger_sayi'];
            case 'sure':
                return (int) $satir['deger_sayi'];
            case 'evet_hayir':
                return (int) $satir['deger_sayi'] === 1;
            case 'dosya':
                return empty($satir['yukleme_id']) ? null : [
                    'id' => (int) $satir['yukleme_id'], 'ad' => $satir['orijinal_ad'], 'boyut' => (int) $satir['boyut'],
                    'mime' => $satir['mime'], 'adres' => '/dosya/' . (int) $satir['yukleme_id'],
                ];
            case 'tarih':
                return self::tarihDegeri($satir, $tz);
        }
        return null;
    }

    private static function tarihDegeri(array $satir, string $tz): array
    {
        $sonuc = ['tarih' => null, 'saat' => null, 'bitis_tarih' => null, 'bitis_saat' => null];
        $cevir = function (?string $utc) use ($satir, $tz): array {
            if ($utc === null) {
                return [null, null];
            }
            if ((int) $satir['saat_var'] !== 1) {
                return [substr($utc, 0, 10), null];
            }
            $yerel = (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($tz));
            return [$yerel->format('Y-m-d'), $yerel->format('H:i')];
        };
        [$sonuc['tarih'], $sonuc['saat']] = $cevir($satir['deger_tarih']);
        [$sonuc['bitis_tarih'], $sonuc['bitis_saat']] = $cevir($satir['deger_bitis']);
        return $sonuc;
    }

    // ------------------------------------------------------------------
    // Gösterim metni (kartlar, e-posta özetleri için)
    // ------------------------------------------------------------------

    /** API değerinin Türkçe gösterimi: "1 sa 30 dk", "₺1.250,50", "10 Ara 2026 14:30 – 16:00". */
    public static function gosterim(string $tip, mixed $deger): string
    {
        if ($deger === null) {
            return '';
        }
        switch ($tip) {
            case 'sayi':
                return rtrim(rtrim(number_format((float) $deger, 4, ',', '.'), '0'), ',');
            case 'para':
                return '₺' . number_format((float) $deger, 2, ',', '.');
            case 'sure':
                $sa = intdiv((int) $deger, 60);
                $dk = (int) $deger % 60;
                return $sa > 0 && $dk > 0 ? "$sa sa $dk dk" : ($sa > 0 ? "$sa sa" : "$dk dk");
            case 'evet_hayir':
                return $deger ? 'Evet' : 'Hayır';
            case 'dosya':
                return $deger['ad'] . ' (' . self::boyutMetni((int) $deger['boyut']) . ')';
            case 'tarih':
                return self::tarihGosterimi($deger);
        }
        return (string) $deger;
    }

    public static function boyutMetni(int $bayt): string
    {
        if ($bayt >= 1048576) {
            return number_format($bayt / 1048576, 1, ',', '.') . ' MB';
        }
        return max(1, (int) round($bayt / 1024)) . ' KB';
    }

    /** "2026-12-09" → "9 Ara" (yıl yok; asistan başlık kalıbındaki {tarih} için). */
    public static function kisaGunMetni(string $tarih): string
    {
        [, $a, $g] = explode('-', $tarih);
        return (int) $g . ' ' . self::AYLAR[(int) $a - 1];
    }

    private static function gunMetni(string $tarih): string
    {
        [$y, $a, $g] = explode('-', $tarih);
        return (int) $g . ' ' . self::AYLAR[(int) $a - 1] . ' ' . $y;
    }

    private static function tarihGosterimi(array $d): string
    {
        $metin = self::gunMetni($d['tarih']) . ($d['saat'] ? ' ' . $d['saat'] : '');
        if (!empty($d['bitis_tarih'])) {
            if ($d['bitis_tarih'] === $d['tarih']) {
                $metin .= $d['bitis_saat'] && $d['bitis_saat'] !== $d['saat'] ? '–' . $d['bitis_saat'] : '';
            } else {
                $metin .= ' – ' . self::gunMetni($d['bitis_tarih']) . ($d['bitis_saat'] ? ' ' . $d['bitis_saat'] : '');
            }
        }
        return $metin;
    }

    /** UTC "Y-m-d H:i:s" → kullanıcının saat diliminde "9 Ara 2026 13:00". */
    public static function zamanMetni(string $utc, string $tz): string
    {
        $yerel = (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->setTimezone(new DateTimeZone($tz));
        return self::gunMetni($yerel->format('Y-m-d')) . ' ' . $yerel->format('H:i');
    }

    // ------------------------------------------------------------------
    // Eklenti türü ayarları
    // ------------------------------------------------------------------

    /** Tür oluştururken/düzenlerken gelen ayarları tipe göre temizler. Ayarı olmayan tipte null döner. */
    public static function ayarlariTemizle(string $tip, mixed $girdi): ?array
    {
        $girdi = is_array($girdi) ? $girdi : [];
        switch ($tip) {
            case 'tarih':
                return ['saat' => ($girdi['saat'] ?? true) !== false, 'bitis' => ($girdi['bitis'] ?? true) !== false];
            case 'para':
                return ['para_birimi' => 'TRY'];
            case 'sure':
                return ['birim' => 'dakika'];
            case 'secim':
                $liste = [];
                foreach (is_array($girdi['secenekler'] ?? null) ? $girdi['secenekler'] : [] as $secenek) {
                    $secenek = is_string($secenek) ? trim((string) preg_replace('/[\p{Cc}\p{Cs}\p{Zl}\p{Zp}]+/u', ' ', $secenek)) : '';
                    if ($secenek === '') {
                        continue;
                    }
                    if (mb_strlen($secenek) > self::SECENEK_UZUNLUK) {
                        throw new DogrulamaHatasi('Her seçenek en çok ' . self::SECENEK_UZUNLUK . ' karakter olabilir.', ['secenekler' => 'Her seçenek en çok ' . self::SECENEK_UZUNLUK . ' karakter olabilir.']);
                    }
                    if (in_array($secenek, $liste, true)) {
                        continue; // yinelenen seçenek yok sayılır
                    }
                    $liste[] = $secenek;
                }
                if (count($liste) < 1 || count($liste) > self::SECENEK_SAYISI) {
                    $m = 'En az 1, en çok ' . self::SECENEK_SAYISI . ' seçenek girin.';
                    throw new DogrulamaHatasi($m, ['secenekler' => $m]);
                }
                return ['secenekler' => $liste];
        }
        return null;
    }
}
