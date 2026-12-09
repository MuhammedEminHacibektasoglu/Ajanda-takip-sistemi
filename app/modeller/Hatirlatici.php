<?php
// Not bazında hatırlatıcılar: ana tarihten X dakika önce. Her sorgu kullanici_id ile süzülür.
//
// tetik_utc hesaplanıp saklanır (cron yalnızca tetik_utc <= şimdi diye bakar):
//   - saatli ana tarih: deger_tarih zaten UTC; tetik = ana tarih - once_dakika
//   - saatsiz ana tarih (tüm gün): "tam zamanında" = o gün kullanıcının saat diliminde 09:00 (config bildirim.saatsiz_saat);
//     tetik bu yerel anın UTC karşılığı - once_dakika (CLAUDE.md 5b: saatsiz tarih dönüşümsüz saklanır, burada kaymaz)
// Ana tarih ya da saat dilimi değişince yenile() çağrılır: tetik yeniden hesaplanır; değiştiyse gonderildi sıfırlanır
// (yeni tetik zaten geçmişteyse hiç tetiklenmesin diye gonderildi = 1 yapılır).
// Tamamlanan ya da çöpteki notun hatırlatıcısı tetiklenmez (vadesiGelenleriIsle).

class Hatirlatici
{
    /** İzin verilen "ne kadar önce" değerleri (dakika): tam zamanında, 5 dk, 15 dk, 30 dk, 1 sa, 1 gün, 2 gün, 1 hafta. */
    public const SECENEKLER = [0, 5, 15, 30, 60, 1440, 2880, 10080];
    public const EN_COK = 3;
    /** Bundan fazla geciken hatırlatıcı bildirim üretmeden kapatılır (cron uzun süre çalışmadıysa). */
    public const GEC_KALMA_SAAT = 24;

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
                throw new DogrulamaHatasi('Not bulunamadı.', [], 404);
            }
            if ($not['silindi_at'] !== null) {
                throw new DogrulamaHatasi('Çöpteki not düzenlenemez.', [], 409);
            }
            if ($liste && self::anaTarih($notId) === null) {
                throw new DogrulamaHatasi('Hatırlatıcı için önce notun ana tarihini ekleyin.', ['once_dk' => 'Önce ana tarih ekleyin.'], 422);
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
     * (NotEklentisi). Tetik değiştiyse gonderildi sıfırlanır; yeni tetik geçmişteyse 1 yapılır.
     */
    public static function yenile(int $notId, int $kullaniciId): void
    {
        $pdo = Veritabani::baglan();
        $s = $pdo->prepare('SELECT id, once_dakika, tetik_utc, gonderildi FROM hatirlaticilar WHERE not_id = ? AND kullanici_id = ?');
        $s->execute([$notId, $kullaniciId]);
        $satirlar = $s->fetchAll();
        if (!$satirlar) {
            return;
        }
        $ana = self::anaTarih($notId);
        $tz = Kullanici::saatDilimi($kullaniciId);
        $simdi = gmdate('Y-m-d H:i:s');
        foreach ($satirlar as $h) {
            $tetik = $ana === null ? null : self::tetikHesapla($ana, (int) $h['once_dakika'], $tz);
            if ($tetik === $h['tetik_utc']) {
                continue;
            }
            $gonderildi = $tetik !== null && $tetik > $simdi ? 0 : 1;
            $pdo->prepare('UPDATE hatirlaticilar SET tetik_utc = ?, gonderildi = ?, gonderilme = NULL WHERE id = ?')
                ->execute([$tetik, $gonderildi, $h['id']]);
        }
    }

    /** Kullanıcının tüm hatırlatıcılarını yeniden hesaplar (saat dilimi değişince). */
    public static function kullaniciyiYenile(int $kullaniciId): void
    {
        $s = Veritabani::baglan()->prepare('SELECT DISTINCT not_id FROM hatirlaticilar WHERE kullanici_id = ?');
        $s->execute([$kullaniciId]);
        foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $notId) {
            self::yenile((int) $notId, $kullaniciId);
        }
    }

    /**
     * Ana tarihten $once dakika önceki an (UTC, 'Y-m-d H:i:s').
     * @param array $ana {deger_tarih, saat_var} (not_eklentileri satırı)
     */
    public static function tetikHesapla(array $ana, int $once, string $tz): string
    {
        $utc = new DateTimeZone('UTC');
        if ((int) $ana['saat_var'] === 1) {
            $an = new DateTimeImmutable($ana['deger_tarih'], $utc);
        } else {
            $an = (new DateTimeImmutable(substr($ana['deger_tarih'], 0, 10) . ' ' . self::saatsizSaat() . ':00', new DateTimeZone($tz)))
                ->setTimezone($utc);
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
        $pdo = Veritabani::baglan();
        $s = $pdo->prepare(
            "SELECT h.id, h.kullanici_id, h.not_id, h.once_dakika, h.tetik_utc, n.baslik, n.tamamlandi_at, n.silindi_at,
                    COALESCE(e.saat_var, 1) AS saat_var
             FROM hatirlaticilar h
             JOIN notlar n ON n.id = h.not_id
             JOIN kullanicilar k ON k.id = h.kullanici_id AND k.durum = 'aktif'
             LEFT JOIN not_eklentileri e ON e.not_id = n.id AND e.ana_tarih = 1
             WHERE h.gonderildi = 0 AND h.tetik_utc IS NOT NULL AND h.tetik_utc <= ?
             ORDER BY h.tetik_utc, h.id LIMIT 5000"
        );
        $s->execute([$simdiUtc]);
        $sonuc = ['bildirim' => 0, 'kapatilan' => 0, 'atlanan' => 0, 'hata' => 0];
        foreach ($s->fetchAll() as $h) {
            try {
                if ($h['tetik_utc'] < $gecSinir) {
                    $g = $pdo->prepare('UPDATE hatirlaticilar SET gonderildi = 1 WHERE id = ? AND gonderildi = 0');
                    $g->execute([$h['id']]);
                    $sonuc['kapatilan'] += $g->rowCount();
                    continue;
                }
                if ($h['tamamlandi_at'] !== null || $h['silindi_at'] !== null) {
                    $sonuc['atlanan']++;   // tetiklenmez; 24 saat dolunca yukarıdaki dalla kapanır
                    continue;
                }
                $islendi = Veritabani::islem(function () use ($h, $simdiUtc): bool {
                    $g = Veritabani::baglan()->prepare('UPDATE hatirlaticilar SET gonderildi = 1, gonderilme = ? WHERE id = ? AND gonderildi = 0');
                    $g->execute([$simdiUtc, $h['id']]);
                    if ($g->rowCount() !== 1) {
                        return false;
                    }
                    Bildirim::olustur((int) $h['kullanici_id'], 'hatirlatici',
                        self::mesaj($h['baslik'], (int) $h['once_dakika'], (int) $h['saat_var'] === 0), (int) $h['not_id'], $simdiUtc);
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

    /** Seçenek adı (ayrıntı panelindeki onay kutuları): "Tam zamanında", "15 dk önce", "1 gün önce". */
    public static function secenekAdi(int $dk): string
    {
        return match (true) {
            $dk === 0 => 'Tam zamanında',
            $dk === 60 => '1 sa önce',
            $dk === 1440 => '1 gün önce',
            $dk === 2880 => '2 gün önce',
            $dk === 10080 => '1 hafta önce',
            default => $dk . ' dk önce',
        };
    }

    /** Bildirim metni: “Başlık” 15 dakika sonra. */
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
        return '“' . $baslik . '” ' . $ne;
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
            $m = 'Bir notta en çok ' . self::EN_COK . ' hatırlatıcı olabilir.';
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
