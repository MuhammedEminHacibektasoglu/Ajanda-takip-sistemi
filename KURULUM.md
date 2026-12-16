# Kurulum Kılavuzu (Hosting)

Bu belge, Günlük Ajanda Takip Sistemi'nin ücretli paylaşımlı bir hostinge (cPanel / Plesk benzeri) FTP ile yüklenmesini adım adım anlatır.
Uygulama saf PHP'dir; derleme adımı, Composer ya da Node gerekmez. Komut satırı (SSH) erişimi **gerekmez**, ama varsa işi kolaylaştırır.

**Hostinger kullanıyorsanız doğrudan [Hostinger ile hızlı kurulum](#hostinger-ile-hızlı-kurulum) bölümüne geçin.** Önerilen yol, kodu GitHub'dan hPanel **Git** özelliğiyle almaktır (H3); Dosya Yöneticisi/FTP ile yükleme yedek yoldur (H3b).

İçindekiler: Hostinger hızlı kurulum · 1 Gereksinimler · 2 Dosyaları yükleme · 3 Veritabanı · 4 `config/config.php` · 5 İlk yönetici · 6 Cron · 7 HTTPS · 8 Yayın sonrası kontrol listesi · 9 Sorun giderme · 10 Yedekleme

---

## Hostinger ile hızlı kurulum

Bu bölüm **Hostinger paylaşımlı hosting (hPanel)** için baştan sona yoldur. Ayrıntı ve "neden" için aşağıdaki genel bölümlere (1-10) bağlantı verilir. Menü adları Hostinger'ın yardım makalelerine göre yazıldı; arayüz zamanla değişebilir, bulamazsanız hPanel'deki arama kutusunu kullanın.

> **Sınanmış yol (canlı sitede kullanılan, SSH gerekir):** hPanel → Gelişmiş → SSH Erişimi'ni etkinleştirin, `ssh -p 65002 uXXXXXXXXX@SUNUCU_IP` ile bağlanın, sonra:
> ```
> cd ~/domains/ALANADI.COM
> git clone https://github.com/MuhammedEminHacibektasoglu/Ajanda-takip-sistemi.git ajanda
> mkdir -m 750 ajanda-ozel
> rmdir public_html; ln -s ajanda/public public_html   # rmdir yalnızca boş klasörü siler; doluysa önce içini boşaltın
> ```
> `ajanda-ozel/config.php`'yi `config.ornek.php`'den oluşturun (`depo_yolu => __DIR__ . '/depo'`, `chmod 600`); veritabanını hPanel'de açın ve adları **hPanel'in gösterdiği gibi** (büyük-küçük harf dahil) yazın; tabloları `mysql -u KULLANICI -p VERITABANI < ajanda/veritabani/sema.sql` ve aynı yolla `ornek-veri.sql` ile kurun. Cron komutu: `/usr/bin/php /home/uXXXXXXXXX/domains/ALANADI.COM/ajanda/cron/bildirimler.php` (15 dk; hPanel → Cron Jobs'ta **Custom** türüyle ekleyin ve görevin **etkin** olduğunu kontrol edin; SSH'deki `crontab` Hostinger'da kayıt tutmaz). İlk yönetici: kayıt olup `php ajanda/veritabani/yonetici-yap.php EPOSTA`. **Güncelleme:** `cd ~/domains/ALANADI.COM/ajanda && git pull`. Aşağıdaki H1-H9 adımları SSH olmayan durum içindir.

> **Doğrulanmamış bilgi işareti:** "(hPanel'de kontrol edin)" yazan yerler Hostinger belgelerinden kesin olarak doğrulanamadı; yazılan menüde kendi hesabınızdan teyit edin.

Resmî kaynaklar: [Git (hPanel)](https://docs.hostinger.com/websites/git) · [PHP parametreleri](https://www.hostinger.com/support/4622479-how-to-change-values-of-php-parameters/) · [veritabanı oluşturma](https://www.hostinger.com/support/1583542-how-to-create-a-new-mysql-database/) · [phpMyAdmin ile içe aktarma](https://www.hostinger.com/support/1884149-how-to-import-a-database-with-phpmyadmin/) · [Cron Jobs](https://www.hostinger.com/support/1583465-how-to-set-up-a-cron-job-at-hostinger/) · [Cron, özel karakterler](https://www.hostinger.com/support/5646919-how-to-set-up-a-cron-job-with-special-characters-at-hostinger/) · [SMTP ayarları](https://www.hostinger.com/support/1575756-how-to-get-email-account-configuration-details-for-hostinger-email/) · [SSH](https://www.hostinger.com/support/1583245-how-to-connect-to-a-hosting-plan-via-ssh-in-hostinger/) · [kök dizin yolu](https://www.hostinger.com/support/1583494-what-is-the-path-to-your-website-s-root-home-directory-and-how-to-change-it-in-hostinger/) · [SSL](https://docs.hostinger.com/websites/ssl).

### H1. Hazırlık: hPanel'e giriş ve alan adı

1. hPanel → **Websites** (Web Siteleri) → alan adınızın yanındaki **Manage site / Dashboard**. Aşağıdaki "sol menü" hep bu panodaki kenar çubuğudur.
2. Alan adınızın Hostinger'a yönlendirildiğinden (DNS) emin olun; SSL ve e-posta bunun bitmesini bekler (24-48 saate kadar sürebilir).
3. Kodu GitHub'dan alacaksanız (önerilen) depo **herkese açık** olmalıdır: `https://github.com/MuhammedEminHacibektasoglu/<depo>`. Dosyaları elle (Dosya Yöneticisi/FTP) yükleyecekseniz **yüklenmeyecekler** listesine uyun (bölüm [2](#2-dosyaları-yükleme)): `.git/`, yerel `config/config.php`, `depo/` içindeki dosyalar, `CLAUDE.md`.

### H2. PHP sürümü ve PHP seçenekleri

1. Sol menü → **PHP Configuration** (menüde yoksa arama kutusuna "PHP" yazın). **PHP sürümünü 8.1 ya da üstüne** (örn. 8.2 / 8.3) ayarlayın. Sürüm seçici bu sayfadadır; tam yeri ve yönetilen sürüm listesi için (hPanel'de kontrol edin).
2. Aynı sayfada **PHP Extensions** (varsa) sekmesinde şunlar **açık** olmalı: `pdo_mysql`, `mbstring`, `fileinfo`, `openssl`, `json`, `ctype` (çoğu varsayılan açıktır; listede olmayanı açın). `curl` isteğe bağlıdır. Hostinger'da hangilerinin varsayılan açık olduğunu belge doğrulamıyor (hPanel'de kontrol edin).
3. **PHP Options** sekmesi:

   | Seçenek | Değer |
   |---|---|
   | `memory_limit` | **128M ya da üstü** (plan üst sınırından fazlası yazılırsa Hostinger sınırı düşürür) |
   | `upload_max_filesize` | **8M** (en az 5M) |
   | `post_max_size` | **10M** (en az 6M; `upload_max_filesize`'dan büyük olmalı) |
   | `max_execution_time` | varsayılan kalabilir |

   Değerler plan sınırından yüksek girilirse otomatik düşürülür; kaydettikten sonra "PHP Info" ile gerçek değeri görebilirsiniz.
4. `.htaccess` içine `php_value` **yazmayın** (bölüm [1](#1-gereksinimler)'deki uyarı). Hostinger sayfaları `.htaccess` ile değeri değiştirmeyi önerse de bu uygulama için panel yolu daha güvenlidir.

### H3. Dosyaları yükleme (önerilen): hPanel Git ile GitHub üzerinden

Hostinger'ın [Git belgesine](https://docs.hostinger.com/websites/git) göre hPanel'de **Advanced → GIT** bölümü vardır; depodaki dosyaları belge köküne (`public_html`) ya da altındaki bir klasöre çeker. Belgeden doğrulananlar ve doğrulanamayanlar:

| Konu | Durum |
|---|---|
| Menü yolu | **Advanced → GIT** (belge). Planınızda bu bölüm yoksa hPanel'de kontrol edin. |
| Ayarlar | Dal (**Branch**: "dağıtımı tetikleyen dal") ve **Deploy directory** (varsayılan `public_html`; **Change** ile `public_html/alt-klasor` gibi bir alt klasör seçilebilir). Belge, `public_html` dışında bir yeri (ör. `domains/ALANADI.COM/ajanda`) seçmeye izin verdiğini **söylemiyor**; B1 için hPanel Git'i kullanılamaz sayın. |
| Deploy / güncelleme | İlk dağıtım için **Deploy**; sonra **Redeploy** (isteğe bağlı güncel kodu çeker). Her dağıtımda hedef dizindeki dosyalar **değiştirilir**. Derleme adımı **çalıştırılmaz** (depodaki dosyalar olduğu gibi sunulur; bu uygulama için sorun değil). |
| Otomatik dağıtım | Yeni bağlantılarda belge GitHub/GitLab uygulaması üzerinden **otomatik dağıtımdan** söz eder ("webhook sizin için yönetilir"; GitHub'a elle bir şey eklenmez). Eski (SSH'lı) akışta **Auto Deployment** eylemi bir **webhook URL** verir ve GitHub → depo **Settings → Webhooks → Payload URL**'ye yapıştırılır (içerik türü ve olay belgede yazmıyor; push yeterlidir, hPanel'de kontrol edin). Hesabınızda hangi akışın çıktığını hPanel'de görün. |
| Herkese açık depo | Belge, yalnızca **özel** depolar için SSH anahtarı ("Generate SSH Key" → deploy key) ister; herkese açık depo `https://….git` adresiyle anahtarsız bağlanır (örnek akışlarda böyle; hPanel'de kontrol edin). |
| Hedef dizin boş mu olmalı? | Eski akışta **evet** ("ilk dağıtım için boş"). Yeni akışta belgede yazmıyor; her hâlükârda `public_html`'i önce boşaltın. |
| Git'te olmayan dosyalar | **Belgede yazmıyor:** dağıtımda depoda olmayan dosyaların silinip silinmediği belirsiz. Bu yüzden `config.php` ve `depo/` **özel dizine** (`public_html`'in kardeşi `ajanda-ozel/`) taşınır; Redeploy `public_html`'e dokunur, özel dizine dokunamaz. Aşağıdaki 5. adım bunu sınatır. |
| Plan ve SSH | Hangi planda Git/SSH olduğu belgede yazmıyor (hPanel'de kontrol edin). |
| `public_html` sembolik bağ | Belgede yazmıyor; desteklenmediğini varsayın (aşağıda "Alternatif"). |

**Önerilen düzen (B2):** depo kökü = `public_html`. Kök `.htaccess` her isteği `public/`'e yönlendirir ve `app/ config/ depo/ lib/ veritabani/ cron/` ile `.git*`'i kapatır; nasıl çalıştığı ve uyarısı: bölüm [2, Senaryo B2](#senaryo-b2-yalnızca-public_html-kullanılabiliyor-üstüne-çıkılamıyor). `kok.php` gerekmez.

0. **Özel dizin (zorunlu):** uygulama `config.php`'yi ve `depo/`'yu (yüklemeler, oturumlar, günlükler, önbellek) **web kökünün dışında** `domains/ALANADI.COM/ajanda-ozel/` içinde arar; Redeploy bunları silemez, sırlar web'den erişilemez olur. File Manager'da `public_html`'in **bir üst** dizinine (`domains/ALANADI.COM/`) çıkabildiğinizi görün; Hostinger belgelerinde bu çıkışın Dosya Yöneticisi'nde mümkün olduğu açıkça yazmıyor, **hPanel'de kontrol edin**. Orada `ajanda-ozel` adlı boş bir klasör açın. Çıkılamıyorsa SSH varsa oradan oluşturun; ikisi de yoksa özel dizin kurulamaz ve bu yol sırları korumaz: FTP yolunu (H3b) kullanın. (Başka bir yer isterseniz `AJANDA_OZEL` ortam değişkeni dizini gösterebilir; Hostinger'da ortam değişkeni koymak kolay olmadığı için önerilen yol `ajanda-ozel/` adıdır.)
1. **`public_html`'i boşaltın:** sol menü → **File Manager** → `public_html` içindeki Hostinger'ın varsayılan dosyalarını (`default.php`, `index.html` vb.) silin. Hiçbir dosya kalmamalı (gizli dosyalar dahil: "Show hidden files").
2. **Git'e bağlayın:** **Advanced → GIT**; GitHub uygulamasını bağlayıp `MuhammedEminHacibektasoglu/<depo>` deposunu seçin (eski akışta **Repository** alanına `https://github.com/MuhammedEminHacibektasoglu/<depo>.git`). **Branch:** `main`. **Deploy directory:** `public_html` (varsayılan; alt klasör **seçmeyin**, aksi hâlde B2 kökü bozulur). **Deploy**'a basın; bitince dağıtım geçmişi/çıktısından hata olmadığını görün.
3. **Dosyaları doğrulayın:** `public_html` içinde `.htaccess`, `app/`, `config/`, `public/`, `veritabani/`, `depo/`, `cron/`, `lib/` görünmeli (gizli dosyalar açık).
4. **`config.php`'yi özel dizinde oluşturun:** File Manager'da `public_html/config/config.ornek.php`'yi `domains/ALANADI.COM/ajanda-ozel/` içine **`config.php`** adıyla kopyalayıp düzenleyin (içerik: H5). Dosyada şu satırı açın: `'depo_yolu' => __DIR__ . '/depo',` (yani `…/ajanda-ozel/depo`; alt klasörleri `yuklemeler`, `gunluk`, `oturumlar`, `onbellek` ilk kullanımda uygulama kendisi oluşturur). `public_html/config/config.php` **oluşturmayın**. Arama sırası: `AJANDA_OZEL` ortam değişkeni, `public_html`'in bir üstündeki `ajanda-ozel/config.php`, `public_html/config/config.php`; ilk bulunan kullanılır.
5. **Redeploy'un özel dizine dokunmadığını sınayın:** siteden bir deneme dosyası yükleyin (göreve Döküman eklentisi), hPanel → GIT → **Redeploy** yapın; sonra `ajanda-ozel/config.php` ile `ajanda-ozel/depo/yuklemeler/` içindeki dosyanın durduğunu, sitenin açıldığını ve dosyanın indiğini görün. Bu düzende `public_html` içinde sır ve kullanıcı verisi bulunmaz; Redeploy en kötü ihtimalle yalnızca depodaki kodu değiştirir.
6. **`ajanda-ozel/depo` yazılabilir mi:** sitede bir kez gezinip giriş yaptıktan sonra `ajanda-ozel/depo/` altında `gunluk`, `oturumlar`, `yuklemeler`, `onbellek` oluştuğunu görün (uygulama 0750 ile açar; açamazsa sayfa yapılandırma hatası verir, `ajanda-ozel`'in PHP tarafından yazılabilir olması gerekir); izinlerin `755`/`750` olduğunu File Manager'dan kontrol edin (bölüm [2, Dizin izinleri](#dizin-izinleri); `777` vermeyin). Yazma hatası olursa `775`.
7. **Veritabanı** (H4), **SSL** (H6), **cron** (H7), **ilk yönetici** (H8). B2'de cron yolu: `/home/uXXXXXXXXX/domains/ALANADI.COM/public_html/cron/bildirimler.php`; özel dizin düzeninde de aynıdır (betik `public_html`'in bir üstündeki `ajanda-ozel/config.php`'yi kendisi bulur, ek parametre gerekmez). Günlükleri `ajanda-ozel/depo/gunluk/cron.log` içinde arayın.
8. **Güvenlik kontrolü (zorunlu, atlamayın):** B2'de koruma yalnızca kök `.htaccess`'e bağlıdır. Yayından sonra bölüm [8](#8-yayın-sonrası-kontrol-listesi)'deki sızıntı kontrolünü uygulayın: `/config/config.php`, `/.git/HEAD`, `/depo/gunluk/uygulama.log`, `/veritabani/sema.sql`, `/app/yollar.php` adreslerinin **403 ya da 404** vermesi gerekir (özel dizinle sırlar zaten web kökünün dışındadır; bu kontrol yine de `.git/` ve kaynak kodu içindir). **Biri içerik gösteriyorsa siteyi hemen kapatın** (Git bağlantısını kesin, `public_html`'i boşaltın), DB ve SMTP şifrelerini değiştirin ve A/B1 düzenine geçin.

**Güncelleme:** değişiklikleri GitHub'a `push` edin; hPanel → GIT'te **Redeploy** (otomatik dağıtım açıksa push kendiliğinden dağıtır; hPanel'de kontrol edin). Veritabanı değişikliği varsa `veritabani/gocler/BENIOKU.md` sırasına göre göçleri phpMyAdmin'den çalıştırın.

**Depoya asla girmemesi gerekenler** (`.gitignore`'da; yine de `git status` ile bakın): `config/config.php` (sırlar), `depo/yuklemeler/*`, `depo/gunluk/*`, `depo/oturumlar/*`, `depo/onbellek/*` (`.gitkeep`/`.htaccess` hariç), `public/kok.php`. Depo herkese açık olduğundan parola, SMTP şifresi, uygulama anahtarı, veritabanı yedeği ya da gerçek kullanıcı dosyası da eklemeyin. Yanlışlıkla girerse yalnızca silmek yetmez (geçmişte kalır); ilgili sırrı **değiştirin**.

**Alternatif (SSH varsa, daha güvenli): B1.** SSH (H8'deki gibi açılır) ile kodu belge kökünün **dışına** alın:

```
cd /home/uXXXXXXXXX/domains/ALANADI.COM
git clone https://github.com/MuhammedEminHacibektasoglu/<depo>.git ajanda
```

Sonra `public_html`'e `ajanda/public/` içindekileri koyun ve `kok.php`'yi yazın (H3b, B1 düzeni): `cp -a ajanda/public/. public_html/`. `public_html`'i `ajanda/public`'e **sembolik bağ** yapmak Hostinger'da desteklenir mi belgelenmemiş (hPanel'de kontrol edin ya da destekten sorun); desteklenirse kopyalama gerekmez, desteklenmiyorsa kopyalama + `kok.php` kullanın. Güncelleme: `cd ajanda && git pull`, ardından `public/` içeriği değiştiyse yeniden kopyalayın (sembolik bağda gerekmez). `config/config.php` `ajanda/config/` içinde kalır ve `git pull` ona dokunmaz (git'te izlenmeyen dosya). hPanel Git özelliği bu düzende kullanılmaz.

### H3b. Yedek yol: Dosya Yöneticisi / FTP ile yükleme (senaryo B1; olmazsa B2)

Hostinger'da belge kökü her alan adı için `public_html`'dir ve alan adı klasörünün içindedir: `/home/uXXXXXXXXX/domains/ALANADI.COM/public_html` (`uXXXXXXXXX` hesap kullanıcınızdır). Yardım makalesi bazı hesaplarda `/home/uXXXXXXXXX/public_html` biçimini de gösterir; **kesin yolunuz** için sol menü → **FTP Accounts** sayfasında kök klasör yolu yazar. Bu yolun bir üst klasörüne (`domains/ALANADI.COM/`) **Dosya Yöneticisi**'nde erişilir; FTP'de de erişilip erişilmediği (FTP hesabının kök klasörü) belgelenmemiş (hPanel'de kontrol edin: FTP Accounts'ta kök klasörü `domains/ALANADI.COM` yapabiliyorsanız yapın).

Hedef düzen **(B1, önerilen)**:

```
/home/uXXXXXXXXX/domains/ALANADI.COM/ajanda/        ← app/ config/ cron/ depo/ lib/ veritabani/  (public/ HARİÇ) — web'den erişilemez
/home/uXXXXXXXXX/domains/ALANADI.COM/public_html/   ← public/ içindekiler (index.php, .htaccess, assets/) + kok.php
```

**Yöntem 1: Dosya Yöneticisi (en kolayı, boş dizinler dahil):**

1. Yerelde depoyu, yukarıdaki "yüklenmeyecekler" hariç **iki ayrı ZIP** yapın: `ajanda.zip` (`app config cron depo lib veritabani`; `config/` içinde yalnızca `config.ornek.php`, `depo/` içinde dizinler ve `.htaccess` dosyaları) ve `genel.zip` (`public/` dizininin **içindekiler**, gizli `.htaccess` dahil).
2. Sol menü → **File Manager**; açılan yer `domains/ALANADI.COM` klasörüdür. Burada **New Folder** ile `ajanda` oluşturun, içine girip `ajanda.zip`'i **Upload** edin ve sağ tık → **Extract** ile açın; ZIP'i silin.
3. `public_html` içine girin; varsayılan `default.php`/`index.html` gibi Hostinger karşılama dosyalarını silin; `genel.zip`'i yükleyip açın; ZIP'i silin. **Gizli dosyaları göster** (File Manager ayarlarında "Show hidden files" benzeri seçenek; hPanel'de kontrol edin) ve `public_html/.htaccess`'in geldiğini doğrulayın.
4. `depo/` altında `gunluk`, `oturumlar`, `yuklemeler`, `onbellek` dizinlerinin var olduğunu doğrulayın (yoksa elle oluşturun).
5. `public_html` içinde **New File** → `kok.php`; içeriği (kendi kullanıcı numaranız ve alan adınızla):

   ```php
   <?php return '/home/uXXXXXXXXX/domains/ALANADI.COM/ajanda';
   ```

   (Not: kodu doğrudan `domains/ALANADI.COM/` altına `app/`, `config/` vb. olarak koyarsanız `public/index.php` onları `public_html`'in bir üstünde kendiliğinden bulur ve `kok.php` gerekmez. Ayrı bir `ajanda` klasörü karışıklığı önlemek için önerilir.)

**Yöntem 2: FTP (FileZilla):** hPanel → **FTP Accounts** sayfasından sunucu, kullanıcı, port (21) ve şifreyi alın (şifre belirleyebilirsiniz). FileZilla'da bağlanıp yukarıdaki hedef düzene göre yükleyin: `public/` içindekileri `public_html/`'e, geri kalanını `ajanda/` klasörüne. FileZilla'da menü **Sunucu → Gizli dosyaları göster** ile `.htaccess`'i görün. FTP girişi `public_html`'den yukarı çıkamıyorsa (kök kilitli) FTP ile yalnızca `public_html`'e yazabilirsiniz: o zaman `ajanda/` klasörünü Dosya Yöneticisi ile (Yöntem 1) yükleyin ya da B2'ye geçin.

**B2 (B1 olmuyorsa):** tüm depoyu (yüklenmeyecekler hariç) `public_html/` içine yükleyin; kök `.htaccess` korumayı sağlar (bölüm [2, Senaryo B2](#senaryo-b2-yalnızca-public_html-kullanılabiliyor-üstüne-çıkılamıyor)). `kok.php` gerekmez; cron yolu `/home/uXXXXXXXXX/domains/ALANADI.COM/public_html/cron/bildirimler.php` olur. Yayından sonra `/config/config.php`'nin 403/404 verdiğini mutlaka doğrulayın.

Dizin izinleri: bölüm [2, Dizin izinleri](#dizin-izinleri) (Hostinger'da varsayılan 755/644 yeterlidir; `777` vermeyin).

### H4. Veritabanı

1. Sol menü → **Databases → Management** (ya da **MySQL Databases**) → **Add database** → **Create a new database** → **Continue**. Veritabanı adı, kullanıcı adı ve şifre girin (şifre en az 8 karakter; rakam, büyük ve küçük harf içermeli; **Generate password** kullanabilirsiniz). **Create**.
2. Hostinger ad ve kullanıcı adının başına hesabınıza özel bir önek ekler (`u123456789_` biçiminde; silinemez). Örn. `ajanda` yazarsanız **tam ad** `u123456789_ajanda` olur. Bu tam adı, kullanıcı adını ve şifreyi not edin: `config.php`'ye bunlar yazılır. Her veritabanı yalnızca bir kullanıcı alır.
3. Aynı sayfada veritabanının yanındaki **Enter phpMyAdmin**. Soldan **yeni (boş) veritabanını** seçin → **Import** → `veritabani/sema.sql` → **Go** → ardından aynı yolla `veritabani/ornek-veri.sql`. Dosyalarda `CREATE/DROP DATABASE` komutu yoktur (Hostinger bunları kabul etmez); sorun beklenmez. **Yeni kurulumda `gocler/` çalıştırılmaz** (bölüm [3](#3-veritabanı)).
4. **Sürümü görme:** phpMyAdmin ana sayfasında sağda "Database server → Server version" ya da SQL sekmesinde `SELECT VERSION();`. `MariaDB 10.4+` ya da `MySQL 8.x` ise sorun yok.
5. **MySQL 5.7 çıkarsa (ya da içe aktarma "foreign key" / "generated column" hatası verirse):** `eklenti_turleri` tablosundaki dizinli sanal sütun + CASCADE kombinasyonu 5.7'de çalışmayabilir (bölüm [9, Veritabanı sürümü](#9-sorun-giderme)). Hosting planında veritabanı sürümü seçimi olup olmadığı belgelenmemiştir (hPanel'de **Databases** sayfasında ve Hostinger canlı destek sohbetinde sorun). Sürüm değişmiyorsa hata metnini kaydedip geliştiriciye iletin; çözüm uygulama düzeyinde benzersizlik denetimine geçmektir (şemada kod değişikliği gerekir) ve kurulum o zamana kadar durur. Sessizce eksik içe aktarma ile yayına çıkmayın.
6. **Veritabanı sunucusu (host):** çoğu Hostinger paylaşımlı planında `localhost`'tur; panel farklı bir değer gösteriyorsa onu yazın (hPanel'de kontrol edin: veritabanının bağlantı ayrıntıları / "Remote MySQL" bölümü).

### H5. `config/config.php`

Dosya Yöneticisi'nde (Git/B2 düzeninde `public_html/config/config.ornek.php`'yi **`domains/ALANADI.COM/ajanda-ozel/config.php`** olarak kopyalayın, bkz. H3 adım 0 ve 4; B1'de `ajanda/config/`) `config.ornek.php` dosyasını sağ tık → **Copy** ile aynı klasöre `config.php` adıyla kopyalayıp **Edit** ile açın. Hostinger için değerler (alan adı ve şifreleri kendinizinkilerle değiştirin; sırları kimseyle paylaşmayın):

```php
'depo_yolu'  => __DIR__ . '/depo',   // Git/B2 özel dizin düzeninde: …/ajanda-ozel/depo (config.php o dizindedir)
'uygulama'   => ['ad' => 'Günlük Ajanda', 'url' => 'https://ALANADI.COM', 'ortam' => 'uretim',
                 'zorla_https' => false /* SSL (H6) çalışınca true */, 'anahtar' => '…40+ rastgele karakter…',
                 'github' => 'https://github.com/KULLANICI/DEPO'],
'veritabani' => ['sunucu' => 'localhost', 'port' => 3306,
                 'ad' => 'u123456789_ajanda', 'kullanici' => 'u123456789_ajanda', 'sifre' => '…'],
'posta'      => ['surucu' => 'smtp', 'gonderen_eposta' => 'ajanda@ALANADI.COM', 'gonderen_ad' => 'Günlük Ajanda',
                 'smtp_sunucu' => 'smtp.hostinger.com', 'smtp_port' => 465,
                 'smtp_kullanici' => 'ajanda@ALANADI.COM', 'smtp_sifre' => '…', 'smtp_guvenlik' => 'ssl'],
'yasal'      => ['sorumlu_ad' => 'Ad Soyad', 'iletisim_eposta' => 'iletisim@ALANADI.COM', 'guncelleme' => '…'],
'guvenilir_vekiller' => [],
```

- **E-posta hesabı:** sol menü/hPanel → **Emails → Email Accounts** → alan adınız için `ajanda@ALANADI.COM` hesabı oluşturun (hPanel e-posta planınıza bağlı olabilir; hPanel'de kontrol edin). `gonderen_eposta` ve `smtp_kullanici` bu **tam adres**, `smtp_sifre` o hesabın şifresidir.
- **SMTP:** Hostinger belgesine göre giden sunucu `smtp.hostinger.com`; önerilen **SSL, port 465** (`smtp_port` 465 + `smtp_guvenlik` `ssl`). Sorun olursa **TLS/STARTTLS, port 587** (`587` + `tls`). Port 25 kapalıdır, kullanmayın. Kendi hesabınıza özel değerler: hPanel → **Emails → Email Accounts → Configuration/Connect apps** (hPanel'de kontrol edin).
- **`guvenilir_vekiller`:** doğrudan Hostinger'da `[]` bırakın. Alan adını Cloudflare vb. üzerinden geçirirseniz bölüm [9](#9-sorun-giderme)'a bakın.
- **`zorla_https`:** önce `false`; H6 bitince `true`.
- Dosyanın izni `640`/`600` olmalı (Dosya Yöneticisi → sağ tık → **Permissions**). Düzenleme sonrası dosyanın `];` ile bittiğini kontrol edin. Tüm anahtarların açıklaması: bölüm [4](#4-configconfigphp-oluşturma).

### H6. SSL (HTTPS)

1. Sol menü → **Security → SSL** → **Install SSL** (ücretsiz SSL). Alan adı Hostinger'a yönlenmemişse kurulum başarısız olur; DNS yayılımını bekleyip yeniden deneyin. Buton yoksa sertifika zaten kurulu olabilir.
2. Aynı sayfada **Force HTTPS** anahtarı varsa açın (Hostinger kurulumdan sonra varsayılan olarak açabilir; kendi hesabınızda kontrol edin).
3. `https://ALANADI.COM` açılır ve kilit geçerliyse `config.php`'de `'zorla_https' => true` yapın (bölüm [7](#7-https)). Sertifika yokken `true` yapmayın.

### H7. Cron Jobs (15 dakikada bir)

Sol menü → **Advanced → Cron Jobs** (ya da **Cron Jobs**) → **Create a New Cron Job**.

- **Hostinger cron saati UTC+0'dır.** Bu uygulama için önemsizdir (veritabanı zaten UTC; her 15 dakikada bir çalışır).
- **Önerilen (Custom):** Tür **Custom**, komut (Git/B2 düzeni; B1'de `public_html` yerine `ajanda` yazın):

  ```
  /usr/bin/php -d memory_limit=256M /home/uXXXXXXXXX/domains/ALANADI.COM/public_html/cron/bildirimler.php
  ```

  Zamanlama: özel ayarla **her 15 dakika** (`*/15 * * * *` karşılığı; "Common options"'ta 15 dakika yoksa elle girin).
- **Basit seçenek (PHP türü):** Tür **PHP**; alan `/usr/bin/php /home/uXXXXXXXXX/` ile önceden dolu gelir, siz yalnızca kalanını yazın: `domains/ALANADI.COM/public_html/cron/bildirimler.php` (B1'de `ajanda`). Bu türde `-d memory_limit=…` verilemez; H2'deki `memory_limit` ayarı yeterli olmalıdır (cron'un PHP'si web'dekiyle aynı ayarı kullanır mı, belgelenmemiş: hPanel'de kontrol edin).
- **Yönlendirme (`>/dev/null 2>&1`) gerekmez;** betik varsayılan olarak sessizdir. Hostinger özel karakterli komutları panelde kabul etmez; gerekirse `.sh` dosyası yöntemi için [Hostinger makalesi](https://www.hostinger.com/support/5646919-how-to-set-up-a-cron-job-with-special-characters-at-hostinger/).
- Kayıtlı cron düzenlenemez; hatalıysa yenisini oluşturup eskisini silin.
- **PHP sürümü kontrolü:** cron'un `/usr/bin/php`'si web'dekinden farklı sürüm olabilir. Bir kez **Custom** `/usr/bin/php -v` işi oluşturun, **Run now** + **View Output** ile sürümün 8.1+ olduğunu görün, sonra silin. 8.1 altındaysa Hostinger PHP sürümüne özel yol sunuyor mu, hPanel'de kontrol edin; yoksa destekten isteyin.
- **Doğrulama:** **Run now** → **View Output** (çıktı boş olabilir, normaldir), sonra `depo/gunluk/cron.log` dosyasında çalıştırma satırı görünmeli. Ayrıntı: [`cron/BENIOKU.md`](cron/BENIOKU.md) ve bölüm [6](#6-cron-hatırlatıcılar-e-posta-özeti-periyodik-sorular-temizlik).

### H8. İlk yönetici

1. Sitede **Hesap aç** ile kayıt olun, e-postadaki bağlantıyla doğrulayın (e-posta gelmiyorsa bölüm [9, E-posta gelmiyor](#9-sorun-giderme)).
2. **SSH varsa** (Hostinger'da "Premium Web ve üstü" planlarda; Single planlarda yok; planınızda var mı hPanel'de kontrol edin: Dashboard → **Advanced → SSH Access** → **Enable**; bağlantı komutu, kullanıcı ve port o sayfada yazar, port genellikle 65002):

   ```
   cd /home/uXXXXXXXXX/domains/ALANADI.COM/public_html   # B1'de: .../ajanda
   # Özel dizin düzeninde de aynı komut: betik ../ajanda-ozel/config.php'yi kendisi bulur
   php veritabani/yonetici-yap.php eposta@ornek.com
   ```
3. **SSH yoksa:** phpMyAdmin → veritabanınız → **SQL** sekmesi:

   ```sql
   UPDATE kullanicilar SET rol = 'yonetici', durum = 'aktif' WHERE eposta = 'eposta@ornek.com';
   ```

   "1 satır etkilendi" demeli (adres küçük harfle saklanır). Ayrıntı: bölüm 5 (İlk yönetici).
4. Çıkış yapıp yeniden girin; sol menüde **Yönetim** görünür.

### H9. Yayın sonrası

[Bölüm 8'deki kontrol listesini](#8-yayın-sonrası-kontrol-listesi) eksiksiz uygulayın; özellikle `/config/config.php`, `/depo/gunluk/…`, `/veritabani/sema.sql`, `/app/…`, `/.git/HEAD` adreslerinin 403/404 verdiğini, gerçek e-posta gönderimini ve `cron.log`'u kontrol edin. Sorunlarda bölüm [9](#9-sorun-giderme) (günlükler `depo/gunluk/` altındadır; B1'de `ajanda/depo/gunluk/`).

---

## 1. Gereksinimler

| Gereksinim | Değer |
|---|---|
| PHP | **8.1 ya da üstü** (panelde "PHP sürümü seç" / MultiPHP Manager). |
| PHP eklentileri | `pdo_mysql`, `mbstring`, `fileinfo` (dosya türü doğrulama), `openssl` (SMTP için TLS), `json`, `ctype`. `curl` isteğe bağlıdır (yoksa GitHub yıldız sayısı için `allow_url_fopen` kullanılır). `intl` **gerekmez**. |
| Veritabanı | **MariaDB 10.4+** ya da **MySQL 5.7+** (en rahatı MariaDB 10.4+ / MySQL 8). Karakter kümesi `utf8mb4`. |
| Web sunucusu | **Apache 2.4** + `mod_rewrite`; klasör içi `.htaccess`'lerin çalışması için `AllowOverride All` (paylaşımlı hostinglerde genellikle zaten açıktır). nginx ise bu belgedeki `.htaccess` korumaları yerine eşdeğer kurallar yazılmalıdır (kapsam dışı). |
| `upload_max_filesize` | **en az 5M** (tek dosya sınırı 5 MB) |
| `post_max_size` | **en az 6M** |
| `memory_limit` | web için 128M, **cron (komut satırı PHP) için en az 128M**; cron satırında `-d memory_limit=256M` verilebilir (bkz. 6). |
| Cron | 15 dakikada bir çalışan bir görev (daha seyrek olursa hatırlatıcılar o kadar gecikir). |
| HTTPS | Geçerli sertifika (Let's Encrypt / AutoSSL yeterli). |
| SMTP | Giden e-posta için bir SMTP hesabı (hostingin kendi posta sunucusu ya da Gmail "uygulama şifresi"). |

PHP ayarlarını nereden değiştireceğiniz hostinge göre değişir: cPanel'de **MultiPHP INI Editor** ya da **Select PHP Version → Options**; Plesk'te **PHP Ayarları**. Bulamazsanız belge köküne (`public_html` ya da `public/`) şu içerikle bir `.user.ini` dosyası koyun (PHP-FPM/CGI'da çalışır, değişiklik birkaç dakikada yansır):

```
upload_max_filesize = 8M
post_max_size = 10M
memory_limit = 128M
```

> `.htaccess` içine `php_value ...` **yazmayın**: PHP-FPM/CGI kullanan hostinglerde 500 hatası verir.

---

## 2. Dosyaları yükleme

Önce depoyu bilgisayarınızda hazırlayın (`git clone` ya da ZIP). Hostinge FTP/SFTP ile (FileZilla vb.) yüklenir.

### Yüklenmeyecekler

| Yükleme | Neden |
|---|---|
| `.git/` | Depo geçmişi; hostingte işe yaramaz, sızması ciddi bir açıktır. |
| `config/config.php` (yerel kopyanız) | Yerel veritabanı/SMTP sırları içerir. Hostingte **yeni** bir tane oluşturulur (bölüm 4). |
| `depo/` içindeki **dosyalar** (günlükler, oturumlar, yüklemeler, önbellek) | Yerel veri; hostinge taşınmaz. Yalnızca dizinler ve `.htaccess` / `.gitkeep` dosyaları gider (aşağıya bakın). |
| `veritabani/gelistirme-tohum.php` | Yalnızca geliştirme içindir (yine de komut satırı + geliştirme ortamı dışında çalışmaz). |
| `CLAUDE.md`, `KURULUM.md` | Geliştirme belgeleri; yüklenirse de sunulmaz ama gerekmez. |
| Varsa sınama / yedek / `*.log` dosyaları | |

Yüklenecek her şey: `app/`, `config/` (yalnızca `config.ornek.php`), `cron/`, `depo/` (boş alt dizinler ve `.htaccess`'ler), `lib/`, `public/`, `veritabani/`, kökteki `.htaccess`.

`depo/` altında şu dizinlerin **var olması** gerekir (depoda `.gitkeep` ile gelir): `depo/gunluk`, `depo/oturumlar`, `depo/yuklemeler`, `depo/onbellek`. FTP istemciniz boş dizinleri atlarsa elle oluşturun.

### Senaryo A (önerilen): belge kökü `public/` olarak ayarlanabiliyor

cPanel'de **Domains** (ya da "Addon Domains") bölümünde alan adının **Document Root** alanını `.../ajanda/public` yapabilirsiniz; Plesk'te **Hosting Ayarları → Belge kökü**.

```
/home/KULLANICI/ajanda/          ← bütün depo buraya (web'den ERİŞİLEMEZ)
    app/  config/  cron/  depo/  lib/  veritabani/  public/
/home/KULLANICI/ajanda/public/   ← alan adının belge kökü
```

Bu en güvenli düzendir: uygulama kodu, `config.php`, yüklenen dosyalar ve SQL dosyaları belge kökünün **dışında** kalır; yalnızca `public/` yayınlanır. Kök `.htaccess` kullanılmaz (hiç devreye girmez).

### Senaryo B1: belge kökü `public_html` sabit; kodu belge kökünün dışına koyabiliyorsunuz

FTP girişiniz `public_html`'in bir üst dizinine (ev dizini) erişiyorsa:

```
/home/KULLANICI/ajanda/          ← app/ config/ cron/ depo/ lib/ veritabani/ (public/ HARİÇ)
/home/KULLANICI/public_html/     ← public/ dizininin İÇERİĞİ (index.php, .htaccess, assets/)
/home/KULLANICI/public_html/kok.php   ← elle oluşturulur (aşağıda)
```

1. `public/` dizininin **içindekileri** (dizinin kendisini değil; **gizli `.htaccess` dosyası dahil**) `public_html/`'e yükleyin.
2. Geri kalanını `/home/KULLANICI/ajanda/` altına yükleyin.
3. `public_html/kok.php` adlı, uygulamanın bulunduğu dizini söyleyen bir dosya oluşturun:

```php
<?php return '/home/KULLANICI/ajanda';
```

`public/index.php` önce `public/` dizininin bir üstünde `app/` arar; bulamazsa `kok.php`'ye bakar (bu dosya depoya girmez, `.gitignore`'dadır). Tam yolu bilmiyorsanız cPanel Dosya Yöneticisi'nde `ajanda` dizininin yolu görünür.

### Senaryo B2: yalnızca `public_html` kullanılabiliyor (üstüne çıkılamıyor)

Bütün depoyu (yüklenmeyecekler hariç) `public_html/` içine yükleyin. Kökteki `.htaccess` her isteği `public/` içine yönlendirir ve uygulama dizinlerini kapatır:

```
/home/KULLANICI/public_html/
    .htaccess  app/  config/  cron/  depo/  lib/  veritabani/  public/
```

Bu `.htaccess`'in yaptıkları ve nedenleri:

| Kural | Neden |
|---|---|
| `Options -Indexes` | Dizin listesi gösterilmez. |
| `RewriteRule ^\.well-known/ - [L]` | AutoSSL / Let's Encrypt alan doğrulaması belge kökündeki `/.well-known/` altına dosya koyar; yönlendirilirse sertifika alınamaz. |
| `^(app\|config\|depo\|lib\|veritabani\|cron)(/\|$)` → 403 | Kaynak kodu, **şifrelerin olduğu `config/config.php`**, yüklenen dosyalar, PHPMailer, SQL şeması ve cron betiği doğrudan açılamaz. `[NC]` ile büyük/küçük harf değiştirerek de atlatılamaz. |
| `^(.*/)?\.(git\|ht)` → 403 | `.git/` (tüm kaynak geçmişi), `.gitignore`, `.htaccess`, `.htpasswd`. |
| `RewriteCond %{DOCUMENT_ROOT}/public/$1 -f` + `public/$1` | İstenen dosya `public/` içinde gerçekten varsa (CSS, JS) o sunulur. |
| Son kural → `public/index.php` | Geri kalan her şey (kökteki `CLAUDE.md`, `KURULUM.md` dahil) ön denetleyiciye gider; dosya olarak **hiçbir zaman** sunulmaz, bilinmeyen yol 404 olur. |

> **Uyarı:** B2'de güvenlik tamamen `.htaccess`'in çalışmasına bağlıdır. Hosting `AllowOverride None` ise ya da nginx ise `.htaccess` yok sayılır ve `config/config.php` indirilebilir hale gelir. Yayından sonra bölüm 8'deki kontrolleri **mutlaka** yapın; `/config/config.php` 403/404 vermiyorsa B2'yi kullanmayın, destek isteyin ya da A / B1'e geçin.

### Dizin izinleri

- Dizinler `755`, dosyalar `644` (varsayılan).
- `depo/gunluk`, `depo/oturumlar`, `depo/yuklemeler`, `depo/onbellek` **PHP'nin yazabileceği** dizinler olmalıdır. Çoğu hostingte `755` yeterlidir (PHP sizin kullanıcınızla çalışır); yazma hatası görürseniz `775` deneyin. **`777` vermeyin.**
- `config/config.php`: `640` ya da `600`.

---

## 3. Veritabanı

1. cPanel → **MySQL® Databases** (Plesk → Veritabanları): bir **veritabanı** oluşturun (ör. `kullanici_ajanda`), bir **veritabanı kullanıcısı** oluşturun (güçlü şifre), kullanıcıyı veritabanına **tüm yetkilerle** ekleyin. Hostingler adlara kullanıcı önekini kendiliğinden ekler; **tam adı** not alın.
2. **phpMyAdmin**'i açın, soldan oluşturduğunuz **boş** veritabanını seçin, **İçe Aktar** (Import) sekmesinde sırayla:
   1. `veritabani/sema.sql` (tablolar) – karakter kümesi **utf-8** kalsın,
   2. `veritabani/ornek-veri.sql` (hazır eklenti türleri ve asistan şablonları).
   Her ikisinde de "Tamam" mesajı görmelisiniz. Dosya büyük gelirse sıkıştırıp (`.zip`) yükleyebilirsiniz.
3. **Yeni kurulumda göçler (`veritabani/gocler/`) GEREKMEZ.** Şema doğrulaması: `sema.sql`, `veritabani/gocler/001…006` göçlerinin uygulandığı eski bir şemayla (Aşama 6 öncesi) karşılaştırıldı; tablolar, sütunlar, dizinler ve kısıtlar aynıdır. `ornek-veri.sql` tekrar çalıştırılabilir (var olanı yeniden eklemez).
4. İçe aktarma "Cannot add foreign key" / "generated column" benzeri bir hata verirse bölüm 9'daki "Veritabanı sürümü" başlığına bakın.

### Mevcut (eski) bir kurulumu güncelleme

Yalnızca **önceden kurulu** bir veritabanı için. Önce yedek alın (bölüm 10). Sonra `veritabani/gocler/BENIOKU.md`'deki sırayla, phpMyAdmin'de **SQL** sekmesine ilgili dosyanın içeriğini yapıştırarak:

`001-hatirlatici-tetik.sql` → `001b-tetik-doldur.php` (PHP; SSH ile `php veritabani/gocler/001b-tetik-doldur.php`, bir kez; cron'u ilk çalıştırmadan önce) → `002` → `003` → `004` → `005` (bir kez) → `006` → `ornek-veri.sql`.

SSH yoksa ve kurulum Aşama 6'dan eskiyse en temiz yol: veriyi dışa aktarıp yeni şemayla yeniden kurmaktır; 001b'yi çalıştıracak başka yol yoktur.

---

## 4. `config/config.php` oluşturma

`config/config.ornek.php` dosyasını **hostingte** `config/config.php` adıyla kopyalayıp (Dosya Yöneticisi → Copy) düzenleyin (Dosya Yöneticisi'nde **Edit**). Bu dosya git'e girmez, sırlar içerir.

| Anahtar | Ne işe yarar | Üretimde değer |
|---|---|---|
| `uygulama.ad` | Tanıtım sayfasında marka adı. | İstediğiniz ad. |
| `uygulama.url` | Sitenin mutlak adresi; e-postalardaki bağlantılar ve HTTPS yönlendirmesi bundan üretilir. | `https://alanadiniz.com` (sonunda `/` yok) |
| `uygulama.ortam` | `uretim`: hata ayrıntısı gösterilmez, "günlük" posta sürücüsü reddedilir. `gelistirme`: yalnızca yerel. | **`uretim`** |
| `uygulama.zorla_https` | `true`: HTTP istekleri HTTPS'e 301 ile gider, çerez her zaman `Secure` olur. | HTTPS çalışınca **`true`** (bölüm 7). Önce `false`. |
| `uygulama.anahtar` | Uygulama anahtarı yer tutucusu; şu an kodda **kullanılmıyor**, yine de rastgele uzun bir dize yazın. | Rastgele 40+ karakter. |
| `uygulama.github` | Tanıtım sayfasındaki GitHub bağlantısı ve yıldız sayısı (depo **herkese açık** olmalı). | `https://github.com/KULLANICI/DEPO`; boşsa GitHub öğeleri hiç çıkmaz. |
| `depo_yolu` (üst düzey) | Yüklemeler, oturumlar, günlükler, önbellek ve cron kilidinin kök dizini; mutlak yol. Yoksa uygulama kökündeki `depo/`. Alt klasörler ilk kullanımda 0750 ile açılır. | Git/B2'de `__DIR__ . '/depo'` (config `ajanda-ozel/`'deyken); yerelde yazmayın. |
| `uygulama.github_api` | Yalnızca sınama için API adresi. | **Yazmayın.** |
| `veritabani.sunucu` | Veritabanı sunucusu. | Çoğu hostingte `localhost` (ya da `127.0.0.1`); panel farklı bir sunucu adı veriyorsa o. |
| `veritabani.port` | | `3306` |
| `veritabani.ad` / `kullanici` / `sifre` | Bölüm 3'te oluşturduğunuz **tam** ad, kullanıcı, şifre. | |
| `posta.surucu` | `smtp`: gerçek gönderim. `gunluk`: yalnızca geliştirme (üretimde gönderim **reddedilir**, kayıt/şifre sıfırlama çalışmaz). | **`smtp`** |
| `posta.gonderen_eposta` | "Kimden" adresi. SMTP hesabınızın kendi adresi olmalı (yoksa spam/reddedilme). | `ajanda@alanadiniz.com` |
| `posta.gonderen_ad` | "Kimden" adı. | `Günlük Ajanda` |
| `posta.smtp_sunucu` | Giden posta sunucusu. | Hosting: genellikle `mail.alanadiniz.com`; Gmail: `smtp.gmail.com` |
| `posta.smtp_port` | | `587` (STARTTLS) ya da `465` (SSL) |
| `posta.smtp_kullanici` / `smtp_sifre` | SMTP hesabı. Hosting: e-posta hesabının tam adresi ve şifresi. **Gmail:** ana şifre değil, 2 adımlı doğrulama açıkken oluşturulan **uygulama şifresi** (Google Hesabı → Güvenlik → Uygulama şifreleri). | |
| `posta.smtp_guvenlik` | `tls` (STARTTLS, 587), `ssl` (örtük TLS, 465), `''` (şifresiz; **yalnızca yerel sınama**). Yazılmazsa kapı numarasından seçilir. | `tls` ya da `ssl` |
| `yasal.sorumlu_ad` | `/kullanim-sartlari` ve `/kvkk` sayfalarındaki veri sorumlusu adı. | Gerçek adınız. |
| `yasal.iletisim_eposta` | Aynı sayfalardaki iletişim adresi. | Gerçek, okunan bir adres. |
| `yasal.guncelleme` | Metinlerin güncelleme tarihi. | Yayın tarihi. |
| `guvenilir_vekiller` | Site bir ters vekil/CDN (ör. Cloudflare) arkasındaysa onun IP/CIDR listesi; istemci IP'si (hız sınırı) için gerekir. | Doğrudan yayında **`[]`** (boş). Yanlış doldurmak hız sınırını aşılabilir kılar. |
| `recaptcha.site_anahtari` / `gizli_anahtar` | Google reCAPTCHA v2 anahtarları (kayıt ve şifremi unuttum formları). https://www.google.com/recaptcha/admin → yeni site → tür **Challenge (v2) → "I'm not a robot"** → alan adınızı ekleyin → iki anahtarı **sunucudaki** `ajanda-ozel/config.php`'ye yazın (depoya girmez). İkisinden biri boşsa reCAPTCHA kapalıdır. Yerel deneme için Google'ın sınama anahtarları `config.ornek.php`'de. | İsteğe bağlı, önerilir. |
| `bot.kayit_saatlik` | Bütün site için saatte en çok başarılı kayıt (IP'den bağımsız). | `30` |
| `posta.gunluk_sinir` | Bütün siteden bir UTC gününde gönderilecek en çok e-posta (cron özetleri dahil); dolunca gönderilmez, günlüğe yazılır. `0` = sınırsız. | `300` (hosting SMTP kotasının altında olmalı) |
| `hiz_siniri.*` | IP başına hız sınırları (`eylem => [en çok deneme, pencere sn]`): `kayit`, `sifirlama`, `dogrulama`, `eposta_degistir`. | Varsayılanlar yeterli; anahtar hiç yazılmazsa varsayılanlar geçerli. |
| `kota.*` | Kullanıcı başına sınırlar: `not` 20000, `liste` 50, `bolum` 30, `tur` 50, `not_eklenti` 30, `metin_mb` 5. | Varsayılanlar; hosting disk alanına göre kısılabilir. |
| `yukleme.*` | `bagsiz_en_cok_dosya` 20, `bagsiz_en_cok_mb` 50 (nota bağlanmamış dosyalar), `kota_mb` 200 (kullanıcının tüm dosyaları). Tek dosya sınırı 5 MB koda gömülüdür. | Hosting diskine göre `kota_mb` düşürün. |
| `cron.butce_sn` | Cron çalışması en çok kaç saniye sürsün; dolunca kalan işler sonraki çalıştırmaya kalır. | `240` (hostingin komut süresi sınırı daha kısaysa onun altında). |
| `bildirim.saatsiz_saat` | Saatsiz (tüm gün) notlarda "tam zamanında" hatırlatıcının yerel saati. Örnekte yoktur; istenirse `'bildirim' => ['saatsiz_saat' => '09:00']` eklenir. | `09:00` (varsayılan) |

Üretim için asgari örnek:

```php
'uygulama'   => ['ad' => 'Günlük Ajanda', 'url' => 'https://alanadiniz.com', 'ortam' => 'uretim',
                 'zorla_https' => false /* HTTPS sonrası true */, 'anahtar' => '…rastgele…', 'github' => 'https://github.com/KULLANICI/DEPO'],
'veritabani' => ['sunucu' => 'localhost', 'port' => 3306, 'ad' => 'kullanici_ajanda', 'kullanici' => 'kullanici_ajanda', 'sifre' => '…'],
'posta'      => ['surucu' => 'smtp', 'gonderen_eposta' => 'ajanda@alanadiniz.com', 'gonderen_ad' => 'Günlük Ajanda',
                 'smtp_sunucu' => 'mail.alanadiniz.com', 'smtp_port' => 587, 'smtp_kullanici' => 'ajanda@alanadiniz.com',
                 'smtp_sifre' => '…', 'smtp_guvenlik' => 'tls'],
'yasal'      => ['sorumlu_ad' => 'Ad Soyad', 'iletisim_eposta' => 'iletisim@alanadiniz.com', 'guncelleme' => '10 Aralık 2026'],
```

(Örnek dosyadaki diğer bölümleri silmeyin; yukarıdaki yalnızca değiştirilmesi zorunlu olanları gösterir. Dosya `return [ ... ];` ile biten geçerli bir PHP dizisi olmalıdır; tırnak/virgül hatası beyaz sayfa/500 verir.)

---

## 5. İlk yönetici

Yönetim paneline giren ilk hesap panelden atanamaz (bilinçli güvenlik kararı):

1. Sitede **Hesap aç** ile normal kayıt olun, e-postanıza gelen bağlantıyla doğrulayın.
2. Hesabı yönetici yapın:
   - **SSH varsa:** `php veritabani/yonetici-yap.php eposta@ornek.com` (uygulamanın kök dizininde; hesap askıdaysa etkinleştirir).
   - **SSH yoksa:** phpMyAdmin → veritabanı → **SQL** sekmesi:
     ```sql
     UPDATE kullanicilar SET rol = 'yonetici', durum = 'aktif' WHERE eposta = 'eposta@ornek.com';
     ```
     "1 satır etkilendi" demeli (0 ise e-posta yazımı yanlıştır; adres küçük harfle saklanır).
3. Çıkış yapıp yeniden girin; sol menüde **Yönetim** görünür (`/yonetim/kullanicilar`).

---

## 6. Cron (hatırlatıcılar, e-posta özeti, periyodik sorular, temizlik)

cPanel → **Cron Jobs** (Plesk → Zamanlanmış Görevler). Sıklık: **her 15 dakika** (`*/15 * * * *`). Komut:

```
/usr/local/bin/php -d memory_limit=256M /home/KULLANICI/ajanda/cron/bildirimler.php >/dev/null 2>&1
```

- **PHP yolu hostinge göre değişir.** Cron sayfası genellikle örnek verir. Yaygın olanlar: `/usr/local/bin/php`, `/usr/bin/php`, cPanel EasyApache için `/opt/cpanel/ea-php81/root/usr/bin/php` (`ea-php82`, `ea-php83` …). SSH varsa `which php` ve `php -v` ile bulunur. Sürüm **8.1+** olmalıdır; komut satırı PHP'si web'dekinden farklı olabilir.
- Betik yolu: senaryo A/B1'de `/home/KULLANICI/ajanda/cron/bildirimler.php`, B2'de `/home/KULLANICI/public_html/cron/bildirimler.php`.
- `>/dev/null 2>&1` cron'un her çalıştırmada e-posta atmasını engeller; sonuç ve hatalar zaten `depo/gunluk/cron.log`'a yazılır.
- Cron web'den çağrılırsa 404 verir; tek örnek çalışır (`flock`), tekrar çalıştırmak zararsızdır.
- **Doğrulama:** ilk çalışma saatinden sonra `depo/gunluk/cron.log` (Dosya Yöneticisi ile) açılır ve düzenli çalıştırma satırları görülür. SSH ile elle: `php cron/bildirimler.php --ayrinti`.
- Cron'u sürekli hata veriyorsa bölüm 9'a bakın.

---

## 7. HTTPS

1. cPanel → **SSL/TLS Status** → alan adınız için **Run AutoSSL** (Plesk → Let's Encrypt). Birkaç dakika içinde sertifika gelir.
2. `https://alanadiniz.com` açılıyor ve tarayıcı kilidi geçerliyse `config/config.php`'de `uygulama.url`'nin `https://…` olduğunu doğrulayın ve **`'zorla_https' => true`** yapın. (Sertifika yokken `true` yapmayın: siteye girilemez.)
3. `http://alanadiniz.com`'un otomatik `https`'e yönlendiğini doğrulayın. Yönlendirme döngüsü olursa site CDN/vekil arkasındadır: önce `guvenilir_vekiller`'i doldurun (bölüm 9).

---

## 8. Yayın sonrası kontrol listesi

**Sızıntı kontrolü (tarayıcıdan, `https://alanadiniz.com` + yol; hepsi 403 ya da 404 vermeli, içerik görünmemeli):**

- [ ] `/config/config.php`
- [ ] `/config/config.ornek.php`
- [ ] `/depo/gunluk/uygulama.log`
- [ ] `/depo/yuklemeler/`
- [ ] `/veritabani/sema.sql`
- [ ] `/app/yollar.php`
- [ ] `/.git/HEAD`
- [ ] `/cron/bildirimler.php`
- [ ] `/lib/PHPMailer/src/PHPMailer.php`
- [ ] `/CLAUDE.md` ve `/KURULUM.md` (404)
- [ ] `/.htaccess` (403/404; içeriği görünmemeli)

**İşlev kontrolü:**

- [ ] Ana sayfa ve Giriş açılıyor; CSS/JS yükleniyor (görünüm bozuk değil).
- [ ] **Kayıt** → doğrulama e-postası gelir (spam klasörüne de bakın) → bağlantı → hesap doğrulanır → giriş yapılır.
- [ ] **Şifremi unuttum** → e-posta gelir → yeni şifre belirlenir → girişte yeni şifre geçerli.
- [ ] Bir not oluştur, eklenti ekle, ana tarih seç; sayfayı yenileyince kalıcı.
- [ ] **Dosya yükle** (eklenti türü "Döküman") ve indir; 5 MB'a yakın bir dosya geçer, 6 MB'lık red edilir.
- [ ] `depo/gunluk/cron.log` düzenli satırlar içeriyor (bölüm 6).
- [ ] **E-posta özeti:** Ayarlar → Bildirimler'den özeti aç, gönderim saatini şimdiye yakın yap, yarın/bugün tarihli görev ekle → bir sonraki cron'dan sonra özet e-postası gelir.
- [ ] **Hatırlatıcı:** yakın saatli bir nota hatırlatıcı ekle → zilde bildirim belirir.
- [ ] **Yönetim paneli** (`/yonetim/kullanicilar`) yalnızca yöneticiye açık; yönetici olmayan hesapta 403/404.
- [ ] **Tarayıcı bildirimi** izni isteniyor ve veriliyor; site açıkken bildirim görünüyor.
- [ ] **Kanban'da gerçek fare sürüklemesi** (kartı başka sütuna bırak) ve kartın ok düğmeleri çalışıyor.
- [ ] **Telefonda** Takvim (Gün/Hafta/Ay) ve menü çekmecesi kullanılabilir; dokunma hedefleri rahat.
- [ ] **GitHub yıldız sayısı** tanıtım sayfasında görünüyor (depo herkese açıksa; görünmüyorsa sunucunun dış bağlantıya izin verip vermediğine bakın; sayı hata olunca gizlenir, sayfa bozulmaz).
- [ ] HTTPS: adres çubuğunda kilit; HTTP → HTTPS yönlendirmesi; çerez `Secure` (tarayıcı geliştirici araçları → Application → Cookies).

---

## 9. Sorun giderme

**Her sorunda ilk bakılacak yer:** `depo/gunluk/` altındaki `uygulama.log` ve `php.log` (Dosya Yöneticisi ile). Üretimde ekrana hata ayrıntısı **basılmaz**.

| Belirti | Olası neden / çözüm |
|---|---|
| **500 Internal Server Error** (her sayfada) | Önce `depo/gunluk/uygulama.log`. Dosya hiç yoksa: `.htaccess` hatası (aşağıya bakın), `depo/gunluk` yazılamıyor, PHP < 8.1 ya da eksik eklenti. |
| **500, günlükte "Yapılandırma dosyası bulunamadı"** | `config/config.php` yok ya da yanlış yerde (B1'de `kok.php` yolunu kontrol edin). |
| **Beyaz sayfa** | `config.php`'de PHP söz dizimi hatası (tırnak/virgül/`];`). Hosting panelinde PHP hata günlüğüne (`error_log`) bakın; ya da yerelde `php -l config/config.php`. |
| **"Kurulum hatası: uygulama dizini bulunamadı"** | B1'de `public_html/kok.php` yok ya da yolu yanlış (`return '/home/KULLANICI/ajanda';`). |
| **`.htaccess` yüzünden 500** | Hostingte `Options` yönergesi izinli değil (`AllowOverride Options` kapalı). `public/.htaccess` (ve B2'de kök `.htaccess`) içindeki **`Options -Indexes` satırlarını** (`<IfModule mod_autoindex.c>` bloklarını) silin; geri kalanı çalışır. Dizin listesi zaten bu uygulamada kapalıdır (her istek `index.php`'ye gider). |
| Sayfalar 404 (ana sayfa dışında) | `mod_rewrite` ya da `.htaccess` çalışmıyor; hosting desteğine `AllowOverride All`'u sorun. Senaryo B'de `.htaccess` dosyasının (gizli dosya) gerçekten yüklendiğini kontrol edin. |
| **E-posta gelmiyor** | `posta.surucu` `smtp` olmalı; `smtp_sunucu/port/guvenlik/kullanici/sifre`'yi doğrulayın; `uygulama.log`'da "E-posta gönderilemedi (…)" satırı nedeni yazar (kimlik doğrulama, bağlantı zaman aşımı, sertifika). Gönderen adresi SMTP hesabınızla aynı alan adından olmalı; spam klasörüne bakın. Bazı hostingler 25/465/587 kapılarını dış sunucular için kapatır: hostingin kendi SMTP'sini kullanın. Gmail: uygulama şifresi gerekir. Üretimde `gunluk` sürücüsü **göndermez**. |
| **Cron çalışmıyor** | `depo/gunluk/cron.log` hiç yazılmıyorsa komut yolu yanlıştır: PHP yolunu ve betik yolunu mutlak yazın; cron sayfasında "çıktıyı e-postaya gönder" açıkken `>/dev/null`'u geçici kaldırıp gelen e-postadaki hataya bakın. `memory_limit` hatası → `-d memory_limit=256M`. Günlükte "Başka bir örnek çalışıyor, çıkıldı" yazıyorsa önceki çalışma sürüyordur, bekleyin (`depo/gunluk/bildirimler.kilit` dosyasını silmeyin); "Kilit dosyası açılamadı" yazıyorsa `depo/gunluk` yazılabilir değildir. |
| **Saatler yanlış** | Veritabanında her şey UTC tutulur, ekranda kullanıcının saat diliminde görünür. Kullanıcı Ayarlar → Bildirimler'den **saat dilimini** (varsayılan Europe/Istanbul) doğru seçmeli. Sunucunun saatine bağlı değildir. |
| Dosya yüklenmiyor | `upload_max_filesize ≥ 5M`, `post_max_size ≥ 6M` (bölüm 1); `depo/yuklemeler` yazılabilir mi; `fileinfo` eklentisi açık mı. Yalnızca pdf, png, jpg, webp, docx, txt kabul edilir. |
| Oturum hemen düşüyor / giriş yapılamıyor | `depo/oturumlar` yazılabilir olmalı. `zorla_https` açıkken site HTTP'den açılıyorsa çerez gitmez; HTTPS kullanın. |
| **HTTPS yönlendirme döngüsü** | TLS bir CDN/ters vekilde sonlanıyor: PHP isteği HTTP görür. `config.php`'de `guvenilir_vekiller`'e vekilin IP/CIDR'sini yazın (böylece `X-Forwarded-Proto` kabul edilir) ya da geçici `zorla_https => false`. |
| **Veritabanı sürümü** (içe aktarmada FK / "generated column" hatası) | `eklenti_turleri` tablosu bir üretilmiş (VIRTUAL) sütun ve üzerinde benzersiz dizin kullanır. MariaDB 10.4+ ve MySQL 8'de sorunsuzdur; **MySQL 5.7'de** (ana sütun üzerinde `ON DELETE CASCADE` yabancı anahtar + dizinli sanal sütun birlikteliği) hata verebilir ve bu makinede 5.7'de **denenmemiştir**. Hosting MySQL 5.7 veriyorsa panelden MariaDB 10.4+ ya da MySQL 8 sürümünü seçin; seçenek yoksa hata mesajını kaydedip geliştiriciye bildirin. |
| Girişte "çok fazla deneme" | 15 dakikada 5 hatalı giriş sonrası beklemek gerekir. Hata sürüyorsa `giris_denemeleri`/`hiz_kayitlari` tablolarında ilgili satırlar silinebilir. |
| GitHub yıldız sayısı görünmüyor | Depo herkese açık değil/adres yanlış ya da hosting dış HTTPS bağlantısını engelliyor; sayı hata olunca gizlenir (5 dakika yeniden denenmez). `depo/onbellek/github.json` silinerek zorlanabilir. |

---

## 10. Yedekleme

- **Veritabanı:** phpMyAdmin → veritabanını seçin → **Dışa Aktar** (Export) → "Hızlı", biçim SQL → indirin. Düzenli (haftalık) alın; cPanel **Backup** sayfası da tam yedek verir.
- **Yüklenen dosyalar:** `depo/yuklemeler/` (özel dizin düzeninde `ajanda-ozel/depo/yuklemeler/`) dizinini FTP ile indirin. Dosya adları rastgeledir, eşleşme veritabanındaki `yuklemeler` tablosundadır: **ikisi birlikte** yedeklenmelidir.
- **Yapılandırma:** `config/config.php` dosyasını güvenli bir yerde (parola yöneticisi, şifreli arşiv) saklayın; depoda yoktur.
- **Geri yükleme:** boş veritabanına dışa aktarılan `.sql` içe aktarılır, `depo/yuklemeler/` aynı yere geri konur. Aynı sürümün kodu yüklenir.
- `depo/gunluk/`, `depo/oturumlar/`, `depo/onbellek/` yedeklenmez (geçici/yeniden üretilebilir).
