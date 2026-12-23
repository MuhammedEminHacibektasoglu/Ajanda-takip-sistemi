<?php
// Asistan cevaplarından not üretir (önizleme + oluşturma) ve var olan bir nottan şablon taslağı çıkarır.
// Soru → eklenti: her cevap, sorunun bağlı olduğu eklenti türünde bir eklenti olur; boş bırakılan (atlanan) sorular eklenti üretmez.
// Not ve eklentileri tek transaction'da (Not::olustur) oluşur; ana tarih kuralı Not/NotEklentisi'nindir
// (tarih-tipli soru en çok bir tane olur; cevabı kendiliğinden ana tarih olur).
// Başlık: şablonun kalıbından; boş kalan yer tutucu düzgünce kaldırılır. Kalıp yoksa (ya da sonuç boşsa) başlık kullanıcıdan gelir.

class AsistanNotu
{
    private const AYIRICILAR = '·|–—';

    /**
     * Cevapları doğrular ve oluşacak notu hesaplar; hiçbir şey kaydetmez.
     * @param array $cevaplar [{soru_id, deger}] (boş/null deger = atlandı)
     * @return array{baslik:string, hedef_ad:string, eklentiler:array}
     * @throws DogrulamaHatasi alanlar: cevaplar.<soru_id>
     */
    public static function onizle(int $kullaniciId, string $tz, int $sablonId, array $cevaplar): array
    {
        $h = self::hazirla($kullaniciId, $tz, $sablonId, $cevaplar);
        return ['baslik' => $h['baslik'], 'hedef_ad' => $h['sablon']['hedef_ad'], 'eklentiler' => $h['gosterimler']];
    }

    /**
     * Notu oluşturur. $baslik verilirse (kullanıcı önizlemede düzenlemiş olabilir) kalıp yerine o kullanılır.
     * Periyodik şablonun cevabı takip kaydıdır (notlar.takip): yapılacak iş olmadığı için tamamlanmış kaydedilir.
     * $bekleyenId (periyodik soru) verilirse kayıt "cevaplandı" olur ve bildirimi okundu yapılır; hepsi tek transaction'da.
     * @return array not nesnesi (Not::nesne)
     */
    public static function olustur(int $kullaniciId, string $tz, int $sablonId, array $cevaplar, ?string $baslik, ?int $bekleyenId): array
    {
        return Veritabani::islem(function () use ($kullaniciId, $tz, $sablonId, $cevaplar, $baslik, $bekleyenId): array {
            if ($bekleyenId !== null) {
                $s = Veritabani::baglan()->prepare('SELECT sablon_id, durum FROM asistan_bekleyenler WHERE id = ? AND kullanici_id = ? FOR UPDATE');
                $s->execute([$bekleyenId, $kullaniciId]);
                $b = $s->fetch();
                if (!$b) {
                    throw new DogrulamaHatasi('Soru bulunamadı.', [], 404);
                }
                if ($b['durum'] !== 'bekliyor') {
                    throw new DogrulamaHatasi('Bu soru zaten cevaplanmış ya da atlanmış.', [], 409);
                }
                if ((int) $b['sablon_id'] !== $sablonId) {
                    throw new DogrulamaHatasi('Soru bu şablona ait değil.', [], 422);
                }
            }
            $h = self::hazirla($kullaniciId, $tz, $sablonId, $cevaplar);
            $baslik = $baslik !== null && trim($baslik) !== '' ? $baslik : $h['baslik'];
            $sablon = $h['sablon'];
            try {
                $not = Not::olustur($kullaniciId, $tz, [
                    'baslik' => $baslik,
                    'liste_id' => $sablon['hedef_liste_id'], 'bolum_id' => $sablon['hedef_bolum_id'],
                    'eklentiler' => $h['kalemler'],
                ], $sablon['tur'] === 'periyodik');
            } catch (CakismaHatasi $e) {
                throw $e;   // çakışma onayı istemciye aynen gider
            } catch (DogrulamaHatasi $e) {
                // "eklentiler.<sıra>" hatalarını ilgili sorunun adına çevir
                $alanlar = [];
                foreach ($e->alanlar as $anahtar => $mesaj) {
                    $alanlar[preg_match('/^eklentiler\.(\d+)$/', $anahtar, $m) && isset($h['soru_idleri'][(int) $m[1]]) ? 'cevaplar.' . $h['soru_idleri'][(int) $m[1]] : $anahtar] = $mesaj;
                }
                throw new DogrulamaHatasi($e->getMessage(), $alanlar, $e->http);
            }
            if ($bekleyenId !== null) {
                Veritabani::baglan()->prepare("UPDATE asistan_bekleyenler SET durum = 'cevaplandi', not_id = ? WHERE id = ?")->execute([$not['id'], $bekleyenId]);
                Bildirim::sablonunSorulariniOkunduYap($kullaniciId, $sablonId);
            }
            return $not;
        });
    }

    /**
     * Var olan bir notun eklentilerinden şablon taslağı çıkarır (kaydetmez; düzenleyici bunu önceden doldurur).
     *  - her eklenti için bir soru: "<Tür> ne?" (dosyada "<Tür> var mı?")
     *  - başlıkta bir eklentinin değeri aynen geçiyorsa o yer {Tür} yer tutucusu olur ("Mat101 ödevi" + Ders=Mat101 → "{Ders} ödevi");
     *    yer tutucuya bağlanan soru zorunlu olur
     *  - hedef liste/bölüm notun bulunduğu yerdir
     * @return array|null kullanıcının notu değilse null
     */
    public static function taslak(int $notId, int $kullaniciId, string $tz): ?array
    {
        $not = Not::nesne($notId, $kullaniciId, $tz);
        if ($not === null) {
            return null;
        }
        $eklentiler = array_slice($not['eklentiler'], 0, AsistanSablonu::SORU_EN_COK);
        // Kalıpta kullanılan aday değerler: uzunu önce (kısa değer uzun değerin içinde yanlış eşleşmesin).
        // Adında { ya da } olan türler kalıpta yazılamaz; aday dışıdır.
        $adaylar = [];
        foreach ($eklentiler as $e) {
            $g = trim((string) ($e['gosterim'] ?? ''));
            if (!in_array($e['tip'], ['tarih', 'dosya', 'uzun_metin'], true) && mb_strlen($g) >= 2
                && !preg_match('/[{}]/u', $e['tur_ad'])) {
                $adaylar[] = [$e['tur_ad'], $g];
            }
        }
        usort($adaylar, fn($a, $b) => mb_strlen($b[1]) <=> mb_strlen($a[1]));
        // Eşleşmeler ÖZGÜN başlıkta aranır (önceki yer tutucunun yazısı sonraki aramayı bozmasın); çakışanlar atılır, sonra tek geçişte kurulur
        $ozgun = $not['baslik'];
        $secilen = [];   // [başlangıç, uzunluk, tür adı]
        $kullanilan = [];
        foreach ($adaylar as [$turAd, $deger]) {
            if (isset($kullanilan[$turAd])) {
                continue;
            }
            $yer = mb_stripos($ozgun, $deger);
            if ($yer === false) {
                continue;
            }
            $uzun = mb_strlen($deger);
            $cakisir = false;
            foreach ($secilen as [$y0, $u0]) {
                if ($yer < $y0 + $u0 && $y0 < $yer + $uzun) {
                    $cakisir = true;
                    break;
                }
            }
            if (!$cakisir) {
                $secilen[] = [$yer, $uzun, $turAd];
                $kullanilan[$turAd] = true;
            }
        }
        usort($secilen, fn($a, $b) => $a[0] <=> $b[0]);
        $kalip = '';
        $imlec = 0;
        foreach ($secilen as [$y0, $u0, $turAd]) {
            $kalip .= str_replace(['{', '}'], '', mb_substr($ozgun, $imlec, $y0 - $imlec)) . '{' . $turAd . '}';
            $imlec = $y0 + $u0;
        }
        $kalip .= str_replace(['{', '}'], '', mb_substr($ozgun, $imlec));
        $sorular = [];
        foreach ($eklentiler as $e) {
            $sorular[] = [
                'metin' => mb_substr($e['tur_ad'] . ($e['tip'] === 'dosya' ? ' var mı?' : ' ne?'), 0, AsistanSablonu::SORU_METIN_EN_COK),
                'eklenti_turu_id' => $e['tur_id'],
                'zorunlu' => isset($kullanilan[$e['tur_ad']]),
                'bitis_sor' => $e['tip'] === 'tarih' && is_array($e['deger']) && !empty($e['deger']['bitis_tarih']),
            ];
        }
        return [
            'ad' => mb_substr($not['baslik'], 0, AsistanSablonu::AD_EN_COK),
            'tur' => 'not',
            'baslik_kalibi' => mb_substr($kalip, 0, AsistanSablonu::KALIP_EN_COK),
            'hedef_liste_id' => $not['liste_id'],
            'hedef_bolum_id' => $not['bolum_id'],
            'sorular' => $sorular,
        ];
    }

    // ------------------------------------------------------------------

    /**
     * Ortak iş: şablonu bulur, cevapları doğrular, başlığı ve eklenti kalemlerini üretir.
     * @return array{sablon:array, kalemler:array, soru_idleri:array, gosterimler:array, baslik:string}
     */
    private static function hazirla(int $kullaniciId, string $tz, int $sablonId, array $cevaplar): array
    {
        $sablon = AsistanSablonu::bul($sablonId, $kullaniciId) ?? throw new DogrulamaHatasi('Şablon bulunamadı.', [], 404);
        $harita = [];
        foreach ($cevaplar as $c) {
            $id = is_array($c) ? ($c['soru_id'] ?? null) : null;
            if (!is_int($id) || !array_key_exists('deger', $c) || isset($harita[$id])) {
                throw new DogrulamaHatasi('Geçersiz cevap listesi.', ['cevaplar' => 'Geçersiz cevap listesi.']);
            }
            $harita[$id] = $c['deger'];
        }
        $soruIdleri = array_column($sablon['sorular'], 'id');
        foreach (array_keys($harita) as $id) {
            if (!in_array($id, $soruIdleri, true)) {
                throw new DogrulamaHatasi('Şablon değişmiş olabilir. Sayfayı yenileyip tekrar deneyin.', ['cevaplar' => 'Bilinmeyen soru.']);
            }
        }

        $hatalar = [];
        $kalemler = [];
        $kalemSoru = [];
        $gosterimler = [];
        $turDegerleri = [];   // tür adı => gösterim (kalıpta ilk cevaplanan sorunun değeri)
        foreach ($sablon['sorular'] as $q) {
            $deger = $harita[$q['id']] ?? null;
            if ($deger === null || (is_string($deger) && trim($deger) === '')) {
                if ($q['zorunlu']) {
                    $hatalar['cevaplar.' . $q['id']] = 'Bu soru zorunlu.';
                }
                continue;   // atlanan soru eklenti üretmez
            }
            if ($q['bitis_sor'] && is_array($deger) && empty($deger['bitis_tarih']) && empty($deger['bitis_saat'])) {
                $hatalar['cevaplar.' . $q['id']] = 'Bitiş girin.';
                continue;
            }
            try {
                $hazir = NotEklentisi::hazirla($kullaniciId, $tz, ['tur_id' => $q['eklenti_turu_id'], 'deger' => $deger]);
            } catch (DogrulamaHatasi $e) {
                $hatalar['cevaplar.' . $q['id']] = $e->getMessage();
                continue;
            }
            $kalemler[] = ['tur_id' => $q['eklenti_turu_id'], 'deger' => $deger];
            $kalemSoru[] = $q['id'];
            $yazi = self::gosterim($q['tip'], (array) $q['ayarlar'], $hazir, $kullaniciId, $tz);
            $gosterimler[] = ['soru_id' => $q['id'], 'tur_ad' => $q['tur_ad'], 'tip' => $q['tip'], 'gosterim' => $yazi];
            if (!isset($turDegerleri[$q['tur_ad']]) && $q['tip'] !== 'dosya') {
                $turDegerleri[$q['tur_ad']] = $yazi;
            }
        }
        if ($hatalar) {
            throw new DogrulamaHatasi('Bazı cevaplar geçersiz.', $hatalar, 422);
        }

        $kalip = $sablon['baslik_kalibi_etkin'];
        $baslik = '';
        if ($kalip !== null) {
            $bugun = EklentiBicim::kisaGunMetni((new DateTimeImmutable('now', new DateTimeZone($tz)))->format('Y-m-d'));
            $baslik = self::temizle(preg_replace_callback('/\{([^{}]*)\}/u', fn(array $m) => $m[1] === 'tarih' ? $bugun : ($turDegerleri[$m[1]] ?? ''), $kalip));
        }
        return ['sablon' => $sablon, 'kalemler' => $kalemler, 'soru_idleri' => $kalemSoru, 'gosterimler' => $gosterimler, 'baslik' => $baslik];
    }

    /** Doğrulanmış eklentinin Türkçe gösterimi ("₺250,00", "12 km"). */
    private static function gosterim(string $tip, array $ayarlar, array $hazir, int $kullaniciId, string $tz): string
    {
        if ($tip === 'dosya') {
            $y = Yukleme::bul((int) $hazir['yukleme_id'], $kullaniciId);
            return $y === null ? '' : $y['orijinal_ad'] . ' (' . EklentiBicim::boyutMetni((int) $y['boyut']) . ')';
        }
        return EklentiBicim::gosterim($tip, EklentiBicim::deger($tip, $hazir['sutunlar'], $tz), $ayarlar);
    }

    /**
     * Yer tutucular değişince geriye kalan çöpü temizler: boşluklar tek olur, art arda ayırıcılar ("Uyku ·  · 9 Ara") birleşir,
     * baştaki/sondaki ayırıcılar ("Uyku · ") atılır, 120 karaktere kırpılır.
     */
    private static function temizle(string $b): string
    {
        $a = self::AYIRICILAR;
        $b = (string) preg_replace('/[\p{Cc}\p{Cs}\p{Zl}\p{Zp}]+/u', ' ', $b);
        $b = (string) preg_replace('/\s+/u', ' ', $b);
        $b = (string) preg_replace("/ ([$a])(?: [$a])+(?= |$)/u", ' $1', $b);
        $b = (string) preg_replace("/^[\\s$a:,;\\/-]+|[\\s$a:,;\\/-]+$/u", '', $b);
        return mb_substr($b, 0, Not::BASLIK_EN_COK);
    }
}
