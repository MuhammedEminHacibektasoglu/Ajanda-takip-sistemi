<?php
// Notların eklentileri. Değer doğrulama ve sütunlara yazma EklentiBicim'dedir; burada sahiplik,
// ana tarih kuralı ve dosya bağlama vardır.
//
// Ana tarih kuralı (değişmez): notta en az bir tarih eklentisi varsa TAM BİR tanesi ana tarihtir.
//   - İlk tarih eklentisi kendiliğinden ana olur; sonradan eklenen, istenmedikçe ana olmaz.
//   - Ana tarih silinirse kalan ilk tarih eklentisi (sıra, id) ana olur.
//   - ana_tarih sütunu yalnızca 1 ya da NULL'dır (0 yazılmaz; bkz. sema.sql).

class NotEklentisi
{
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
        return ['tur' => $tur, 'sutunlar' => $sutunlar, 'yukleme_id' => $yuklemeId, 'ana_istek' => ($girdi['ana_tarih'] ?? false) === true];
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
        $pdo->prepare(
            'INSERT INTO not_eklentileri (kullanici_id, not_id, tur_id, deger_metin, deger_sayi, deger_tarih, deger_bitis, saat_var, ana_tarih, sira)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, NULL, ?)'
        )->execute([$kullaniciId, $notId, $hazir['tur']['id'], $s['deger_metin'], $s['deger_sayi'], $s['deger_tarih'],
            $s['deger_bitis'], $s['saat_var'], (int) $sira->fetchColumn()]);
        $id = (int) $pdo->lastInsertId();

        if ($hazir['yukleme_id'] !== null) {
            self::dosyaBagla($id, $kullaniciId, $hazir['yukleme_id']);
        }
        if ($hazir['tur']['tip'] === 'tarih') {
            if ($hazir['ana_istek']) {
                self::anaYap($notId, $id);
            } else {
                self::anaTarihiGarantile($notId);
            }
            Hatirlatici::yenile($notId, $kullaniciId); // ana tarih değişmiş olabilir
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
            if ($eklenti['tip'] === 'tarih') {
                // Tür sonradan saatsiz/bitişsiz yapılmış olsa da eklentide zaten olan saat ve bitiş korunabilir
                if ((int) $eklenti['saat_var'] === 1) {
                    $ayarlar['saat'] = true;
                }
                if ($eklenti['deger_bitis'] !== null) {
                    $ayarlar['bitis'] = true;
                }
            }
            $s = EklentiBicim::sutunlar($eklenti['tip'], $ayarlar, $deger, $tz);
            Kota::metinDenetle($kullaniciId, strlen((string) $s['deger_metin']) - strlen((string) $eklenti['deger_metin']));
            $yeniYuklemeId = null;
            if ($eklenti['tip'] === 'dosya') {
                $yeniYuklemeId = EklentiBicim::yuklemeId($deger);
                if ($yeniYuklemeId !== (int) $eklenti['yukleme_id'] && Yukleme::bul($yeniYuklemeId, $kullaniciId) === null) {
                    throw new DogrulamaHatasi('Yüklenen dosya bulunamadı. Dosyayı yeniden yükleyin.');
                }
            }
            Veritabani::baglan()->prepare(
                'UPDATE not_eklentileri SET deger_metin = ?, deger_sayi = ?, deger_tarih = ?, deger_bitis = ?, saat_var = ?
                 WHERE id = ? AND kullanici_id = ?'
            )->execute([$s['deger_metin'], $s['deger_sayi'], $s['deger_tarih'], $s['deger_bitis'], $s['saat_var'], $id, $kullaniciId]);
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
     * Eklentiyi (ve dosyasını) siler; ana tarihse yerine kalan ilk tarih geçer. Notun id'sini verir.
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
                self::anaTarihiGarantile($notId);
                Hatirlatici::yenile($notId, $kullaniciId); // ana tarih gitti ya da başka tarihe geçti
            }
            return $dosyalar;
        });
        Yukleme::dosyalariSil($dosyalar);
        return $notId;
    }

    /**
     * Ana tarihi değiştirir. Eklenti bu notun bir tarih eklentisi değilse false.
     * Not yoksa 404, çöpteyse 409.
     */
    public static function anaTarihSec(int $notId, int $kullaniciId, int $eklentiId): bool
    {
        return Veritabani::islem(function () use ($notId, $kullaniciId, $eklentiId): bool {
            self::notuKilitle($notId, $kullaniciId);
            $s = Veritabani::baglan()->prepare(
                "SELECT 1 FROM not_eklentileri e JOIN eklenti_turleri t ON t.id = e.tur_id
                 WHERE e.id = ? AND e.not_id = ? AND e.kullanici_id = ? AND t.tip = 'tarih'"
            );
            $s->execute([$eklentiId, $notId, $kullaniciId]);
            if (!$s->fetchColumn()) {
                return false;
            }
            self::anaYap($notId, $eklentiId);
            Hatirlatici::yenile($notId, $kullaniciId);
            return true;
        });
    }

    /**
     * Ana tarihi (ve varsa bitişini) aynı gün farkıyla kaydırır: yeni başlangıç günü $yeniGun ('Y-m-d'), saatler ve süre korunur
     * (erteleme). Notun ana tarihi yoksa 422, çöpteyse 409, yok/başkasınınsa 404.
     */
    public static function anaTarihiTasi(int $notId, int $kullaniciId, string $tz, string $yeniGun): void
    {
        $s = Veritabani::baglan()->prepare(
            'SELECT e.id, e.deger_tarih, e.deger_bitis, e.saat_var FROM not_eklentileri e
             JOIN notlar n ON n.id = e.not_id AND n.kullanici_id = e.kullanici_id
             WHERE e.not_id = ? AND e.kullanici_id = ? AND e.ana_tarih = 1'
        );
        $s->execute([$notId, $kullaniciId]);
        $ana = $s->fetch();
        if ($ana === false) {
            $var = Veritabani::baglan()->prepare('SELECT 1 FROM notlar WHERE id = ? AND kullanici_id = ?');
            $var->execute([$notId, $kullaniciId]);
            throw $var->fetchColumn() ? new DogrulamaHatasi('Görevin ana tarihi yok.', [], 422) : new DogrulamaHatasi('Görev bulunamadı.', [], 404);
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

    /** Notta tarih eklentisi var ama ana tarih yoksa, ilk tarih eklentisini ana yapar. */
    public static function anaTarihiGarantile(int $notId): void
    {
        $pdo = Veritabani::baglan();
        $s = $pdo->prepare(
            "SELECT e.id, e.ana_tarih FROM not_eklentileri e JOIN eklenti_turleri t ON t.id = e.tur_id
             WHERE e.not_id = ? AND t.tip = 'tarih' ORDER BY e.sira, e.id"
        );
        $s->execute([$notId]);
        $tarihler = $s->fetchAll();
        if (!$tarihler || in_array(1, array_map('intval', array_column($tarihler, 'ana_tarih')), true)) {
            return;
        }
        $pdo->prepare('UPDATE not_eklentileri SET ana_tarih = 1 WHERE id = ?')->execute([$tarihler[0]['id']]);
    }

    /** Önce diğerlerinin işareti kalkar, sonra bu işaretlenir (UNIQUE(not_id, ana_tarih) hiç çakışmaz). */
    private static function anaYap(int $notId, int $eklentiId): void
    {
        $pdo = Veritabani::baglan();
        $pdo->prepare('UPDATE not_eklentileri SET ana_tarih = NULL WHERE not_id = ? AND id <> ?')->execute([$notId, $eklentiId]);
        $pdo->prepare('UPDATE not_eklentileri SET ana_tarih = 1 WHERE id = ? AND not_id = ?')->execute([$eklentiId, $notId]);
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
               e.deger_tarih, e.deger_bitis, e.saat_var, e.ana_tarih, e.sira';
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
                'gosterim' => EklentiBicim::gosterim($satir['tip'], $deger),
            ];
        }
        return $sonuc;
    }
}
