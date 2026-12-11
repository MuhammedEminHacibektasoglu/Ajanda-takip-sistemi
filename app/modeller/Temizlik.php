<?php
// Cron (e) adımı: eskiyen kayıtların ve dosyaların temizliği. Her yöntem silinen sayıyı verir.
// Büyük tabloda uzun kilit tutmamak için parça parça (LIMIT) silinir; $bitis (microtime) aşılırsa durulur, kalan sonraki çalıştırmaya kalır.
// Sınır tarihleri $simdi'den (UTC) hesaplanır; veritabanı bağlantısı da UTC'dir (Veritabani::baglan).

class Temizlik
{
    public const PARCA = 2000;
    public const JETON_GUN = 7;
    public const DENEME_GUN = 30;
    public const YUKLEME_SAAT = 24;
    public const BEKLEYEN_GUN = 90;
    public const DOGRULANMAMIS_GUN = 7;
    public const DOGRULANMAMIS_PARCA = 100; // çalıştırma başına en çok silinecek hesap

    /** Hepsini çalıştırır: ad => silinen sayı. Her adım ayrı yakalanır; hatalı adım -1 verir. */
    public static function hepsi(DateTimeImmutable $simdi, float $bitis): array
    {
        $sonuc = [];
        foreach ([
            'jeton'     => fn() => self::jetonlar($simdi, $bitis),
            'deneme'    => fn() => self::girisDenemeleri($simdi, $bitis),
            'hiz'       => fn() => self::hizKayitlari($simdi, $bitis),
            'yukleme'   => fn() => self::bagsizYuklemeler($simdi, $bitis),
            'bekleyen'  => fn() => self::bekleyenler($simdi, $bitis),
            'oturum'    => fn() => self::oturumDosyalari($simdi),
            'hesap'     => fn() => self::dogrulanmamisHesaplar($simdi, $bitis),
        ] as $ad => $is) {
            try {
                $sonuc[$ad] = $is();
            } catch (Throwable $h) {
                $sonuc[$ad] = -1;
                Gunluk::yaz('hata', "Temizlik ($ad) başarısız: " . $h->getMessage(), 'cron.log');
            }
        }
        return $sonuc;
    }

    private static function sinir(DateTimeImmutable $simdi, string $kadar): string
    {
        return $simdi->setTimezone(new DateTimeZone('UTC'))->modify('-' . $kadar)->format('Y-m-d H:i:s');
    }

    /** Parça parça siler. $sorgu, tek '?' (sınır tarihi) içeren ve LIMIT içeren DELETE olmalıdır. */
    private static function parcaParcaSil(string $sorgu, string $sinir, float $bitis): int
    {
        $s = Veritabani::baglan()->prepare($sorgu);
        $toplam = 0;
        do {
            $s->execute([$sinir]);
            $n = $s->rowCount();
            $toplam += $n;
        } while ($n === self::PARCA && microtime(true) < $bitis);
        return $toplam;
    }

    /** Kullanılmış ya da süresi dolmuş ve 7 günden eski e-posta jetonları. */
    public static function jetonlar(DateTimeImmutable $simdi, float $bitis): int
    {
        $s = Veritabani::baglan()->prepare(
            'DELETE FROM eposta_jetonlari WHERE olusturma < ? AND (kullanildi = 1 OR son_gecerlilik < ?) LIMIT ' . self::PARCA
        );
        $sinir = self::sinir($simdi, self::JETON_GUN . ' days');
        $simdiStr = $simdi->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
        $toplam = 0;
        do {
            $s->execute([$sinir, $simdiStr]);
            $n = $s->rowCount();
            $toplam += $n;
        } while ($n === self::PARCA && microtime(true) < $bitis);
        return $toplam;
    }

    /** 30 günden eski başarısız giriş denemeleri (başarılı girişler yönetim paneli için ayrı sınırla tutulur). */
    public static function girisDenemeleri(DateTimeImmutable $simdi, float $bitis): int
    {
        return self::parcaParcaSil(
            'DELETE FROM giris_denemeleri WHERE basarili = 0 AND zaman < ? LIMIT ' . self::PARCA,
            self::sinir($simdi, self::DENEME_GUN . ' days'), $bitis
        );
    }

    /** 30 günden eski hız sınırı kayıtları (en uzun pencere 1 saattir; fazlası yalnızca inceleme payıdır). */
    public static function hizKayitlari(DateTimeImmutable $simdi, float $bitis): int
    {
        return self::parcaParcaSil(
            'DELETE FROM hiz_kayitlari WHERE zaman < ? LIMIT ' . self::PARCA,
            self::sinir($simdi, self::DENEME_GUN . ' days'), $bitis
        );
    }

    /**
     * 24 saatten eski, hiçbir eklentiye bağlanmamış yüklemeler: önce satır (commit), sonra dosya.
     * Satır silinirken "hâlâ bağsız" koşulu yeniden aranır; arada bağlanan dosyaya dokunulmaz.
     */
    public static function bagsizYuklemeler(DateTimeImmutable $simdi, float $bitis): int
    {
        $pdo = Veritabani::baglan();
        $sec = $pdo->prepare('SELECT id, depo_adi FROM yuklemeler WHERE not_eklentisi_id IS NULL AND olusturma < ? ORDER BY id LIMIT ' . self::PARCA);
        $sil = $pdo->prepare('DELETE FROM yuklemeler WHERE id = ? AND not_eklentisi_id IS NULL');
        $sinir = self::sinir($simdi, self::YUKLEME_SAAT . ' hours');
        $toplam = 0;
        do {
            $sec->execute([$sinir]);
            $satirlar = $sec->fetchAll();
            $silinenAdlar = [];
            foreach ($satirlar as $satir) {
                $sil->execute([(int) $satir['id']]);
                if ($sil->rowCount() === 1) {
                    $silinenAdlar[] = $satir['depo_adi'];
                }
            }
            Yukleme::dosyalariSil($silinenAdlar); // satırlar kalıcı (autocommit); dosya ondan sonra
            $toplam += count($silinenAdlar);
        } while (count($satirlar) === self::PARCA && $silinenAdlar && microtime(true) < $bitis);
        return $toplam;
    }

    /** 90 günden eski cevaplanmış, atlanmış ya da kaçırılmış periyodik soru kayıtları. */
    public static function bekleyenler(DateTimeImmutable $simdi, float $bitis): int
    {
        return self::parcaParcaSil(
            "DELETE FROM asistan_bekleyenler WHERE durum IN ('cevaplandi','atlandi','kacirildi') AND olusturma < ? LIMIT " . self::PARCA,
            self::sinir($simdi, self::BEKLEYEN_GUN . ' days'), $bitis
        );
    }

    /**
     * 7 günden eski, e-postası doğrulanmamış, rolü 'kullanici' olan hesapları siler (yönetici asla; çalıştırma başına en çok 100).
     * Silme tek çekirdekten (HesapSilme::sil) geçer: dosyalar ve bağlı kayıtlar da gider, denetim kaydına 'otomatik_sil' yazılır.
     * Her hesap kendi transaction'ında silinir; biri hata verirse öbürleri sürer. Hata sayısı günlüğe yazılır.
     */
    public static function dogrulanmamisHesaplar(DateTimeImmutable $simdi, float $bitis): int
    {
        $s = Veritabani::baglan()->prepare(
            "SELECT id FROM kullanicilar WHERE eposta_dogrulandi = 0 AND rol = 'kullanici' AND olusturma < ? ORDER BY id LIMIT " . self::DOGRULANMAMIS_PARCA
        );
        $sinir = self::sinir($simdi, self::DOGRULANMAMIS_GUN . ' days');
        $s->execute([$sinir]);
        $silinen = 0;
        foreach ($s->fetchAll(PDO::FETCH_COLUMN) as $id) {
            if (microtime(true) >= $bitis) {
                break;
            }
            try {
                $sonuc = HesapSilme::sil((int) $id, null, null, $sinir); // kilit altında koşulları yeniden denetler
                if (empty($sonuc['atlandi'])) {
                    $silinen++;
                }
            } catch (Throwable $h) {
                Gunluk::yaz('hata', "Doğrulanmamış hesap silinemedi (id $id): " . $h->getMessage(), 'cron.log');
            }
        }
        return $silinen;
    }

    /**
     * depo/oturumlar/ içinde oturum ömründen (Oturum::OMUR_SN) eski oturum dosyaları. Yalnızca "sess_" + onaltılık/harf-rakam adlı dosyalar;
     * dizindeki başka dosyalara (.gitkeep vb.) dokunulmaz. Dosya zamanı sunucu saatiyle karşılaştırılır ($simdi geliştirmede --simdi ile verilebilir).
     */
    public static function oturumDosyalari(DateTimeImmutable $simdi): int
    {
        $dizin = Yapilandirma::depo('oturumlar');
        if (!is_dir($dizin)) {
            return 0;
        }
        $sinir = $simdi->getTimestamp() - Oturum::OMUR_SN;
        $silinen = 0;
        foreach (new DirectoryIterator($dizin) as $d) {
            if (!$d->isFile() || $d->isLink() || !preg_match('/^sess_[A-Za-z0-9,-]{1,128}$/', $d->getFilename())) {
                continue;
            }
            if ($d->getMTime() < $sinir && @unlink($d->getPathname())) {
                $silinen++;
            }
        }
        return $silinen;
    }
}
