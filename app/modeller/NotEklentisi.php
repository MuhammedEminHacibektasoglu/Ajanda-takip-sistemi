<?php
// Notların eklentileri. Değer doğrulama ve sütunlara yazma EklentiBicim'dedir; burada sahiplik,
// ana tarih kuralı ve dosya bağlama vardır.
//
// Zaman eklentisi kuralı (değişmez): bir görevde en çok BİR tarih-tipli eklenti (tek hazır tür "Zaman") olur ve o
// zaman eklentisidir (ana_tarih = 1 ile işaretlenir; UNIQUE(not_id, ana_tarih) tekliği veritabanında da zorlar).
//   - ana_tarih sütunu yalnızca 1 ya da NULL'dır (0 yazılmaz; bkz. sema.sql); tarih-tipli olmayan eklentide NULL'dır.

class NotEklentisi
{
    /** İstek gövdesinde `onayla: true` varsa çakışma denetimi atlanır (ApiDenetleyici::govde() ayarlar; istek başına bir kez). */
    public static bool $cakismaOnayli = false;

    public const IKINCI_ZAMAN = 'Bu görevde zaten bir zaman var.';

    /**
     * Kaydetmeden önce eklentiyi doğrular: tür kullanıcıya açık mı, değer geçerli mi, dosya kullanıcının mı.
     * @param array $girdi {tur_id, deger}
     * @return array {tur, sutunlar, yukleme_id}
     * @throws DogrulamaHatasi
     */
    public static function hazirla(int $kullaniciId, string $tz, array $girdi): array
    {
        $turId = $girdi['tur_id'] ?? null;
        $tur = is_int($turId) ? EklentiTuru::erisilebilir($turId, $kullaniciId) : null;
        if ($tur === null) {
            throw new DogrulamaHatasi('Eklenti türü bulunamadı.', [], 422);
        }
        $ayarlar = $tur['ayarlar'] === null ? [] : json_decode($tur['ayarlar'], true);
        $deger = $girdi['deger'] ?? null;
        $sutunlar = EklentiBicim::sutunlar($tur['tip'], $ayarlar, $deger, $tz);
        $yuklemeId = null;
        if ($tur['tip'] === 'dosya') {
            $yuklemeId = EklentiBicim::yuklemeId($deger);
            $yukleme = Yukleme::bul($yuklemeId, $kullaniciId);
            if ($yukleme === null) {
                throw new DogrulamaHatasi('Yüklenen dosya bulunamadı. Dosyayı yeniden yükleyin.');
            }
        }
        return ['tur' => $tur, 'sutunlar' => $sutunlar, 'yukleme_id' => $yuklemeId];
    }

    /**
     * Hazırlanmış eklentiyi ekler. Transaction içinde çağrılır (Not::olustur ya da ekle()).
     * @return int yeni eklentinin id'si
     */
    public static function ekleIci(int $notId, int $kullaniciId, array $hazir): int
    {
        $pdo = Veritabani::baglan();
        $sira = $pdo->prepare('SELECT COALESCE(MAX(sira), 0) + 1 FROM not_eklentileri WHERE not_id = ?');
        $sira->execute([$notId]);
        $s = $hazir['sutunlar'];
        $tarihMi = $hazir['tur']['tip'] === 'tarih';
        try {
            $pdo->prepare(
                'INSERT INTO not_eklentileri (kullanici_id, not_id, tur_id, deger_metin, deger_sayi, deger_tarih, deger_bitis, saat_var, guvence, ana_tarih, sira)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([$kullaniciId, $notId, $hazir['tur']['id'], $s['deger_metin'], $s['deger_sayi'], $s['deger_tarih'],
                $s['deger_bitis'], $s['saat_var'], $s['guvence'], $tarihMi ? 1 : null, (int) $sira->fetchColumn()]);
        } catch (PDOException $h) {
            if (($h->errorInfo[1] ?? 0) === 1062 && $tarihMi) {   // UNIQUE(not_id, ana_tarih): görevde zaten bir zaman eklentisi var
                throw new DogrulamaHatasi(self::IKINCI_ZAMAN, [], 422);
            }
            throw $h;
        }
        $id = (int) $pdo->lastInsertId();

        if ($hazir['yukleme_id'] !== null) {
            self::dosyaBagla($id, $kullaniciId, $hazir['yukleme_id']);
        }
        if ($tarihMi) {
            Hatirlatici::yenile($notId, $kullaniciId); // ana tarih değişti
        }
        return $id;
    }

    /**
     * Var olan nota eklenti ekler; yeni eklentinin id'sini verir.
     * Not yoksa ya da kullanıcının değilse 404, çöpteyse 409 (DogrulamaHatasi).
     */
    public static function ekle(int $notId, int $kullaniciId, string $tz, array $girdi): int
    {
        return Veritabani::islem(function () use ($notId, $kullaniciId, $tz, $girdi): int {
            Kota::kilitle($kullaniciId); // önce kullanıcı, sonra not: Not::olustur ile aynı kilit sırası
            self::notuKilitle($notId, $kullaniciId);
            // Doğrulama kilidin içinde: not çöpe atılırken ya da tür silinirken yarış kalmaz
            $hazir = self::hazirla($kullaniciId, $tz, $girdi);
            Kota::notEklentiDenetle($notId, 1);
            Kota::metinDenetle($kullaniciId, strlen((string) $hazir['sutunlar']['deger_metin']));
            self::cakismaDenetle($kullaniciId, $notId, $hazir['tur']['tip'], $hazir['sutunlar'], $tz);
            return self::ekleIci($notId, $kullaniciId, $hazir);
        });
    }

    /**
     * Eklentinin değerini günceller (tür değişmez); notun id'sini verir.
     * Eklenti yoksa 404, notu çöpteyse 409.
     */
    public static function guncelle(int $id, int $kullaniciId, string $tz, mixed $deger): int
    {
        $notId = self::notIdsi($id, $kullaniciId);
        $eskiDosyalar = [];
        Veritabani::islem(function () use ($id, $notId, $kullaniciId, $tz, $deger, &$eskiDosyalar): void {
            Kota::kilitle($kullaniciId);
            self::notuKilitle($notId, $kullaniciId);
            $eklenti = self::ham($id, $kullaniciId); // kilitten sonra yeniden okunur: bu arada silinmiş olabilir
            if ($eklenti === null) {
                throw new DogrulamaHatasi('Eklenti bulunamadı.', [], 404);
            }
            $ayarlar = $eklenti['ayarlar'] === null ? [] : json_decode($eklenti['ayarlar'], true);
            if ($eklenti['tip'] === 'tarih' && is_array($deger) && !array_key_exists('guvence', $deger)) {
                // Girdide yoksa mevcut etkinlik işareti korunur; bitiş kalkıyorsa o da kalkar (etkinliğin bitişi olmalı)
                $deger['guvence'] = (int) $eklenti['guvence'] === 1 && (!empty($deger['bitis_tarih']) || !empty($deger['bitis_saat']));
            }
            $s = EklentiBicim::sutunlar($eklenti['tip'], $ayarlar, $deger, $tz);
            Kota::metinDenetle($kullaniciId, strlen((string) $s['deger_metin']) - strlen((string) $eklenti['deger_metin']));
            self::cakismaDenetle($kullaniciId, $notId, $eklenti['tip'], $s, $tz);
            $yeniYuklemeId = null;
            if ($eklenti['tip'] === 'dosya') {
                $yeniYuklemeId = EklentiBicim::yuklemeId($deger);
                if ($yeniYuklemeId !== (int) $eklenti['yukleme_id'] && Yukleme::bul($yeniYuklemeId, $kullaniciId) === null) {
                    throw new DogrulamaHatasi('Yüklenen dosya bulunamadı. Dosyayı yeniden yükleyin.');
                }
            }
            Veritabani::baglan()->prepare(
                'UPDATE not_eklentileri SET deger_metin = ?, deger_sayi = ?, deger_tarih = ?, deger_bitis = ?, saat_var = ?, guvence = ?
                 WHERE id = ? AND kullanici_id = ?'
            )->execute([$s['deger_metin'], $s['deger_sayi'], $s['deger_tarih'], $s['deger_bitis'], $s['saat_var'], $s['guvence'], $id, $kullaniciId]);
            if ($eklenti['tip'] === 'tarih') {
                Hatirlatici::yenile($notId, $kullaniciId); // ana tarihin değeri değişmiş olabilir
            }
            if ($yeniYuklemeId !== null && $yeniYuklemeId !== (int) $eklenti['yukleme_id']) {
                $eskiDosyalar = Yukleme::eklentilerinSatirlariniSil([$id]); // eski dosya gider
                self::dosyaBagla($id, $kullaniciId, $yeniYuklemeId);
            }
        });
        Yukleme::dosyalariSil($eskiDosyalar);
        return $notId;
    }

    /**
     * Eklentiyi (ve dosyasını) siler. Notun id'sini verir.
     * Eklenti yoksa 404, notu çöpteyse 409. (Kalıcı silme Aşama 4'te ayrı yoldan yapılır.)
     */
    public static function sil(int $id, int $kullaniciId): int
    {
        $notId = self::notIdsi($id, $kullaniciId);
        $dosyalar = Veritabani::islem(function () use ($id, $notId, $kullaniciId): array {
            self::notuKilitle($notId, $kullaniciId);
            $eklenti = self::ham($id, $kullaniciId);
            if ($eklenti === null) {
                throw new DogrulamaHatasi('Eklenti bulunamadı.', [], 404);
            }
            $dosyalar = Yukleme::eklentilerinSatirlariniSil([$id]);
            Veritabani::baglan()->prepare('DELETE FROM not_eklentileri WHERE id = ? AND kullanici_id = ?')->execute([$id, $kullaniciId]);
            if ($eklenti['tip'] === 'tarih') {
                Hatirlatici::yenile($notId, $kullaniciId); // ana tarih gitti
            }
            return $dosyalar;
        });
        Yukleme::dosyalariSil($dosyalar);
        return $notId;
    }

    /**
     * Ana tarihi (ve varsa bitişini) aynı gün farkıyla kaydırır: yeni başlangıç günü $yeniGun ('Y-m-d'), saatler ve süre korunur
     * (erteleme). Notun ana tarihi yoksa 422, çöpteyse 409, yok/başkasınınsa 404.
     */
    public static function anaTarihiTasi(int $notId, int $kullaniciId, string $tz, string $yeniGun): void
    {
        $s = Veritabani::baglan()->prepare(
            'SELECT e.id, e.deger_tarih, e.deger_bitis, e.saat_var, e.guvence FROM not_eklentileri e
             JOIN notlar n ON n.id = e.not_id AND n.kullanici_id = e.kullanici_id
             WHERE e.not_id = ? AND e.kullanici_id = ? AND e.ana_tarih = 1'
        );
        $s->execute([$notId, $kullaniciId]);
        $ana = $s->fetch();
        if ($ana === false) {
            $var = Veritabani::baglan()->prepare('SELECT 1 FROM notlar WHERE id = ? AND kullanici_id = ?');
            $var->execute([$notId, $kullaniciId]);
            throw $var->fetchColumn() ? new DogrulamaHatasi('Görevde zaman yok.', [], 422) : new DogrulamaHatasi('Görev bulunamadı.', [], 404);
        }
        $d = EklentiBicim::deger('tarih', $ana, $tz);
        $fark = (new DateTimeImmutable($d['tarih'], new DateTimeZone('UTC')))->diff(new DateTimeImmutable($yeniGun, new DateTimeZone('UTC')));
        $gun = ($fark->invert ? '-' : '+') . $fark->days . ' days';
        $d['tarih'] = $yeniGun;
        if ($d['bitis_tarih'] !== null) {
            $d['bitis_tarih'] = (new DateTimeImmutable($d['bitis_tarih'], new DateTimeZone('UTC')))->modify($gun)->format('Y-m-d');
        }
        self::guncelle((int) $ana['id'], $kullaniciId, $tz, $d);
    }

    /**
     * Etkinlik çakışması (sütun adı: guvence). Yazılacak Zaman, aynı kullanıcının başka açık (tamamlanmamış, çöpte olmayan)
     * görevleriyle çakışıyorsa ve iki taraftan EN AZ BİRİ etkinlikse CakismaHatasi (409) atar. $notId 0 = henüz oluşmamış görev.
     * Yazmadan önce, kullanıcı satırı kilitliyken çağrılır. Uç uca değmek çakışma değildir; bitişsiz saatli görev bir andır.
     * Saatsiz etkinlik yalnızca başka etkinliklerle karşılaştırılır; saatsiz sıradan görev hiç denetlenmez (bütün gün uyarı olmasın).
     * Görevin kendisi tamamlanmışsa (takip kaydı dahil) denetlenmez. Bilinçli: çöpten geri alma ve yeniden açma da denetlenmez.
     * Saatli aralık UTC'dir; saatsiz aralık kullanıcının saat diliminde başlangıç günü 00:00'dan bitiş gününü izleyen 00:00'a sürer.
     * @throws CakismaHatasi
     */
    public static function cakismaDenetle(int $kullaniciId, int $notId, string $tip, array $sutunlar, string $tz): void
    {
        if (self::$cakismaOnayli || $tip !== 'tarih') {
            return;
        }
        $t = Veritabani::baglan()->prepare('SELECT tamamlandi_at IS NOT NULL FROM notlar WHERE id = ? AND kullanici_id = ?');
        $t->execute([$notId, $kullaniciId]);
        if ((int) $t->fetchColumn() === 1) {
            return;
        }
        $bulunan = self::cakismalar($kullaniciId, $notId, $sutunlar, $tz);
        if ($bulunan) {
            throw new CakismaHatasi(array_slice($bulunan, 0, 5), count($bulunan));
        }
    }

    /** Verilen Zaman'la çakışan görevler ($notId hariç): [{id, baslik, aralik}]. Kural: cakismaDenetle. */
    public static function cakismalar(int $kullaniciId, int $notId, array $sutunlar, string $tz): array
    {
        $etkinlik = (int) ($sutunlar['guvence'] ?? 0) === 1;
        $saatli = (int) ($sutunlar['saat_var'] ?? 0) === 1;
        if (!$etkinlik && !$saatli) {
            return [];
        }
        [$bas, $bit] = self::aralikSaniye($sutunlar, $tz);
        // Kaba süzgeç (SQL): saatsiz değerler yerel gün olarak saklandığından iki gün pay bırakılır; kesin karşılaştırma PHP'de
        $pay = 2 * 86400;
        $s = Veritabani::baglan()->prepare(
            'SELECT n.id AS not_id, n.baslik, e.deger_tarih, e.deger_bitis, e.saat_var, e.guvence
             FROM not_eklentileri e JOIN notlar n ON n.id = e.not_id AND n.kullanici_id = e.kullanici_id
             WHERE e.kullanici_id = ? AND e.ana_tarih = 1 AND n.id <> ?
               AND ((e.guvence = 1 AND (e.saat_var = 1 OR ? = 1)) OR (e.saat_var = 1 AND ? = 1))
               AND n.tamamlandi_at IS NULL AND n.silindi_at IS NULL
               AND e.deger_tarih < ? AND COALESCE(e.deger_bitis, e.deger_tarih) > ?
             ORDER BY e.deger_tarih, n.id'
        );
        $s->execute([$kullaniciId, $notId, (int) $etkinlik, (int) ($etkinlik && $saatli),
            gmdate('Y-m-d H:i:s', $bit + $pay), gmdate('Y-m-d H:i:s', $bas - $pay)]);
        $bulunan = [];
        foreach ($s->fetchAll() as $satir) {
            [$b, $e] = self::aralikSaniye($satir, $tz);
            if ($bas < $e && $b < $bit) {
                $bulunan[] = ['id' => (int) $satir['not_id'], 'baslik' => $satir['baslik'],
                    'aralik' => EklentiBicim::gosterim('tarih', EklentiBicim::deger('tarih', $satir, $tz))];
            }
        }
        return $bulunan;
    }

    /**
     * Cron: bitişi geçmiş açık etkinlikleri, bitiş anıyla tamamlar (geçmiş ders gecikmiş iş değildir); süresiz tekrarın sıradakini oluşturur. Tamamlanan sayısını verir.
     */
    public static function gecenEtkinlikleriTamamla(DateTimeImmutable $simdi): int
    {
        $pdo = Veritabani::baglan();
        // Kaba süzgeç: saatsiz bitiş yerel gündür, saat dilimi için bir gün pay; kesin eleme PHP'de
        $s = $pdo->prepare(
            'SELECT e.id, e.not_id, e.kullanici_id, e.deger_tarih, e.deger_bitis, e.saat_var
             FROM not_eklentileri e JOIN notlar n ON n.id = e.not_id
             WHERE e.guvence = 1 AND e.ana_tarih = 1 AND n.tamamlandi_at IS NULL AND n.silindi_at IS NULL AND e.deger_bitis < ?'
        );
        $s->execute([$simdi->setTimezone(new DateTimeZone('UTC'))->modify('+1 day')->format('Y-m-d H:i:s')]);
        // Okuma ile yazma arasında zamanı değiştirilen ya da işareti kalkan etkinliğe dokunulmaz
        $yaz = $pdo->prepare(
            'UPDATE notlar n JOIN not_eklentileri e ON e.not_id = n.id SET n.tamamlandi_at = ?
             WHERE e.id = ? AND e.guvence = 1 AND e.saat_var = ? AND e.deger_bitis = ? AND n.tamamlandi_at IS NULL AND n.silindi_at IS NULL'
        );
        $dilimler = [];
        $sayi = 0;
        foreach ($s->fetchAll() as $e) {
            $tz = $dilimler[$e['kullanici_id']] ??= Kullanici::saatDilimi((int) $e['kullanici_id']);
            $bit = self::aralikSaniye($e, $tz)[1];
            if ($bit <= $simdi->getTimestamp()) {
                // Saatsizde gün sonu ertesi 00:00'dır; bir saniye geri alınır ki kendi gününde tamamlanmış görünsün
                $sayi += Veritabani::islem(function () use ($yaz, $e, $bit, $tz): int {
                    Kota::kilitle((int) $e['kullanici_id']);
                    $yaz->execute([gmdate('Y-m-d H:i:s', $bit - ((int) $e['saat_var'] === 1 ? 0 : 1)), $e['id'], $e['saat_var'], $e['deger_bitis']]);
                    $yazildi = $yaz->rowCount();
                    $ek = $yazildi ? Tekrar::siradaki((int) $e['not_id'], (int) $e['kullanici_id'], $tz) : [];
                    if (isset($ek['olusmadi'])) {
                        Gunluk::yaz('uyari', "Süresiz tekrarın sıradaki görevi oluşmadı (görev {$e['not_id']}): {$ek['olusmadi']}");
                    }
                    return $yazildi;
                });
            }
        }
        return $sayi;
    }

    /** Tarih sütunlarından [başlangıç, bitiş) UNIX saniyesi. Bitişsiz saatli değer bir saniyelik andır (aralığın başına denk gelse de içinde sayılır). */
    private static function aralikSaniye(array $s, string $tz): array
    {
        if ((int) $s['saat_var'] === 1) {
            $bas = (new DateTimeImmutable($s['deger_tarih'], new DateTimeZone('UTC')))->getTimestamp();
            return [$bas, max($bas + 1, $s['deger_bitis'] === null ? 0 : (new DateTimeImmutable($s['deger_bitis'], new DateTimeZone('UTC')))->getTimestamp())];
        }
        $yerel = new DateTimeZone($tz);
        $b = new DateTimeImmutable(substr($s['deger_tarih'], 0, 10), $yerel);
        $e = new DateTimeImmutable(substr($s['deger_bitis'] ?? $s['deger_tarih'], 0, 10), $yerel);
        return [$b->setTime(0, 0)->getTimestamp(), $e->setTime(0, 0)->modify('+1 day')->getTimestamp()];
    }

    /**
     * Notun satırını kilitler (aynı nota eş zamanlı eklenti işlemleri sıraya girer); islem() içinde çağrılır.
     * @throws DogrulamaHatasi not yok ya da kullanıcının değil: 404; çöpte: 409
     */
    private static function notuKilitle(int $notId, int $kullaniciId): void
    {
        $s = Veritabani::baglan()->prepare(
            'SELECT silindi_at FROM notlar WHERE id = ? AND kullanici_id = ? FOR UPDATE'
        );
        $s->execute([$notId, $kullaniciId]);
        $satir = $s->fetch();
        if ($satir === false) {
            throw new DogrulamaHatasi('Görev bulunamadı.', [], 404);
        }
        if ($satir['silindi_at'] !== null) {
            throw new DogrulamaHatasi('Çöpteki görev düzenlenemez.', [], 409);
        }
    }

    /** Eklentinin notunun id'si (kilitlenecek not için); eklenti kullanıcının değilse 404. */
    private static function notIdsi(int $eklentiId, int $kullaniciId): int
    {
        $s = Veritabani::baglan()->prepare('SELECT not_id FROM not_eklentileri WHERE id = ? AND kullanici_id = ?');
        $s->execute([$eklentiId, $kullaniciId]);
        $notId = $s->fetchColumn();
        if ($notId === false) {
            throw new DogrulamaHatasi('Eklenti bulunamadı.', [], 404);
        }
        return (int) $notId;
    }

    private static function dosyaBagla(int $eklentiId, int $kullaniciId, int $yuklemeId): void
    {
        $s = Veritabani::baglan()->prepare(
            'UPDATE yuklemeler SET not_eklentisi_id = ? WHERE id = ? AND kullanici_id = ? AND not_eklentisi_id IS NULL'
        );
        $s->execute([$eklentiId, $yuklemeId, $kullaniciId]);
        if ($s->rowCount() !== 1) {
            throw new DogrulamaHatasi('Bu dosya zaten başka bir eklentiye bağlı. Dosyayı yeniden yükleyin.');
        }
    }

    /** Eklentinin ham satırı + tür bilgisi + bağlı dosya (kullanıcıya ait değilse null). */
    private static function ham(int $id, int $kullaniciId): ?array
    {
        $s = Veritabani::baglan()->prepare(
            'SELECT e.*, t.tip, t.ayarlar, y.id AS yukleme_id FROM not_eklentileri e
             JOIN eklenti_turleri t ON t.id = e.tur_id
             LEFT JOIN yuklemeler y ON y.not_eklentisi_id = e.id
             WHERE e.id = ? AND e.kullanici_id = ?'
        );
        $s->execute([$id, $kullaniciId]);
        return $s->fetch() ?: null;
    }

    /**
     * Notların eklentilerini API nesneleri olarak verir: notId => [eklenti, …] (sıraya göre).
     * @param int[] $notIdleri
     * @param int|null $metinSiniri verilirse metin değerleri en çok bu kadar karakterle çekilir (özet/gelen kutusu yolları: uzun metnin
     *        tamamı belleğe yüklenmesin); null = tam metin (panel, not getir)
     */
    public static function notlarIcin(array $notIdleri, int $kullaniciId, string $tz, ?int $metinSiniri = null): array
    {
        if (!$notIdleri) {
            return [];
        }
        $yer = implode(',', array_fill(0, count($notIdleri), '?')); // yalnızca '?' sayısı üretilir
        // $metinSiniri tam sayıya çevrilir (sorguya yalnızca sayı girer); metin sütunu LEFT ile kısaltılır
        $sutunlar = $metinSiniri === null
            ? 'e.*'
            : 'e.id, e.kullanici_id, e.not_id, e.tur_id, LEFT(e.deger_metin, ' . max(1, $metinSiniri) . ') AS deger_metin, e.deger_sayi,
               e.deger_tarih, e.deger_bitis, e.saat_var, e.guvence, e.ana_tarih, e.sira';
        $s = Veritabani::baglan()->prepare(
            "SELECT $sutunlar, t.ad AS tur_ad, t.tip, t.ayarlar, y.id AS yukleme_id, y.orijinal_ad, y.boyut, y.mime
             FROM not_eklentileri e
             JOIN eklenti_turleri t ON t.id = e.tur_id
             LEFT JOIN yuklemeler y ON y.not_eklentisi_id = e.id
             WHERE e.kullanici_id = ? AND e.not_id IN ($yer)
             ORDER BY e.not_id, e.sira, e.id"
        );
        $s->execute(array_merge([$kullaniciId], array_values($notIdleri)));
        $sonuc = array_fill_keys($notIdleri, []);
        foreach ($s->fetchAll() as $satir) {
            $deger = EklentiBicim::deger($satir['tip'], $satir, $tz);
            $sonuc[(int) $satir['not_id']][] = [
                'id' => (int) $satir['id'],
                'not_id' => (int) $satir['not_id'],
                'tur_id' => (int) $satir['tur_id'],
                'tur_ad' => $satir['tur_ad'],
                'tip' => $satir['tip'],
                'ayarlar' => $satir['ayarlar'] === null ? new stdClass() : json_decode($satir['ayarlar'], true),
                'ana_tarih' => (int) $satir['ana_tarih'] === 1,
                'sira' => (int) $satir['sira'],
                'deger' => $deger,
                'gosterim' => EklentiBicim::gosterim($satir['tip'], $deger, $satir['ayarlar'] === null ? [] : json_decode($satir['ayarlar'], true)),
            ];
        }
        return $sonuc;
    }
}
