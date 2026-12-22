<?php
// Asistan şablonları: hazır olanlar (kullanici_id NULL, herkes okur, kimse yazamaz) ve kullanıcının kendileri.
// İki tür vardır: "not" (sorulara cevap verilince bir not oluşur) ve "periyodik" (belirli saatte Gelen Kutusu'na soru düşer).
// Her sorgu sahibi doğrular: başkasının şablonu yok sayılır (null → 404). Not üretme AsistanNotu'da, bekleyenler AsistanBekleyen'dedir.
//
// Başlık kalıbı: "{Ders} ödevi". Süslü parantez içi, şablondaki bir sorunun bağlı olduğu eklenti türünün adıdır (tam eşleşme);
// özel yer tutucu {tarih} notun oluşturulduğu günü ("9 Ara") verir. Dosya türleri başlıkta kullanılamaz.
//
// Hazır periyodik şablon kullanıcıya özel çalışır (sonraki_calisma kullanıcıya göre): etkinleştirince kullanıcının kendi
// kopyası oluşur (kaynak_sablon_id = hazır şablon). "Kopyala" ise bağımsız bir kopyadır (kaynak_sablon_id NULL).

class AsistanSablonu
{
    public const AD_EN_COK = 60;
    public const KALIP_EN_COK = 120;
    public const SORU_METIN_EN_COK = 200;
    public const SORU_EN_AZ = 1;
    public const SORU_EN_COK = 15;
    public const SABLON_EN_COK = 50;   // kullanıcı başına
    private const GUNLER = [1 => 'Pazartesi', 2 => 'Salı', 3 => 'Çarşamba', 4 => 'Perşembe', 5 => 'Cuma', 6 => 'Cumartesi', 7 => 'Pazar'];

    // ------------------------------------------------------------------
    // Okuma
    // ------------------------------------------------------------------

    /**
     * Kullanıcının görebileceği şablonlar: önce hazırlar, sonra kendileri (oluşturma sırasıyla).
     * Hazır periyodik şablonun kullanıcıda kopyası varsa kart kopyanın durumunu (etkin mi, sonraki zaman, saat) gösterir
     * ve `kopya_id` taşır; kopyanın kendisi ayrıca listelenmez.
     */
    public static function hepsi(int $kullaniciId, string $tz): array
    {
        $satirlar = self::satirlar('a.kullanici_id IS NULL OR a.kullanici_id = ?', [$kullaniciId]);
        $sorular = self::sorularIcin(array_column($satirlar, 'id'));
        $kopyalar = [];   // hazır id => kopya satırı
        foreach ($satirlar as $s) {
            if ($s['kullanici_id'] !== null && $s['kaynak_sablon_id'] !== null) {
                $kopyalar[(int) $s['kaynak_sablon_id']] ??= $s;   // satırlar id sırasında: en eski kopya geçerli
            }
        }
        $liste = [];
        foreach ($satirlar as $s) {
            $hazir = $s['kullanici_id'] === null;
            if (!$hazir && $s['kaynak_sablon_id'] !== null && isset($kopyalar[(int) $s['kaynak_sablon_id']])) {   // (göç 005 sonrası kopya tektir)
                continue;   // etkinleştirme kopyası: hazır şablonun kartında görünür
            }
            $kart = self::nesne($s, $sorular[(int) $s['id']] ?? []);
            if ($hazir && isset($kopyalar[(int) $s['id']])) {
                $k = $kopyalar[(int) $s['id']];
                $kart['kopya_id'] = (int) $k['id'];
                $kart['aktif'] = (int) $k['aktif'] === 1;
                $kart['sonraki_calisma'] = self::iso($k['sonraki_calisma']);
                $kart['siklik'] = $k['siklik'];
                $kart['gun'] = $k['gun'] === null ? null : (int) $k['gun'];
                $kart['saat'] = $k['saat'] === null ? null : substr($k['saat'], 0, 5);
                $kart['siklik_metni'] = self::siklikMetni($k['siklik'], $k['gun'] === null ? null : (int) $k['gun'], $k['saat']);
            }
            $liste[] = $kart;
        }
        return $liste;
    }

    /** Tek şablon (sorularıyla); hazır ya da kullanıcının değilse null. */
    public static function bul(int $id, int $kullaniciId): ?array
    {
        $satirlar = self::satirlar('a.id = ? AND (a.kullanici_id IS NULL OR a.kullanici_id = ?)', [$id, $kullaniciId]);
        if (!$satirlar) {
            return null;
        }
        return self::nesne($satirlar[0], self::sorularIcin([$id])[$id] ?? []);
    }

    /** Kullanıcının kendi etkinleştirme kopyası (hazır şablon id'siyle); yoksa null. */
    public static function kopyasi(int $hazirId, int $kullaniciId): ?array
    {
        $s = Veritabani::baglan()->prepare('SELECT id FROM asistan_sablonlari WHERE kaynak_sablon_id = ? AND kullanici_id = ? ORDER BY id LIMIT 1');
        $s->execute([$hazirId, $kullaniciId]);
        $id = $s->fetchColumn();
        return $id === false ? null : self::bul((int) $id, $kullaniciId);
    }

    private static function satirlar(string $kosul, array $degerler): array
    {
        // $kosul bu sınıfın içinden gelen sabit bir parçadır; değerler ? ile bağlanır
        $s = Veritabani::baglan()->prepare(
            "SELECT a.*, l.ad AS liste_ad, COALESCE(b.ad, (SELECT b2.ad FROM bolumler b2 WHERE b2.liste_id = a.hedef_liste_id ORDER BY b2.sira, b2.id LIMIT 1)) AS bolum_ad
             FROM asistan_sablonlari a
             LEFT JOIN listeler l ON l.id = a.hedef_liste_id
             LEFT JOIN bolumler b ON b.id = a.hedef_bolum_id
             WHERE $kosul
             ORDER BY (a.kullanici_id IS NULL) DESC, a.id"
        );
        $s->execute($degerler);
        return $s->fetchAll();
    }

    /** @return array<int, array> şablon id => soru nesneleri (sıraya göre) */
    private static function sorularIcin(array $sablonIdleri): array
    {
        if (!$sablonIdleri) {
            return [];
        }
        $yer = implode(',', array_fill(0, count($sablonIdleri), '?'));
        $s = Veritabani::baglan()->prepare(
            "SELECT q.id, q.sablon_id, q.sira, q.metin, q.eklenti_turu_id, q.zorunlu, q.bitis_sor, t.ad AS tur_ad, t.tip, t.ayarlar
             FROM asistan_sorulari q JOIN eklenti_turleri t ON t.id = q.eklenti_turu_id
             WHERE q.sablon_id IN ($yer) ORDER BY q.sablon_id, q.sira, q.id"
        );
        $s->execute(array_map('intval', $sablonIdleri));
        $sonuc = [];
        foreach ($s->fetchAll() as $q) {
            $sonuc[(int) $q['sablon_id']][] = [
                'id' => (int) $q['id'],
                'sira' => (int) $q['sira'],
                'metin' => $q['metin'],
                'eklenti_turu_id' => (int) $q['eklenti_turu_id'],
                'tur_ad' => $q['tur_ad'],
                'tip' => $q['tip'],
                'ayarlar' => $q['ayarlar'] === null ? new stdClass() : json_decode($q['ayarlar'], true),
                'zorunlu' => (int) $q['zorunlu'] === 1,
                'bitis_sor' => $q['tip'] === 'tarih' && (int) $q['bitis_sor'] === 1,   // yalnızca zaman sorusunda: bitiş de sorulur ve zorunludur
            ];
        }
        return $sonuc;
    }

    /** Ham satır + sorular → API nesnesi. */
    private static function nesne(array $s, array $sorular): array
    {
        $hedef = $s['liste_ad'] === null ? 'Görevlerim' : $s['liste_ad'] . ($s['bolum_ad'] !== null ? ' › ' . $s['bolum_ad'] : '');
        $periyodik = $s['tur'] === 'periyodik';
        return [
            'id' => (int) $s['id'],
            'ad' => $s['ad'],
            'tur' => $s['tur'],
            'hazir' => $s['kullanici_id'] === null,
            'kaynak_sablon_id' => $s['kaynak_sablon_id'] === null ? null : (int) $s['kaynak_sablon_id'],
            'kopya_id' => null,
            'baslik_kalibi' => $s['baslik_kalibi'],
            'baslik_kalibi_etkin' => self::etkinKalip($s['ad'], $s['tur'], $s['baslik_kalibi']),
            'hedef_liste_id' => $s['hedef_liste_id'] === null ? null : (int) $s['hedef_liste_id'],
            'hedef_bolum_id' => $s['hedef_bolum_id'] === null ? null : (int) $s['hedef_bolum_id'],
            'hedef_ad' => $hedef,
            'siklik' => $periyodik ? $s['siklik'] : null,
            'gun' => $periyodik && $s['gun'] !== null ? (int) $s['gun'] : null,
            'saat' => $periyodik && $s['saat'] !== null ? substr($s['saat'], 0, 5) : null,
            'siklik_metni' => $periyodik ? self::siklikMetni($s['siklik'], $s['gun'] === null ? null : (int) $s['gun'], $s['saat']) : null,
            'aktif' => $periyodik && $s['kullanici_id'] !== null && (int) $s['aktif'] === 1,   // hazır şablon kendisi çalışmaz; durumu kullanıcının kopyasından gelir
            'sonraki_calisma' => $periyodik && $s['kullanici_id'] !== null ? self::iso($s['sonraki_calisma']) : null,
            'soru_sayisi' => count($sorular),
            'sorular' => $sorular,
        ];
    }

    /** Boş kalıp: periyodikte "<şablon adı> · {tarih}"; not şablonunda kalıp yoktur (başlık kullanıcıdan istenir). */
    public static function etkinKalip(string $ad, string $tur, ?string $kalip): ?string
    {
        if ($kalip !== null && trim($kalip) !== '') {
            return $kalip;
        }
        return $tur === 'periyodik' ? str_replace(['{', '}'], '', $ad) . ' · {tarih}' : null;
    }

    /** API'deki ISO zamanı (UTC) kullanıcının saat diliminde "13 Ara 2026 20:00" yapar; boşsa null. */
    public static function sonrakiMetni(?string $iso, string $tz): ?string
    {
        return $iso === null ? null : EklentiBicim::zamanMetni(str_replace(['T', 'Z'], [' ', ''], $iso), $tz);
    }

    private static function iso(?string $utc): ?string
    {
        return $utc === null ? null : str_replace(' ', 'T', $utc) . 'Z';
    }

    /** "Pazar 20:00" / "Her gün 09:00". */
    public static function siklikMetni(?string $siklik, ?int $gun, ?string $saat): string
    {
        $saat = substr((string) $saat, 0, 5);
        return $siklik === 'haftalik' ? (self::GUNLER[$gun] ?? '') . ' ' . $saat : 'Her gün ' . $saat;
    }

    // ------------------------------------------------------------------
    // Yazma
    // ------------------------------------------------------------------

    /**
     * Yeni şablon. @param array $girdi ad, tur, baslik_kalibi?, hedef_liste_id?, hedef_bolum_id?, siklik?, gun?, saat?, aktif?,
     *                                    sorular [{metin, eklenti_turu_id, zorunlu?, bitis_sor?}]
     * @throws DogrulamaHatasi alanlar: ad, tur, baslik_kalibi, hedef_*, siklik, gun, saat, sorular, sorular.<i>.<alan>
     */
    public static function olustur(int $kullaniciId, string $tz, array $girdi): array
    {
        $t = self::dogrula($kullaniciId, $girdi, null);
        $id = Veritabani::islem(function () use ($kullaniciId, $tz, $t): int {
            self::sinirDoluysaReddet($kullaniciId);
            return self::ekle($kullaniciId, $tz, $t, null);
        });
        return self::bul($id, $kullaniciId);
    }

    /** Şablonu günceller (soruları yeniden yazar; soru id'leri değişir). Yoksa null; hazırsa 403. Tür değişmez. */
    public static function guncelle(int $id, int $kullaniciId, string $tz, array $girdi): ?array
    {
        $mevcut = self::bul($id, $kullaniciId);
        if ($mevcut === null) {
            return null;
        }
        if ($mevcut['hazir']) {
            throw new DogrulamaHatasi('Hazır şablonlar değiştirilemez. Kopyalayıp kendi şablonunuzu düzenleyin.', [], 403);
        }
        if (isset($girdi['tur']) && $girdi['tur'] !== $mevcut['tur']) {
            throw new DogrulamaHatasi('Şablonun türü sonradan değiştirilemez.', ['tur' => 'Tür sonradan değiştirilemez.']);
        }
        $girdi['tur'] = $mevcut['tur'];
        if (!array_key_exists('aktif', $girdi)) {
            $girdi['aktif'] = $mevcut['aktif'];   // gelmezse mevcut durum korunur
        }
        $t = self::dogrula($kullaniciId, $girdi, $mevcut['tur']);
        Veritabani::islem(function () use ($id, $kullaniciId, $tz, $t): void {
            $pdo = Veritabani::baglan();
            $kilit = $pdo->prepare('SELECT id FROM asistan_sablonlari WHERE id = ? AND kullanici_id = ? FOR UPDATE');
            $kilit->execute([$id, $kullaniciId]);
            if ($kilit->fetchColumn() === false) {
                throw new DogrulamaHatasi('Şablon bulunamadı.', [], 404);
            }
            $sonraki = self::sonrakiHesapla($t, $tz);
            $pdo->prepare(
                'UPDATE asistan_sablonlari SET ad = ?, baslik_kalibi = ?, hedef_liste_id = ?, hedef_bolum_id = ?, siklik = ?, gun = ?, saat = ?,
                        aktif = ?, sonraki_calisma = ? WHERE id = ? AND kullanici_id = ?'
            )->execute([$t['ad'], $t['baslik_kalibi'], $t['hedef_liste_id'], $t['hedef_bolum_id'], $t['siklik'], $t['gun'], $t['saat'],
                $t['aktif'], $sonraki, $id, $kullaniciId]);
            $pdo->prepare('DELETE FROM asistan_sorulari WHERE sablon_id = ?')->execute([$id]);
            self::sorulariEkle($id, $t['sorular']);
            if (!$t['aktif']) {
                AsistanBekleyen::sablonunBekleyenleriniKapat($id, $kullaniciId);
            }
        });
        return self::bul($id, $kullaniciId);
    }

    /** Kullanıcının kendi şablonunu siler. Yoksa false; hazırsa 403. Bekleyen kayıtları gider, bildirimler kalır. */
    public static function sil(int $id, int $kullaniciId): bool
    {
        $s = self::bul($id, $kullaniciId);
        if ($s === null) {
            return false;
        }
        if ($s['hazir']) {
            throw new DogrulamaHatasi('Hazır şablonlar silinemez.', [], 403);
        }
        Veritabani::islem(function () use ($id, $kullaniciId): void {
            Bildirim::sablonunSorulariniOkunduYap($kullaniciId, $id);
            Veritabani::baglan()->prepare('DELETE FROM asistan_sablonlari WHERE id = ? AND kullanici_id = ?')->execute([$id, $kullaniciId]);
        });
        return true;
    }

    /** Şablonun (hazır olabilir) kullanıcıya ait bağımsız kopyasını yapar; periyodikse kapalı başlar. Yoksa null. */
    public static function kopyala(int $id, int $kullaniciId, string $tz): ?array
    {
        $kaynak = self::bul($id, $kullaniciId);
        if ($kaynak === null) {
            return null;
        }
        $yeniId = Veritabani::islem(function () use ($kaynak, $kullaniciId, $tz): int {
            self::sinirDoluysaReddet($kullaniciId);
            $t = self::temizSatir($kaynak);
            $t['ad'] = mb_substr(mb_substr($kaynak['ad'], 0, self::AD_EN_COK - 8) . ' (kopya)', 0, self::AD_EN_COK);
            $t['aktif'] = 0;
            return self::ekle($kullaniciId, $tz, $t, null);
        });
        return self::bul($yeniId, $kullaniciId);
    }

    /**
     * Periyodik şablonu etkinleştirir. Hazırsa kullanıcıya özel kopya (kaynak_sablon_id) oluşturulur ya da var olan açılır.
     * Yanıt: kullanıcının çalışan şablonu (kopya ya da kendisi). Yoksa null; not şablonunda 422.
     */
    public static function etkinlestir(int $id, int $kullaniciId, string $tz): ?array
    {
        $s = self::bul($id, $kullaniciId);
        if ($s === null) {
            return null;
        }
        if ($s['tur'] !== 'periyodik') {
            throw new DogrulamaHatasi('Yalnızca periyodik şablonlar etkinleştirilir.', [], 422);
        }
        $hedefId = null;
        for ($deneme = 0; $deneme < 2 && $hedefId === null; $deneme++) {
            try {
                $hedefId = Veritabani::islem(function () use ($s, $kullaniciId, $tz): int {
                    $pdo = Veritabani::baglan();
                    $calisan = $s;
                    if ($s['hazir']) {
                        // Kullanıcı satırı kilitlenir: aynı hazır şablonu eşzamanlı etkinleştirenler sıraya girer, ikincisi kopyayı görür
                        $kilit = $pdo->prepare('SELECT id FROM kullanicilar WHERE id = ? FOR UPDATE');
                        $kilit->execute([$kullaniciId]);
                        $k = self::kopyasi($s['id'], $kullaniciId);
                        if ($k === null) {
                            self::sinirDoluysaReddet($kullaniciId);
                            $t = self::temizSatir($s);
                            $t['aktif'] = 1;
                            return self::ekle($kullaniciId, $tz, $t, $s['id']);
                        }
                        $calisan = $k;
                    }
                    $sonraki = self::sonrakiCalisma($calisan['siklik'], $calisan['gun'], $calisan['saat'], $tz, new DateTimeImmutable('now', new DateTimeZone('UTC')));
                    $pdo->prepare('UPDATE asistan_sablonlari SET aktif = 1, sonraki_calisma = ? WHERE id = ? AND kullanici_id = ?')
                        ->execute([$sonraki, $calisan['id'], $kullaniciId]);
                    return $calisan['id'];
                });
            } catch (PDOException $h) {
                // UNIQUE(kullanici_id, kaynak_sablon_id): başka istek kopyayı az önce oluşturdu; ikinci turda var olan kopya açılır
                if (($h->errorInfo[1] ?? 0) !== 1062 || $deneme === 1) {
                    throw $h;
                }
            }
        }
        return self::bul($hedefId, $kullaniciId);
    }

    /** Periyodik şablonu kapatır (hazırsa kullanıcının kopyasını). Bekleyen soru "kaçırıldı" olur. Yanıt: çalışan şablon; yoksa null. */
    public static function kapat(int $id, int $kullaniciId): ?array
    {
        $s = self::bul($id, $kullaniciId);
        if ($s === null) {
            return null;
        }
        $calisan = $s['hazir'] ? self::kopyasi($s['id'], $kullaniciId) : $s;
        if ($calisan === null) {
            return $s;   // hazır ve hiç etkinleştirilmemiş: zaten kapalı
        }
        Veritabani::islem(function () use ($calisan, $kullaniciId): void {
            Veritabani::baglan()->prepare('UPDATE asistan_sablonlari SET aktif = 0, sonraki_calisma = NULL WHERE id = ? AND kullanici_id = ?')
                ->execute([$calisan['id'], $kullaniciId]);
            AsistanBekleyen::sablonunBekleyenleriniKapat($calisan['id'], $kullaniciId);
        });
        return self::bul($calisan['id'], $kullaniciId);
    }

    /** Kullanıcının saat dilimi değişince etkin periyodik şablonların sonraki çalışma zamanı yeni dilime göre yeniden hesaplanır. */
    public static function kullaniciyiYenile(int $kullaniciId, string $tz): void
    {
        $pdo = Veritabani::baglan();
        $s = $pdo->prepare("SELECT id, siklik, gun, saat FROM asistan_sablonlari WHERE kullanici_id = ? AND tur = 'periyodik' AND aktif = 1");
        $s->execute([$kullaniciId]);
        $simdi = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        foreach ($s->fetchAll() as $a) {
            $pdo->prepare('UPDATE asistan_sablonlari SET sonraki_calisma = ? WHERE id = ?')
                ->execute([self::sonrakiCalisma($a['siklik'], $a['gun'] === null ? null : (int) $a['gun'], substr($a['saat'], 0, 5), $tz, $simdi), $a['id']]);
        }
    }

    /**
     * $simdi'den SONRAKİ ilk çalışma anı (UTC 'Y-m-d H:i:s'): günlük her gün, haftalık $gun (1=Pzt … 7=Paz) günü,
     * $saat ("HH:MM") kullanıcının saat diliminde. Saat dilimi kaymaları (yaz saati) yerel duvar saatine göre işler.
     */
    public static function sonrakiCalisma(string $siklik, ?int $gun, string $saat, string $tz, DateTimeImmutable $simdi): string
    {
        $yerel = $simdi->setTimezone(new DateTimeZone($tz));
        [$sa, $dk] = array_map('intval', explode(':', substr($saat, 0, 5)));
        $aday = $yerel->setTime($sa, $dk, 0);
        for ($i = 0; $i < 9; $i++) {
            if ($aday > $yerel && ($siklik === 'gunluk' || (int) $aday->format('N') === $gun)) {
                break;
            }
            $aday = $aday->modify('+1 day')->setTime($sa, $dk, 0);
        }
        return $aday->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }

    // ------------------------------------------------------------------
    // Başlık kalıbı
    // ------------------------------------------------------------------

    /** Kalıptaki yer tutucu adları, sırasıyla ("{Ders} ödevi" → ["Ders"]). */
    public static function yerTutucular(string $kalip): array
    {
        preg_match_all('/\{([^{}]*)\}/u', $kalip, $e);
        return $e[1];
    }

    // ------------------------------------------------------------------
    // İç yardımcılar
    // ------------------------------------------------------------------

    /** Doğrulanmış şablonu ekler (soruları ile); id verir. Transaction içinde çağrılır. */
    private static function ekle(int $kullaniciId, string $tz, array $t, ?int $kaynakId): int
    {
        $pdo = Veritabani::baglan();
        $pdo->prepare(
            'INSERT INTO asistan_sablonlari (kullanici_id, kaynak_sablon_id, ad, tur, baslik_kalibi, hedef_liste_id, hedef_bolum_id, siklik, gun, saat, aktif, sonraki_calisma)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([$kullaniciId, $kaynakId, $t['ad'], $t['tur'], $t['baslik_kalibi'], $t['hedef_liste_id'], $t['hedef_bolum_id'],
            $t['siklik'], $t['gun'], $t['saat'], $t['aktif'], self::sonrakiHesapla($t, $tz)]);
        $id = (int) $pdo->lastInsertId();
        self::sorulariEkle($id, $t['sorular']);
        return $id;
    }

    private static function sorulariEkle(int $sablonId, array $sorular): void
    {
        $ekle = Veritabani::baglan()->prepare(
            'INSERT INTO asistan_sorulari (sablon_id, sira, metin, eklenti_turu_id, zorunlu, bitis_sor) VALUES (?, ?, ?, ?, ?, ?)'
        );
        foreach (array_values($sorular) as $i => $q) {
            $ekle->execute([$sablonId, $i + 1, $q['metin'], $q['eklenti_turu_id'], $q['zorunlu'] ? 1 : 0, !empty($q['bitis_sor']) ? 1 : 0]);
        }
    }

    /** Etkin periyodik şablonun sonraki çalışması; diğerlerinde NULL. */
    private static function sonrakiHesapla(array $t, string $tz): ?string
    {
        if ($t['tur'] !== 'periyodik' || !$t['aktif']) {
            return null;
        }
        return self::sonrakiCalisma($t['siklik'], $t['gun'], $t['saat'], $tz, new DateTimeImmutable('now', new DateTimeZone('UTC')));
    }

    /** nesne() çıktısından ekle()'nin istediği düz diziye. */
    private static function temizSatir(array $n): array
    {
        return [
            'ad' => $n['ad'], 'tur' => $n['tur'], 'baslik_kalibi' => $n['baslik_kalibi'],
            'hedef_liste_id' => $n['hedef_liste_id'], 'hedef_bolum_id' => $n['hedef_bolum_id'],
            'siklik' => $n['siklik'], 'gun' => $n['gun'], 'saat' => $n['saat'] === null ? null : $n['saat'] . ':00',
            'aktif' => $n['aktif'] ? 1 : 0,
            'sorular' => array_map(fn(array $q) => [
                'metin' => $q['metin'], 'eklenti_turu_id' => $q['eklenti_turu_id'], 'zorunlu' => $q['zorunlu'], 'bitis_sor' => $q['bitis_sor'],
            ], $n['sorular']),
        ];
    }

    private static function sinirDoluysaReddet(int $kullaniciId): void
    {
        // Eşzamanlı istekler sınırı aşmasın / aynı kopya iki kez oluşmasın: kullanıcı satırı kilitlenir (transaction içinde çağrılır)
        $kilit = Veritabani::baglan()->prepare('SELECT id FROM kullanicilar WHERE id = ? FOR UPDATE');
        $kilit->execute([$kullaniciId]);
        $s = Veritabani::baglan()->prepare('SELECT COUNT(*) FROM asistan_sablonlari WHERE kullanici_id = ?');
        $s->execute([$kullaniciId]);
        if ((int) $s->fetchColumn() >= self::SABLON_EN_COK) {
            throw new DogrulamaHatasi('En çok ' . self::SABLON_EN_COK . ' şablonunuz olabilir.', [], 422);
        }
    }

    /**
     * Girdiyi doğrular ve temiz diziye çevirir; hatalar tek yanıtta, alan alan bildirilir.
     * @param ?string $sabitTur güncellemede mevcut tür
     */
    private static function dogrula(int $kullaniciId, array $g, ?string $sabitTur): array
    {
        $h = [];
        $metinMi = fn($d) => is_string($d);

        $ad = $metinMi($g['ad'] ?? null) ? trim((string) preg_replace('/[\p{Cc}\p{Cs}\p{Zl}\p{Zp}]+/u', ' ', $g['ad'])) : '';
        if ($ad === '') {
            $h['ad'] = 'Şablona bir ad verin.';
        } elseif (mb_strlen($ad) > self::AD_EN_COK) {
            $h['ad'] = 'Ad en çok ' . self::AD_EN_COK . ' karakter olabilir.';
        }

        $tur = $g['tur'] ?? $sabitTur;
        if (!in_array($tur, ['not', 'periyodik'], true)) {
            $h['tur'] = 'Şablon türünü seçin.';
            $tur = 'not';
        }

        // Sorular
        $sorular = [];
        $ham = $g['sorular'] ?? null;
        if (!is_array($ham) || count($ham) < self::SORU_EN_AZ || count($ham) > self::SORU_EN_COK) {
            $h['sorular'] = 'En az ' . self::SORU_EN_AZ . ', en çok ' . self::SORU_EN_COK . ' soru olmalı.';
            $ham = is_array($ham) ? array_slice($ham, 0, self::SORU_EN_COK) : [];
        }
        $tarihSayisi = 0;   // şablonda en çok bir zaman sorusu
        $turAdlari = [];   // kalıpta kullanılabilecek tür adı => tip
        foreach (array_values($ham) as $i => $q) {
            $q = is_array($q) ? $q : [];
            $metin = $metinMi($q['metin'] ?? null) ? trim((string) preg_replace('/[\p{Cc}\p{Cs}\p{Zl}\p{Zp}]+/u', ' ', $q['metin'])) : '';
            if ($metin === '') {
                $h["sorular.$i.metin"] = 'Soru metni boş olamaz.';
            } elseif (mb_strlen($metin) > self::SORU_METIN_EN_COK) {
                $h["sorular.$i.metin"] = 'Soru en çok ' . self::SORU_METIN_EN_COK . ' karakter olabilir.';
            }
            $turId = $q['eklenti_turu_id'] ?? null;
            $t = is_int($turId) ? EklentiTuru::erisilebilir($turId, $kullaniciId) : null;
            if ($t === null) {
                $h["sorular.$i.eklenti_turu_id"] = 'Bir eklenti türü seçin.';
            } else {
                $turAdlari[$t['ad']] = $t['tip'];
                $tarihSayisi += $t['tip'] === 'tarih' ? 1 : 0;
            }
            $sorular[] = [
                'metin' => $metin, 'eklenti_turu_id' => $t === null ? 0 : (int) $t['id'],
                'zorunlu' => ($q['zorunlu'] ?? true) !== false,
                'bitis_sor' => $t !== null && $t['tip'] === 'tarih' && ($q['bitis_sor'] ?? false) === true,   // zaman dışı türde sessizce 0
            ];
        }
        if ($tarihSayisi > 1) {
            $h['sorular'] = 'Bir şablonda en çok bir zaman sorusu olabilir.';
        }

        // Başlık kalıbı
        $kalip = $g['baslik_kalibi'] ?? null;
        if ($kalip !== null && !$metinMi($kalip)) {
            $h['baslik_kalibi'] = 'Geçersiz değer.';
            $kalip = null;
        }
        $kalip = $kalip === null ? null : trim((string) preg_replace('/[\p{Cc}\p{Cs}\p{Zl}\p{Zp}]+/u', ' ', $kalip));
        if ($kalip === '') {
            $kalip = null;
        }
        if ($kalip !== null) {
            if (mb_strlen($kalip) > self::KALIP_EN_COK) {
                $h['baslik_kalibi'] = 'Kalıp en çok ' . self::KALIP_EN_COK . ' karakter olabilir.';
            } else {
                $hata = self::kalibiDenetle($kalip, $turAdlari);
                if ($hata !== null) {
                    $h['baslik_kalibi'] = $hata;
                }
            }
        }

        // Hedef liste / bölüm (boş = kullanıcının "Görevlerim" (sistem) listesi)
        $kimlik = fn($d) => $d === null || $d === '' ? null : (is_int($d) && $d > 0 ? $d : 0);
        $listeId = $kimlik($g['hedef_liste_id'] ?? null);
        $bolumId = $kimlik($g['hedef_bolum_id'] ?? null);
        if ($listeId === 0 || $bolumId === 0) {
            $h['hedef_liste_id'] = 'Geçersiz liste ya da bölüm.';
            $listeId = $bolumId = null;
        } elseif ($bolumId !== null) {
            $gercek = Liste::bolumunListesi($kullaniciId, $bolumId);
            if ($gercek === 0 || ($listeId !== null && $listeId !== $gercek)) {
                $h['hedef_bolum_id'] = 'Bölüm bulunamadı.';
            }
            $listeId = $gercek ?: null;
        } elseif ($listeId !== null && !Liste::kullanicininMi($listeId, $kullaniciId)) {
            $h['hedef_liste_id'] = 'Liste bulunamadı.';
        }

        // Periyodik: sıklık + gün + saat
        $siklik = $gun = $saat = null;
        if ($tur === 'periyodik') {
            $siklik = $g['siklik'] ?? null;
            if (!in_array($siklik, ['gunluk', 'haftalik'], true)) {
                $h['siklik'] = 'Günlük ya da haftalık seçin.';
            } elseif ($siklik === 'haftalik') {
                $gun = $g['gun'] ?? null;
                if (!is_int($gun) || $gun < 1 || $gun > 7) {
                    $h['gun'] = 'Bir gün seçin.';
                }
            }
            $saat = $g['saat'] ?? null;
            if (!is_string($saat) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $saat)) {
                $h['saat'] = 'Saat SS:DD biçiminde olmalı.';
            } else {
                $saat .= ':00';
            }
        }

        if ($h) {
            throw new DogrulamaHatasi('Şablon kaydedilemedi. İşaretli alanları düzeltin.', $h, 422);
        }
        return [
            'ad' => $ad, 'tur' => $tur, 'baslik_kalibi' => $kalip, 'hedef_liste_id' => $listeId, 'hedef_bolum_id' => $bolumId,
            'siklik' => $siklik, 'gun' => $gun, 'saat' => $saat,
            'aktif' => $tur === 'periyodik' ? (($g['aktif'] ?? false) === true ? 1 : 0) : 1,
            'sorular' => $sorular,
        ];
    }

    /** Kalıptaki yer tutucular geçerli mi? Hata metni ya da null. */
    private static function kalibiDenetle(string $kalip, array $turAdlari): ?string
    {
        $gecerli = array_keys($turAdlari);
        $gecerli[] = 'tarih';
        $liste = implode(', ', array_map(fn($a) => '{' . $a . '}', array_unique($gecerli)));
        foreach (self::yerTutucular($kalip) as $ad) {
            if ($ad !== 'tarih' && !isset($turAdlari[$ad])) {
                return 'Kalıptaki {' . $ad . '} geçersiz. Kullanılabilir yer tutucular: ' . $liste . '.';
            }
            if (($turAdlari[$ad] ?? null) === 'dosya') {
                return 'Dosya türündeki {' . $ad . '} başlıkta kullanılamaz.';
            }
        }
        if (preg_match('/[{}]/u', (string) preg_replace('/\{[^{}]*\}/u', '', $kalip))) {
            return 'Süslü parantezler eşleşmiyor. Yer tutucu {Ders} biçiminde yazılır.';
        }
        return null;
    }
}
