-- Günlük Ajanda Takip Sistemi — veritabanı şeması (MySQL 5.7+ / MariaDB 10.4+)
-- Boş bir veritabanına kurulur:  mariadb -u KULLANICI -p VERITABANI < veritabani/sema.sql
-- Kurallar: InnoDB, utf8mb4_unicode_ci, tüm zaman damgaları UTC (DATETIME).
-- Yeni tablo/sütun: veritabani/gocler/NNN-ad.sql ekle ve bu dosyayı da güncelle.

SET NAMES utf8mb4;
SET time_zone = '+00:00';
SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------------
-- Hesaplar
-- ---------------------------------------------------------------------------
CREATE TABLE kullanicilar (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    eposta             VARCHAR(190) NOT NULL,
    sifre_hash         VARCHAR(255) NOT NULL,
    ad                 VARCHAR(80)  NOT NULL DEFAULT '',
    rol                ENUM('kullanici','yonetici') NOT NULL DEFAULT 'kullanici',
    site_sahibi        TINYINT(1)   NOT NULL DEFAULT 0,   -- 1: öbür yöneticiler bu hesaba dokunamaz; yalnızca yonetici-yap.php --sahip verir
    durum              ENUM('aktif','askida')       NOT NULL DEFAULT 'aktif',
    eposta_dogrulandi  TINYINT(1)   NOT NULL DEFAULT 0,
    saat_dilimi        VARCHAR(64)  NOT NULL DEFAULT 'Europe/Istanbul',
    oturum_surumu      INT UNSIGNED NOT NULL DEFAULT 1,   -- şifre değişince/"diğer oturumlardan çık"ta artar; oturumdaki sürüm eşit değilse oturum düşer
    son_giris          DATETIME     NULL,
    olusturma          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    guncelleme         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_kullanicilar_eposta (eposta)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Doğrulama / şifre sıfırlama / e-posta değiştirme jetonları. Jetonun kendisi değil SHA-256 özeti saklanır.
CREATE TABLE eposta_jetonlari (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kullanici_id   INT UNSIGNED NOT NULL,
    tur            ENUM('dogrulama','sifirlama','eposta_degistir') NOT NULL,
    jeton_ozeti    CHAR(64)     NOT NULL,
    yeni_eposta    VARCHAR(190) NULL,            -- yalnızca eposta_degistir için
    son_gecerlilik DATETIME     NOT NULL,
    kullanildi     TINYINT(1)   NOT NULL DEFAULT 0,
    olusturma      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_jeton_ozeti (jeton_ozeti),
    KEY ix_jeton_kullanici (kullanici_id, tur),
    CONSTRAINT fk_jeton_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Giriş hız sınırı (15 dk'da 5 hatalı deneme; yalnızca basarili=0 sayılır) + yönetim panelinin "son girişler"i
-- (basarili=1, e-posta başına en çok 10). Eski kayıtlar cron ile temizlenir.
CREATE TABLE giris_denemeleri (
    id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    eposta    VARCHAR(190) NOT NULL,
    ip        VARCHAR(45)  NOT NULL,
    basarili  TINYINT(1)   NOT NULL DEFAULT 0,
    zaman     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_deneme_eposta (eposta, zaman),
    KEY ix_deneme_ip (ip, zaman)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- IP başına hız sınırı (Aşama 11a; göç 006): kayıt, şifremi unuttum, doğrulama yeniden gönderme, e-posta değiştirme.
-- Her deneme bir satırdır; pencere içindeki satır sayısı sınırı geçerse 429. Eski satırlar cron (e) adımıyla silinir.
CREATE TABLE hiz_kayitlari (
    id     INT UNSIGNED NOT NULL AUTO_INCREMENT,
    eylem  VARCHAR(24)  NOT NULL,
    ip     VARCHAR(45)  NOT NULL,
    zaman  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_hiz_eylem (eylem, ip, zaman),
    KEY ix_hiz_zaman (zaman)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Yönetim paneli denetim kaydı (Aşama 10; göç 003). Başarılı girişler de giris_denemeleri'ne (basarili=1) yazılır, en çok 10/e-posta.
-- Yönetici ya da hedef kullanıcı silinince kayıt kalır (sütun NULL olur); kim olduğu ayrinti JSON'undadır.
CREATE TABLE yonetim_kayitlari (
    id                  INT UNSIGNED NOT NULL AUTO_INCREMENT,
    yonetici_id         INT UNSIGNED NULL,
    hedef_kullanici_id  INT UNSIGNED NULL,
    islem               VARCHAR(32)  NOT NULL,   -- askiya_al | etkinlestir | yonetici_yap | yetkiyi_al | sil | kendini_sil | dogrulama_gonder
    ayrinti             JSON         NULL,       -- yonetici_eposta, hedef_id, hedef_eposta, gerekce …
    zaman               DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_yonetim_hedef (hedef_kullanici_id, zaman),
    KEY ix_yonetim_zaman (zaman),
    CONSTRAINT fk_yonetim_yonetici FOREIGN KEY (yonetici_id) REFERENCES kullanicilar (id) ON DELETE SET NULL,
    CONSTRAINT fk_yonetim_hedef FOREIGN KEY (hedef_kullanici_id) REFERENCES kullanicilar (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Listeler, bölümler, notlar
-- ---------------------------------------------------------------------------
CREATE TABLE listeler (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kullanici_id  INT UNSIGNED NOT NULL,
    ad            VARCHAR(24)  NOT NULL,
    renk          VARCHAR(16)  NOT NULL DEFAULT 'adacayi',
    ikon          VARCHAR(32)  NOT NULL DEFAULT 'notlar',
    gorunum       ENUM('liste','kanban','zaman') NOT NULL DEFAULT 'liste',   -- son seçilen görünüm
    sistem        TINYINT(1)   NOT NULL DEFAULT 0,   -- 1 = "Notlar" (silinemez, adı değişmez)
    sira          INT          NOT NULL DEFAULT 0,
    olusturma     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_liste_ad (kullanici_id, ad),
    KEY ix_liste_sira (kullanici_id, sira),
    CONSTRAINT fk_liste_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bolumler (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kullanici_id  INT UNSIGNED NOT NULL,
    liste_id      INT UNSIGNED NOT NULL,
    ad            VARCHAR(24)  NOT NULL,
    sira          INT          NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_bolum_ad (liste_id, ad),
    KEY ix_bolum_kullanici (kullanici_id),
    CONSTRAINT fk_bolum_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE,
    CONSTRAINT fk_bolum_liste FOREIGN KEY (liste_id) REFERENCES listeler (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Not çekirdeği: başlık + düzen bilgisi. Başka içerik eklentidedir.
-- Liste/bölüm silinirken notlar önce uygulamada başka bölüme taşınır (notlar asla kazara silinmez).
-- Hesap silinince kullanıcının her şeyi birlikte gitsin diye burada CASCADE gerekir
-- (RESTRICT, bölümler zincirleme silinirken hesap silmeyi engeller).
CREATE TABLE notlar (
    id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kullanici_id   INT UNSIGNED NOT NULL,
    baslik         VARCHAR(120) NOT NULL,
    liste_id       INT UNSIGNED NOT NULL,
    bolum_id       INT UNSIGNED NOT NULL,
    onem           TINYINT UNSIGNED NOT NULL DEFAULT 0, -- 0 = yok, 1 düşük, 2 orta, 3 yüksek
    tamamlandi_at  DATETIME     NULL,           -- NULL = tamamlanmadı
    silindi_at     DATETIME     NULL,           -- NULL = çöpte değil
    sira           INT          NOT NULL DEFAULT 0,
    takip          TINYINT(1)   NOT NULL DEFAULT 0, -- 1 = periyodik sorunun cevabı (tamamlanmış doğar, tamamlanan istatistiğine girmez; göç 012)
    seri_id        INT UNSIGNED NULL,           -- tekrar: serinin ilk görevinin id'si (bilerek FK değil: ilk görev silinse de bağ sürer; göç 014)
    seri_gun       DATE         NULL,           -- kopyanın plandaki yerel günü; görev başka güne alınsa da değişmez (göç 015)
    olusturma      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    guncelleme     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_not_liste (kullanici_id, silindi_at, liste_id, bolum_id, sira),
    KEY ix_not_onem (kullanici_id, onem, silindi_at),
    KEY ix_not_liste_id (liste_id),
    KEY ix_not_bolum_id (bolum_id),
    KEY ix_not_seri (kullanici_id, seri_id),
    CONSTRAINT fk_not_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE,
    CONSTRAINT fk_not_liste FOREIGN KEY (liste_id) REFERENCES listeler (id) ON DELETE CASCADE,
    CONSTRAINT fk_not_bolum FOREIGN KEY (bolum_id) REFERENCES bolumler (id) ON DELETE CASCADE,
    CONSTRAINT ck_not_onem CHECK (onem <= 3)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tekrar kuralı (göç 015): id = notlar.seri_id. Günler baslangic + k × adımdır. Satırı olmayan (göç öncesi) seri haftalıktır.
CREATE TABLE seriler (
    id            INT UNSIGNED NOT NULL,
    kullanici_id  INT UNSIGNED NOT NULL,
    siklik        ENUM('gun','hafta','iki_hafta','ay') NOT NULL,
    baslangic     DATE         NOT NULL,        -- yerel gün
    surekli       TINYINT(1)   NOT NULL DEFAULT 0, -- 1 = son tarihsiz: tamamlayınca sıradaki oluşur (Aşama 20 Faz 3)
    PRIMARY KEY (id),
    KEY ix_seri_kullanici (kullanici_id),
    CONSTRAINT fk_seri_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Etiketler (göç 011): kullanıcıya özel renksiz ad; görevde çok etiket. Ad Türkçe harmanlamayla benzersizdir.
CREATE TABLE etiketler (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kullanici_id  INT UNSIGNED NOT NULL,
    ad            VARCHAR(50)  CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci NOT NULL,
    olusturma     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_etiket_ad (kullanici_id, ad),
    CONSTRAINT fk_etiket_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE not_etiketleri (
    not_id     INT UNSIGNED NOT NULL,
    etiket_id  INT UNSIGNED NOT NULL,
    PRIMARY KEY (not_id, etiket_id),
    KEY ix_not_etiket_etiket (etiket_id),
    CONSTRAINT fk_not_etiket_not FOREIGN KEY (not_id) REFERENCES notlar (id) ON DELETE CASCADE,
    CONSTRAINT fk_not_etiket_etiket FOREIGN KEY (etiket_id) REFERENCES etiketler (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Eklentiler
-- ---------------------------------------------------------------------------
-- kullanici_id NULL = herkese gelen hazır tür.
-- UNIQUE(kullanici_id, ad) NULL'ları eşit saymaz; hazır türlerin tekrar eklenmemesi için
-- sahip_anahtar (NULL → 0) üretilmiş sütunu üzerinden benzersizlik sağlanır.
CREATE TABLE eklenti_turleri (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kullanici_id  INT UNSIGNED NULL,
    ad            VARCHAR(40)  NOT NULL,
    tip           ENUM('tarih','uzun_metin','sayi','para','konum','dosya') NOT NULL,
    ayarlar       JSON         NULL,            -- tarih (Zaman): {saat} | sayi: {birim}
    sira          INT          NOT NULL DEFAULT 0,
    olusturma     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    sahip_anahtar INT UNSIGNED GENERATED ALWAYS AS (COALESCE(kullanici_id, 0)) VIRTUAL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_tur_ad (sahip_anahtar, ad),
    CONSTRAINT fk_tur_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bir notun eklentisi. Değer tipine göre ilgili deger_* sütunu dolar:
--   uzun_metin/konum → deger_metin | sayi/para → deger_sayi
--   tarih (Zaman) → deger_tarih (+ isteğe bağlı deger_bitis; saat_var=0 ise saat anlamsız)
-- ana_tarih: YALNIZCA 1 ya da NULL olmalı (0 yazılmaz! 0 değerleri birbirine eşit sayılır, ikinci "ana olmayan"
-- eklenti benzersizlik hatası verir). Her tarih-tipli eklenti (Zaman) 1 yazılır, diğerleri NULL.
-- UNIQUE(not_id, ana_tarih) sayesinde görevde en çok bir zaman eklentisi olur (MySQL'de NULL'lar birbirine eşit sayılmaz).
-- guvence: "Bu bir etkinlik" (çakışmada uyarır, bitince cron tamamlar); yalnızca bitişi (deger_bitis) olan zamanda 1 olabilir (uygulama zorlar).
-- Tür silinirse eklentileri de silinir (arayüz önceden uyarır).
CREATE TABLE not_eklentileri (
    id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    kullanici_id  INT UNSIGNED  NOT NULL,
    not_id        INT UNSIGNED  NOT NULL,
    tur_id        INT UNSIGNED  NOT NULL,
    deger_metin   TEXT          NULL,
    deger_sayi    DECIMAL(18,4) NULL,
    deger_tarih   DATETIME      NULL,
    deger_bitis   DATETIME      NULL,
    saat_var      TINYINT(1)    NOT NULL DEFAULT 0,
    guvence       TINYINT(1)    NOT NULL DEFAULT 0,
    ana_tarih     TINYINT(1)    NULL,
    sira          INT           NOT NULL DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_ana_tarih (not_id, ana_tarih),
    KEY ix_eklenti_not (not_id, sira),
    KEY ix_eklenti_tur (tur_id),
    KEY ix_eklenti_takvim (kullanici_id, ana_tarih, deger_tarih),
    CONSTRAINT fk_eklenti_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE,
    CONSTRAINT fk_eklenti_not FOREIGN KEY (not_id) REFERENCES notlar (id) ON DELETE CASCADE,
    CONSTRAINT fk_eklenti_tur FOREIGN KEY (tur_id) REFERENCES eklenti_turleri (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Yüklenen dosyalar. Dosya depo/yuklemeler/<depo_adi> altındadır (rastgele ad).
CREATE TABLE yuklemeler (
    id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kullanici_id      INT UNSIGNED NOT NULL,
    not_eklentisi_id  INT UNSIGNED NULL,          -- eklentiye bağlanmadan önce NULL olabilir
    orijinal_ad       VARCHAR(255) NOT NULL,
    depo_adi          VARCHAR(64)  NOT NULL,
    mime              VARCHAR(100) NOT NULL,
    boyut             INT UNSIGNED NOT NULL,
    olusturma         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_yukleme_depo_adi (depo_adi),
    KEY ix_yukleme_kullanici (kullanici_id),
    KEY ix_yukleme_eklenti (not_eklentisi_id),
    CONSTRAINT fk_yukleme_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE,
    CONSTRAINT fk_yukleme_eklenti FOREIGN KEY (not_eklentisi_id) REFERENCES not_eklentileri (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Asistan
-- ---------------------------------------------------------------------------
-- kullanici_id NULL = hazır şablon. Hedef liste/bölüm NULL ise kullanıcının "Notlar" listesine gider.
-- kaynak_sablon_id: kullanıcı hazır bir periyodik şablonu etkinleştirince kendi kopyası oluşur
-- (sonraki_calisma kullanıcıya özel olduğu için); kopya bu sütunla hazır şablonu gösterir.
CREATE TABLE asistan_sablonlari (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kullanici_id     INT UNSIGNED NULL,
    kaynak_sablon_id INT UNSIGNED NULL,
    ad               VARCHAR(60)  NOT NULL,
    tur              ENUM('not','periyodik') NOT NULL,
    baslik_kalibi    VARCHAR(120) NULL,           -- ör. "{Ders} ödevi"
    hedef_liste_id   INT UNSIGNED NULL,
    hedef_bolum_id   INT UNSIGNED NULL,
    siklik           ENUM('gunluk','haftalik') NULL,   -- yalnızca periyodik
    gun              TINYINT UNSIGNED NULL,            -- haftalık için 1=Pzt … 7=Paz
    saat             TIME NULL,                        -- kullanıcının saat diliminde
    aktif            TINYINT(1)   NOT NULL DEFAULT 1,
    sonraki_calisma  DATETIME     NULL,                -- UTC; cron buna bakar
    olusturma        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    guncelleme       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_sablon_kullanici (kullanici_id),
    KEY ix_sablon_cron (aktif, sonraki_calisma),
    KEY ix_sablon_kaynak (kaynak_sablon_id),
    UNIQUE KEY uq_sablon_kopya (kullanici_id, kaynak_sablon_id),   -- kullanıcının aynı hazır şablondan en çok bir kopyası (göç 005)
    KEY ix_sablon_liste (hedef_liste_id),
    KEY ix_sablon_bolum (hedef_bolum_id),
    CONSTRAINT fk_sablon_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE,
    CONSTRAINT fk_sablon_kaynak FOREIGN KEY (kaynak_sablon_id) REFERENCES asistan_sablonlari (id) ON DELETE SET NULL,
    CONSTRAINT fk_sablon_liste FOREIGN KEY (hedef_liste_id) REFERENCES listeler (id) ON DELETE SET NULL,
    CONSTRAINT fk_sablon_bolum FOREIGN KEY (hedef_bolum_id) REFERENCES bolumler (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Eklenti türü şablonda kullanılıyorsa silinemez (RESTRICT); arayüz bunu söyler.
-- DİKKAT (hesap silme): kullanıcı silinince şablonları ve türleri aynı anda CASCADE ile gider; MySQL 5.7'de
-- silme sırası yüzünden fk_soru_tur (RESTRICT) hesap silmeyi engelleyebilir. Bu yüzden hesap silme akışı
-- (Aşama 8) kullanıcıyı silmeden ÖNCE onun asistan_sablonlari satırlarını (sorularıyla) açıkça silmelidir.
CREATE TABLE asistan_sorulari (
    id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
    sablon_id       INT UNSIGNED NOT NULL,
    sira            INT          NOT NULL DEFAULT 0,
    metin           VARCHAR(200) NOT NULL,
    eklenti_turu_id INT UNSIGNED NOT NULL,
    zorunlu         TINYINT(1)   NOT NULL DEFAULT 1,
    bitis_sor       TINYINT(1)   NOT NULL DEFAULT 0,   -- yalnızca tarih-tipli (Zaman) soruda 1: bitiş de sorulur ve zorunludur (uygulama zorlar)
    PRIMARY KEY (id),
    KEY ix_soru_sablon (sablon_id, sira),
    KEY ix_soru_tur (eklenti_turu_id),
    CONSTRAINT fk_soru_sablon FOREIGN KEY (sablon_id) REFERENCES asistan_sablonlari (id) ON DELETE CASCADE,
    CONSTRAINT fk_soru_tur FOREIGN KEY (eklenti_turu_id) REFERENCES eklenti_turleri (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Periyodik soru bekleyenleri (Aşama 7; göç 002): cron ekler, kullanıcı Gelen Kutusu'ndan cevaplar/atlar.
-- Bir şablonun en çok bir 'bekliyor' satırı olur; yenisi gelince eskisi 'kacirildi' olur.
CREATE TABLE asistan_bekleyenler (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kullanici_id  INT UNSIGNED NOT NULL,
    sablon_id     INT UNSIGNED NOT NULL,
    durum         ENUM('bekliyor','cevaplandi','atlandi','kacirildi') NOT NULL DEFAULT 'bekliyor',
    not_id        INT UNSIGNED NULL,            -- cevaptan oluşan not
    olusturma     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_bekleyen_kullanici (kullanici_id, durum),
    KEY ix_bekleyen_sablon (sablon_id, durum),
    KEY ix_bekleyen_not (not_id),
    CONSTRAINT fk_bekleyen_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE,
    CONSTRAINT fk_bekleyen_sablon FOREIGN KEY (sablon_id) REFERENCES asistan_sablonlari (id) ON DELETE CASCADE,
    CONSTRAINT fk_bekleyen_not FOREIGN KEY (not_id) REFERENCES notlar (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- Hatırlatıcı ve bildirimler
-- ---------------------------------------------------------------------------
-- Ana tarihten once_dakika dakika önce tetiklenir. tetik_utc hesaplanıp saklanır (UTC); ana tarih yoksa NULL.
-- Ana tarih ya da kullanıcının saat dilimi değişince yeniden hesaplanır ve gonderildi sıfırlanır (app/modeller/Hatirlatici.php).
CREATE TABLE hatirlaticilar (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kullanici_id  INT UNSIGNED NOT NULL,
    not_id        INT UNSIGNED NOT NULL,
    once_dakika   INT UNSIGNED NOT NULL,
    tetik_utc     DATETIME     NULL,
    gonderildi    TINYINT(1)   NOT NULL DEFAULT 0,
    gonderilme    DATETIME     NULL,
    olusturma     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_hatirlatici (not_id, once_dakika),
    KEY ix_hatirlatici_kullanici (kullanici_id),
    KEY ix_hatirlatici_tetik (gonderildi, tetik_utc),
    CONSTRAINT fk_hatirlatici_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE,
    CONSTRAINT fk_hatirlatici_not FOREIGN KEY (not_id) REFERENCES notlar (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bildirimler (
    id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    kullanici_id       INT UNSIGNED NOT NULL,
    tur                ENUM('hatirlatici','yaklasan','periyodik_soru','sistem') NOT NULL,
    mesaj              VARCHAR(255) NOT NULL,
    not_id             INT UNSIGNED NULL,
    sablon_id          INT UNSIGNED NULL,
    okundu             TINYINT(1)   NOT NULL DEFAULT 0,
    eposta_gonderildi  TINYINT(1)   NOT NULL DEFAULT 0,
    olusturma          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY ix_bildirim_kullanici (kullanici_id, okundu, olusturma),
    KEY ix_bildirim_liste (kullanici_id, id),
    KEY ix_bildirim_eposta (eposta_gonderildi),
    KEY ix_bildirim_not (not_id),
    KEY ix_bildirim_sablon (sablon_id),
    CONSTRAINT fk_bildirim_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE,
    CONSTRAINT fk_bildirim_not FOREIGN KEY (not_id) REFERENCES notlar (id) ON DELETE SET NULL,
    CONSTRAINT fk_bildirim_sablon FOREIGN KEY (sablon_id) REFERENCES asistan_sablonlari (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bildirim_ayarlari (
    kullanici_id        INT UNSIGNED NOT NULL,
    eposta_acik         TINYINT(1)   NOT NULL DEFAULT 1,
    siklik              ENUM('gunluk','haftalik','kapali') NOT NULL DEFAULT 'gunluk',
    gonderim_saati      TIME         NOT NULL DEFAULT '08:00:00',   -- kullanıcının saat diliminde
    gun_sayisi          TINYINT UNSIGNED NOT NULL DEFAULT 7,         -- Gelen Kutusu: bugün + N gün
    tarayici_bildirimi  TINYINT(1)   NOT NULL DEFAULT 0,
    son_ozet            DATETIME     NULL,                           -- son e-posta özeti (UTC)
    guncelleme          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (kullanici_id),
    CONSTRAINT fk_bildirim_ayar_kullanici FOREIGN KEY (kullanici_id) REFERENCES kullanicilar (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
