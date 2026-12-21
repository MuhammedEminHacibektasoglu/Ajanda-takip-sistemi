<?php
// Not bazında hatırlatıcılar: ana tarihten X dakika önce. Her sorgu kullanici_id ile süzülür.
//
// tetik_utc hesaplanıp saklanır (cron yalnızca tetik_utc <= şimdi diye bakar):
//   - saatli ana tarih: deger_tarih zaten UTC; tetik = ana tarih - once_dakika
//   - saatsiz ana tarih (tüm gün): "tam zamanında" = o gün kullanıcının saat diliminde 09:00 (config bildirim.saatsiz_saat);
//     tetik bu yerel anın UTC karşılığı - once_dakika (belgeler/mimari-api.md §5b: saatsiz tarih dönüşümsüz saklanır, burada kaymaz)
// Ana tarih ya da saat dilimi değişince yenile() çağrılır: tetik yeniden hesaplanır; değiştiyse gonderildi sıfırlanır
// (yeni tetik zaten geçmişteyse hiç tetiklenmesin diye gonderildi = 1 yapılır).
// Saatsiz ana tarihte yalnızca gün bazlı seçenekler geçerlidir (GUN_SECENEKLERI: o gün 09:00, 1 gün, 2 gün, 1 hafta önce);
// gün farkı kullanıcının YEREL takvim gününe göre alınır (DST gününde saat kaymaz). Saatliden saatsize dönen notta
// dakika bazlı seçenekler en yakın gün seçeneğine çevrilir (yenile). Ana tarihi kalmayan notun hatırlatıcıları silinir.
// Geç kalma: asıl an (notun ana tarih anı; saatsizde yerel günün sonu) şimdi - 15 dk'dan eskiyse bildirimsiz kapanır;
// 24 saatlik pencere yalnızca 1 gün ve daha uzun "önce" seçeneklerinde ayrıca geçerlidir.
// Tamamlanan ya da çöpteki notun hatırlatıcısı tetiklenmez (vadesiGelenleriIsle).

class Hatirlatici
{
    /** İzin verilen "ne kadar önce" değerleri (dakika): tam zamanında, 5 dk, 15 dk, 30 dk, 1 sa, 1 gün, 2 gün, 1 hafta. */
    public const SECENEKLER = [0, 5, 15, 30, 60, 1440, 2880, 10080];
    public const EN_COK = 3;
    /** Saatsiz ana tarihte geçerli seçenekler (dakika): o gün, 1 gün, 2 gün, 1 hafta önce. */
    public const GUN_SECENEKLERI = [0, 1440, 2880, 10080];
    /** Tetik, 1 gün ve daha uzun seçeneklerde bundan fazla gecikmişse bildirim üretmeden kapatılır (cron uzun süre çalışmadıysa). */
    public const GEC_KALMA_SAAT = 24;
    /** Asıl an (ana tarih anı) bundan fazla geçmişse hatırlatıcı bildirim üretmeden kapatılır (etkinlikten sonra "30 dk sonra" denmez). */
    public const ASIL_AN_TOLERANS_DK = 15;

    /** Saatsiz ana tarihte "tam zamanında" hatırlatıcının yerel saati ("HH:MM"). */
    public static function saatsizSaat(): string
    {
        $s = Yapilandirma::al('bildirim.saatsiz_saat', '09:00');
        return is_string($s) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $s) ? $s : '09:00';
    }

    /**
     * Notların hatırlatıcıları: notId => [once_dakika, …] (küçükten büyüğe).
     * @param int[] $notIdleri
     */
    public static function notlarIcin(array $notIdleri, int $kullaniciId): array
    {
        $sonuc = array_fill_keys($notIdleri, []);
        if (!$notIdleri) {
            return $sonuc;
        }
        $yer = implode(',', array_fill(0, count($notIdleri), '?')); // yalnızca '?' sayısı üretilir
        $s = Veritabani::baglan()->prepare(
            "SELECT not_id, once_dakika FROM hatirlaticilar WHERE kullanici_id = ? AND not_id IN ($yer) ORDER BY not_id, once_dakika"
        );
        $s->execute(array_merge([$kullaniciId], array_values($notIdleri)));
        foreach ($s->fetchAll() as $satir) {
            $sonuc[(int) $satir['not_id']][] = (int) $satir['once_dakika'];
        }
        return $sonuc;
    }

    /**
     * Notun hatırlatıcı kümesini $onceDk listesine eşitler (olmayanlar silinir, yeniler eklenir).
     * Not yoksa/kullanıcının değilse 404, çöpteyse 409, geçersiz değerde ya da ana tarihsiz notta 422 (DogrulamaHatasi).
     * @param mixed $onceDk dakika listesi
     */
    public static function kaydet(int $notId, int $kullaniciId, mixed $onceDk): void
    {
        $liste = self::dogrula($onceDk);
        Veritabani::islem(function () use ($notId, $kullaniciId, $liste): void {
            $pdo = Veritabani::baglan();
            $n = $pdo->prepare('SELECT silindi_at FROM notlar WHERE id = ? AND kullanici_id = ? FOR UPDATE');
            $n->execute([$notId, $kullaniciId]);
            $not = $n->fetch();
            if ($not === false) {
                throw new DogrulamaHatasi('Görev bulunamadı.', [], 404);
            }
            if ($not['silindi_at'] !== null) {
                throw new DogrulamaHatasi('Çöpteki görev düzenlenemez.', [], 409);
            }
            if ($liste && self::anaTarih($notId) === null) {
                throw new DogrulamaHatasi('Hatırlatıcı için önce göreve tarih ya da zaman aralığı ekleyin.', ['once_dk' => 'Önce tarih ya da zaman aralığı ekleyin.'], 422);
            }
            $mevcut = $pdo->prepare('SELECT id, once_dakika FROM hatirlaticilar WHERE not_id = ? AND kullanici_id = ?');
            $mevcut->execute([$notId, $kullaniciId]);
            $var = [];
            foreach ($mevcut->fetchAll() as $satir) {
                if (in_array((int) $satir['once_dakika'], $liste, true)) {
                    $var[] = (int) $satir['once_dakika'];
                } else {
                    $pdo->prepare('DELETE FROM hatirlaticilar WHERE id = ?')->execute([$satir['id']]);
                }
            }
            foreach (array_diff($liste, $var) as $dk) {
                // Tetik yenile() içinde hesaplanır; satır önce "gönderildi" olarak eklenir, yenile() geleceğe düşeni açar
                $pdo->prepare('INSERT INTO hatirlaticilar (kullanici_id, not_id, once_dakika, gonderildi) VALUES (?, ?, ?, 1)')
                    ->execute([$kullaniciId, $notId, $dk]);
            }
            self::yenile($notId, $kullaniciId);
        });
    }

    /**
     * Notun hatırlatıcılarının tetik zamanını ana tarihe göre yeniden hesaplar. Ana tarih değişen her yol çağırır
     * (NotEklentisi, EklentiTuru). Tetik değiştiyse gonderildi sıfırlanır; yeni tetik geçmişteyse 1 yapılır.
     * Ana tarih kalmadıysa notun hatırlatıcıları silinir. $tz verilmezse kullanıcının saat dilimi okunur.
     */
    public static function yenile(int $notId, int $kullaniciId, ?string $tz = null): void
    {
        $pdo = Veritabani::baglan();
        $s = $pdo->prepare('SELECT id, once_dakika, tetik_utc, gonderildi FROM hatirlaticilar WHERE not_id = ? AND kullanici_id = ?');
        $s->execute([$notId, $kullaniciId]);
        $satirlar = $s->fetchAll();
        if (!$satirlar) {
            return;
        }
        self::satirlariYenile($satirlar, self::anaTarih($notId), $tz ?? Kullanici::saatDilimi($kullaniciId), $notId, $kullaniciId);
    }

    /**
     * Kullanıcının tüm hatırlatıcılarını yeniden hesaplar (saat dilimi değişince). Tek sorguyla okunur, notlar id sırasıyla
     * FOR UPDATE kilitlenir, saat dilimi bir kez alınır; yalnızca tetiği değişen satırlar yazılır. Tek transaction.
     */
    public static function kullaniciyiYenile(int $kullaniciId, ?string $tz = null): void
    {
        Veritabani::islem(function () use ($kullaniciId, $tz): void {
            $pdo = Veritabani::baglan();
            $tz ??= Kullanici::saatDilimi($kullaniciId);
            // Etkilenen notlar kilitlenir: aynı anda ana tarih değişimi / hatırlatıcı kaydı sıraya girer
            $k = $pdo->prepare(
                'SELECT id FROM notlar WHERE kullanici_id = ? AND id IN (SELECT not_id FROM hatirlaticilar WHERE kullanici_id = ?) ORDER BY id FOR UPDATE'
            );
            $k->execute([$kullaniciId, $kullaniciId]);
            $k->fetchAll();
            $s = $pdo->prepare(
                'SELECT h.id, h.not_id, h.once_dakika, h.tetik_utc, h.gonderildi, e.deger_tarih, e.saat_var
                 FROM hatirlaticilar h LEFT JOIN not_eklentileri e ON e.not_id = h.not_id AND e.ana_tarih = 1
                 WHERE h.kullanici_id = ? ORDER BY h.not_id, h.once_dakika'
            );
            $s->execute([$kullaniciId]);
            $gruplar = [];
            $anaTarihler = [];
            foreach ($s->fetchAll() as $h) {
                $gruplar[(int) $h['not_id']][] = $h;
                $anaTarihler[(int) $h['not_id']] = $h['deger_tarih'] === null ? null : ['deger_tarih' => $h['deger_tarih'], 'saat_var' => $h['saat_var']];
            }
            foreach ($gruplar as $notId => $satirlar) {
                self::satirlariYenile($satirlar, $anaTarihler[$notId], $tz, $notId, $kullaniciId);
            }
        });
    }

    /**
     * Bir notun hatırlatıcı satırlarını verilen ana tarihe göre eşitler (yenile / kullaniciyiYenile ortak gövdesi).
     * @param array[] $satirlar {id, once_dakika, tetik_utc, gonderildi}
     * @param array|null $ana {deger_tarih, saat_var}; null: ana tarih yok, satırlar silinir
     */
    private static function satirlariYenile(array $satirlar, ?array $ana, string $tz, int $notId, int $kullaniciId): void
    {
        $pdo = Veritabani::baglan();
        if ($ana === null) {
            $pdo->prepare('DELETE FROM hatirlaticilar WHERE not_id = ? AND kullanici_id = ?')->execute([$notId, $kullaniciId]);
            return;
        }
        $saatsiz = (int) $ana['saat_var'] === 0;
        if ($saatsiz) {
            // Dakika bazlı seçenekleri en yakın gün seçeneğine çevir; çakışan (zaten var olan) seçenek tekrarlanmaz
            $var = [];
            foreach ($satirlar as $h) {
                $var[(int) $h['once_dakika']] = true;
            }
            foreach ($satirlar as $i => $h) {
                $once = (int) $h['once_dakika'];
                if (in_array($once, self::GUN_SECENEKLERI, true)) {
                    continue;
                }
                $hedef = self::enYakinGunSecenegi($once);
                if (isset($var[$hedef])) {
                    $pdo->prepare('DELETE FROM hatirlaticilar WHERE id = ?')->execute([$h['id']]);
                    unset($satirlar[$i]);
                } else {
                    $pdo->prepare('UPDATE hatirlaticilar SET once_dakika = ?, tetik_utc = NULL WHERE id = ?')->execute([$hedef, $h['id']]);
                    $satirlar[$i]['once_dakika'] = $hedef;
                    $satirlar[$i]['tetik_utc'] = null;
                    $var[$hedef] = true;
                }
            }
        }
        $simdi = gmdate('Y-m-d H:i:s');
        $yaz = $pdo->prepare('UPDATE hatirlaticilar SET tetik_utc = ?, gonderildi = ?, gonderilme = NULL WHERE id = ?');
        foreach ($satirlar as $h) {
            $tetik = self::tetikHesapla($ana, (int) $h['once_dakika'], $tz);
            if ($tetik === $h['tetik_utc']) {
                continue;
            }
            $yaz->execute([$tetik, $tetik > $simdi ? 0 : 1, $h['id']]);
        }
    }

    /** Dakika bazlı bir seçeneğin saatsiz not için en yakın karşılığı: günden kısa her şey "o gün". */
    private static function enYakinGunSecenegi(int $dk): int
    {
        $en = 0;
        foreach (self::GUN_SECENEKLERI as $g) {
            if (abs($g - $dk) < abs($en - $dk)) {
                $en = $g;
            }
        }
        return $en;
    }

    /** Hatırlatıcının "asıl an"ı: notun ana tarih anı (UTC). Saatsizde kullanıcının yerel gününün sonu (ertesi gün 00:00). */
    public static function asilAn(array $ana, string $tz): string
    {
        $utc = new DateTimeZone('UTC');
        if ((int) $ana['saat_var'] === 1) {
            return (new DateTimeImmutable($ana['deger_tarih'], $utc))->format('Y-m-d H:i:s');
        }
        return (new DateTimeImmutable(substr($ana['deger_tarih'], 0, 10) . ' 00:00:00', new DateTimeZone($tz)))
            ->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s');
    }

    /**
     * Ana tarihten $once dakika önceki an (UTC, 'Y-m-d H:i:s'). Saatsizde gün katı seçenekler yerel gün sayılır.
     * @param array $ana {deger_tarih, saat_var} (not_eklentileri satırı)
     */
    public static function tetikHesapla(array $ana, int $once, string $tz): string
    {
        $utc = new DateTimeZone('UTC');
        if ((int) $ana['saat_var'] === 1) {
            $an = new DateTimeImmutable($ana['deger_tarih'], $utc);
        } else {
            // Gün bazlı seçenekler yerel takvim gününe göre çıkarılır (DST gününde duvar saati kaymaz: hep 09:00)
            $yerel = new DateTimeImmutable(substr($ana['deger_tarih'], 0, 10) . ' ' . self::saatsizSaat() . ':00', new DateTimeZone($tz));
            if ($once > 0 && $once % 1440 === 0) {
                return $yerel->modify('-' . intdiv($once, 1440) . ' days')->setTimezone($utc)->format('Y-m-d H:i:s');
            }
            $an = $yerel->setTimezone($utc);
        }
        return $an->modify("-$once minutes")->format('Y-m-d H:i:s');
    }

    /**
     * Zamanı gelmiş hatırlatıcıları bildirime çevirir (cron). $simdi: şimdiki an (geliştirmede --simdi ile verilebilir).
     * Idempotent: gonderildi 0→1 geçişi tek bir çalıştırmaya yazılır (UPDATE ... WHERE gonderildi = 0 ve satır sayısı).
     * @return array{bildirim:int, kapatilan:int, atlanan:int, hata:int}
     */
    public static function vadesiGelenleriIsle(DateTimeImmutable $simdi): array
    {
        $utc = new DateTimeZone('UTC');
        $simdiUtc = $simdi->setTimezone($utc)->format('Y-m-d H:i:s');
        $gecSinir = $simdi->setTimezone($utc)->modify('-' . self::GEC_KALMA_SAAT . ' hours')->format('Y-m-d H:i:s');
        $asilSinir = $simdi->setTimezone($utc)->modify('-' . self::ASIL_AN_TOLERANS_DK . ' minutes')->format('Y-m-d H:i:s');
        $pdo = Veritabani::baglan();
        $s = $pdo->prepare(
            "SELECT h.id, h.kullanici_id, h.not_id, h.once_dakika, h.tetik_utc, n.baslik, n.tamamlandi_at, n.silindi_at,
                    e.deger_tarih, COALESCE(e.saat_var, 1) AS saat_var
             FROM hatirlaticilar h
             JOIN notlar n ON n.id = h.not_id
             JOIN kullanicilar k ON k.id = h.kullanici_id AND k.durum = 'aktif'
             LEFT JOIN not_eklentileri e ON e.not_id = n.id AND e.ana_tarih = 1
             WHERE h.gonderildi = 0 AND h.tetik_utc IS NOT NULL AND h.tetik_utc <= ?
             ORDER BY h.tetik_utc, h.id LIMIT 5000"
        );
        $s->execute([$simdiUtc]);
        $sonuc = ['bildirim' => 0, 'kapatilan' => 0, 'atlanan' => 0, 'hata' => 0];
        $saatDilimleri = [];
        foreach ($s->fetchAll() as $h) {
            try {
                $once = (int) $h['once_dakika'];
                $asil = $h['deger_tarih'] === null ? $h['tetik_utc'] : self::asilAn(
                    ['deger_tarih' => $h['deger_tarih'], 'saat_var' => $h['saat_var']],
                    $saatDilimleri[$h['kullanici_id']] ??= Kullanici::saatDilimi((int) $h['kullanici_id'])
                );
                // Etkinlik (asıl an) çoktan geçtiyse ya da 1 gün+ seçenekte tetik 24 saatten eskiyse bildirimsiz kapanır
                if ($asil < $asilSinir || ($once >= 1440 && $h['tetik_utc'] < $gecSinir)) {
                    $g = $pdo->prepare('UPDATE hatirlaticilar SET gonderildi = 1 WHERE id = ? AND gonderildi = 0 AND tetik_utc = ?');
                    $g->execute([$h['id'], $h['tetik_utc']]);
                    $sonuc['kapatilan'] += $g->rowCount();
                    continue;
                }
                if ($h['tamamlandi_at'] !== null || $h['silindi_at'] !== null) {
                    $sonuc['atlanan']++;   // tetiklenmez; asıl an (ya da 24 saat) geçince yukarıdaki dalla kapanır
                    continue;
                }
                $islendi = Veritabani::islem(function () use ($h, $simdiUtc, $once): bool {
                    // tetik_utc okunan değerle eşleşmezse (aynı anda yenile() değiştirdi) bu çalıştırma dokunmaz
                    $g = Veritabani::baglan()->prepare('UPDATE hatirlaticilar SET gonderildi = 1, gonderilme = ? WHERE id = ? AND gonderildi = 0 AND tetik_utc = ?');
                    $g->execute([$simdiUtc, $h['id'], $h['tetik_utc']]);
                    if ($g->rowCount() !== 1) {
                        return false;
                    }
                    Bildirim::olustur((int) $h['kullanici_id'], 'hatirlatici',
                        self::mesaj($h['baslik'], $once, (int) $h['saat_var'] === 0), (int) $h['not_id'], $simdiUtc);
                    return true;
                });
                $sonuc['bildirim'] += $islendi ? 1 : 0;
            } catch (Throwable $hata) {
                $sonuc['hata']++;
                Gunluk::yaz('hata', 'Hatırlatıcı ' . $h['id'] . ' işlenemedi: ' . $hata->getMessage(), 'cron.log');
            }
        }
        return $sonuc;
    }

    /** Seçenek adı (ayrıntı panelindeki onay kutuları): "Tam zamanında", "15 dk önce", "1 gün önce"; saatsizde 0: "O gün (09:00)". */
    public static function secenekAdi(int $dk, bool $saatsiz = false): string
    {
        return match (true) {
            $dk === 0 && $saatsiz => 'O gün (' . self::saatsizSaat() . ')',
            $dk === 0 => 'Tam zamanında',
            $dk === 60 => '1 sa önce',
            $dk === 1440 => '1 gün önce',
            $dk === 2880 => '2 gün önce',
            $dk === 10080 => '1 hafta önce',
            default => $dk . ' dk önce',
        };
    }

    /** Bildirim metni: “Başlık” 15 dakika sonra; saatsizde “Başlık” bugün / yarın / 2 gün sonra / 1 hafta sonra. 255'e sığar (başlık “…” ile kısalır). */
    public static function mesaj(string $baslik, int $once, bool $saatsiz): string
    {
        $ne = match (true) {
            $once === 0 => $saatsiz ? 'bugün' : 'şimdi',
            $once === 60 => '1 saat sonra',
            $once === 1440 => 'yarın',
            $once === 2880 => '2 gün sonra',
            $once === 10080 => '1 hafta sonra',
            default => $once . ' dakika sonra',
        };
        // “ ” + boşluk + $ne kadar yer ayrılır; başlık sığmazsa tırnağı bozmadan kısaltılır
        return '“' . Bildirim::kes($baslik, Bildirim::MESAJ_EN_COK - mb_strlen($ne) - 3) . '” ' . $ne;
    }

    /** İstek değerini doğrular: tekil, izinli değerlerden en çok EN_COK tane; küçükten büyüğe sıralı dizi. */
    private static function dogrula(mixed $girdi): array
    {
        if (!is_array($girdi) || !array_is_list($girdi)) {
            throw new DogrulamaHatasi('Hatırlatıcılar bir liste olmalı.', ['once_dk' => 'Geçersiz değer.'], 422);
        }
        foreach ($girdi as $d) {
            if (!is_int($d) || !in_array($d, self::SECENEKLER, true)) {
                throw new DogrulamaHatasi('Geçersiz hatırlatıcı süresi.', ['once_dk' => 'Geçersiz süre.'], 422);
            }
        }
        $liste = array_values(array_unique($girdi));
        if (count($liste) > self::EN_COK) {
            $m = 'Bir görevde en çok ' . self::EN_COK . ' hatırlatıcı olabilir.';
            throw new DogrulamaHatasi($m, ['once_dk' => $m], 422);
        }
        sort($liste);
        return $liste;
    }

    /** Notun ana tarih eklentisinin ham alanları ({deger_tarih, saat_var}); yoksa null. */
    private static function anaTarih(int $notId): ?array
    {
        $s = Veritabani::baglan()->prepare('SELECT deger_tarih, saat_var FROM not_eklentileri WHERE not_id = ? AND ana_tarih = 1');
        $s->execute([$notId]);
        return $s->fetch() ?: null;
    }
}
