# CLAUDE.md — Günlük Ajanda Takip Sistemi

> **Yönetim:** Kararlar "yönetici" sohbetinde kullanıcıyla onaylanıp buraya işlenir. Her sohbet ve her alt ajan işe başlamadan bu dosyayı okur.
> Burada yazmayan **büyük** bir tasarım/kapsam kararı gerekiyorsa kendin seçme; yöneticiye/kullanıcıya seçenek sun.
> Bu dosya 2026-12-09'da **baştan yazıldı** (proje sıfırdan yeniden yazılıyor). Eski ön yüz git'te `eski-on-yuz` etiketinde durur; yalnızca örnek olarak bakılır, kod oradan körü körüne taşınmaz.

## 1. Proje
Üniversite ders projesi. Kullanıcı **kısa notlar** alır ("Mat101 ödev", "Üniversite etkinliği", "Yılbaşı Discord"); notun geri kalan her şeyi **eklenti** olarak eklenir. Notlar listelerde toplanır, Liste / Kanban / Zaman çizelgesi ve Takvim ile görülür; Gelen Kutusu bugünü ve yaklaşanları hatırlatır, bildirim gönderir. **Asistan** soru sorarak not oluşturur.
Örnek alınan uygulama: TickTick (etkileşim ve düzen). **Görsel kimlik bizimdir** (§9); TickTick'in görselleri, renkleri, ikonları kopyalanmaz.

**Ders şartları (zorunlu, atlanırsa proje geçersiz):** tamamı PHP · **MySQL** · **Yönetim paneli** · internette (hosting) çalışır.

## 2. Kavramlar ve kurallar
- **Not (çekirdek):** `başlık` (kısa, en çok 120 karakter, tek satır) + `oluşturma tarihi` (otomatik). Düzen bilgisi de çekirdektedir: `liste`, `bölüm`, `önemli` işareti, `tamamlandı`, `silindi` (çöp), `sıra`.
  Başka **hiçbir içerik** çekirdekte değildir; açıklama, tarih, konum, para vb. **eklentidir**. Etiket sistemi **yok** (eklentiler bu işi görür).
- **Eklenti türü:** kullanıcının nota ekleyebildiği alan tanımı: `ad` + `veri tipi` (+ ayarlar). Hazır türler herkese gelir (`kullanici_id = NULL`), kullanıcı kendi türünü oluşturur.
  Veri tipleri: `tarih` (tarih, isteğe bağlı saat, isteğe bağlı bitiş) · `metin` (kısa) · `uzun_metin` (açıklama) · `sayi` · `para` · `sure` · `konum` · `baglanti` · `dosya` (yükleme) · `secim` (seçenek listesi) · `evet_hayir`.
  Hazır türler (seed): Tarih, Teslim tarihi, Açıklama, Konum, Harcama (para), Süre, Döküman (dosya), Bağlantı, Ders (metin).
- **Tarihler:** bir notta **birden çok tarih eklentisi** olabilir; biri **ana tarih**tir. Tek tarih eklentisi varsa kendiliğinden ana tarihtir. Takvim, Zaman çizelgesi, Gelen Kutusu ve bildirimler **yalnızca ana tarihi** kullanır. Ana tarihi olmayan not "zamansız"dır (bu görünümlerde çıkmaz). Oluşturma tarihi takvimde gösterilmez.
- **Liste** (arayüzdeki ad: "Liste"; görünümün adı "Liste görünümü"): notların toplandığı yer. `ad` (≤24, kullanıcı içinde benzersiz), `renk`, `ikon`, `bölümler`, `son görünüm`. Her kullanıcının silinemeyen, adı değişmeyen sistem listesi **"Notlar"** vardır; listesiz not oradadır. Liste silinirse notları "Notlar"a düşer, notlar silinmez.
- **Bölüm:** listeye özel; Kanban'da sütun, Liste görünümünde açılır/kapanır başlık. Yeni liste tek bölümle ("Genel") başlar; en az bir bölüm kalır; silinen bölümün notları seçilen bölüme taşınır.
- **Tamamlama bölümden bağımsızdır** (sabit "Bitti" sütunu yok): tamamlanan not kendi bölümünde üstü çizili, bölüm sonunda.
- **Önemli:** Gelen Kutusu'nda görünen notlar = ana tarihi **bugün ile önümüzdeki N gün** arasında olanlar (N kullanıcı ayarı, varsayılan 7) **+** kullanıcının "önemli" işaretlediği notlar (tarihsiz olsa da).
- **Asistan şablonu** (hazır olanlar herkese, kullanıcı kendi şablonunu oluşturur; biz yalnızca kalıp veririz):
  - **Not şablonu:** sıralı sorular; her soru bir eklenti türüne bağlıdır ("Ödev hangi dersin?" → Ders, "Son teslim tarihi ne?" → Teslim tarihi, ana tarih; "Verilen bir döküman var mı?" → Döküman). Başlık kalıbı (`{Ders} ödevi`) ve hedef liste/bölüm taşır. Kullanıcı şablonu seçer, soruları cevaplar (atlanabilir sorular atlanır), not oluşur.
  - **Periyodik soru:** belirli sıklıkta (günlük / haftalık gün+saat) Gelen Kutusu'na düşer, bildirim gider. **Bir cevaplama oturumu = bir not** (kullanıcı kararı 2026-12-11: şablon bir not türü gibidir; sorulan soruların cevapları tek notun eklentileri olur, ör. "Uyku · 9 Ara" → Süre: 7 sa, Uyku kalitesi: İyi) ve şablonun hedef listesine girer.
  - Hazır şablonlar (seed): Ödev (not), Haftalık harcama (periyodik), Uyku düzeni (periyodik).
- **Bildirimler:** site içi (zil + sayaç; site açıkken tarayıcı `Notification` API'si, izin istenerek) **+ e-posta özeti** (cron). Kullanıcı ayarları: e-posta açık/kapalı, sıklık (günlük / haftalık / kapalı), gönderim saati, gün sayısı N, ayrıca not bazında hatırlatıcı (ana tarihten önce X dk/saat/gün). Web Push **yok**.

## 3. Sayfalar
Herkese açık: **Tanıtım** `/` (proje anlatımı, GitHub bağlantısı + yıldız sayısı — GitHub API'den sunucuda çekilip 1 saat önbelleklenir, hata olursa sayı gizlenir; "Hesap aç" çağrısı) · **Kayıt** `/kayit` (e-posta, şifre, şifre tekrarı, kullanım şartları + KVKK onay kutusu) · **Giriş** `/giris` · **E-posta doğrulama** · **Şifremi unuttum / sıfırla** · **Kullanım şartları** `/kullanim-sartlari` · **KVKK aydınlatma metni** `/kvkk` (örnek metin, hukuki danışmanlık değildir).

Uygulama (giriş gerekir; giriş sonrası ilk ekran **Gelen Kutusu**). Sol menü: Yeni Not · Gelen Kutusu · Notlar (altında listeler + "Liste ekle") · Takvim · Ara · Asistan · (altta) Ayarlar · Yönetim (yalnızca yönetici) · Çıkış.
| Sayfa | Yol | İçerik |
|---|---|---|
| Yeni Not | `/yeni-not` | Notion benzeri **boş, geniş sayfa**: üstte büyük başlık girişi; altında eklenti ekleme ("+ Eklenti ekle" ve `/` ile tür seçme), liste seçici. Enter/Kaydet ile kaydeder, sayfada kalır (yeni boş not). "Asistanla oluştur" kısayolu. |
| Gelen Kutusu | `/gelen-kutusu?gorunum=gun\|hafta` | **Ajanda düzeni**: solda gün (sayı + gün adı), ortada saat, sağda not kartı (renkli sol şerit, saat aralığı varsa üstte). Gün: bugün + yaklaşan önemliler; Hafta: haftanın günleri aynı düzende. Bekleyen periyodik sorular üstte kart olarak (oradan cevaplanır). ‹ › ve "Bugün". |
| Notlar | `/notlar/{liste}?gorunum=liste\|kanban\|zaman` | Tek sayfada görünüm seçici (sayfa yenilenmez, liste son görünümü hatırlar). **Liste:** üstte hızlı ekleme satırı, bölümler aç/kapa. **Kanban:** bölüm = sütun, sütun başında "+" ve "…", sağda "Bölüm ekle"; sürükle-bırak + her zaman düğme karşılığı (kartta önceki/sonraki bölüm okları). **Zaman çizelgesi:** yalnızca ana tarihli notlar; günler yatayda, notlar çubuk (bitiş varsa uzar); yakınlık Gün/Hafta/Ay; "Bugün" çizgisi; üst üste binenler alt satıra. Her görünümde **sayfadan ayrılmadan ekleme**. Nota tıklayınca sağda **ayrıntı paneli** (başlık, liste/bölüm, önemli, tamamlandı, eklentiler ekle/düzenle/sil, ana tarih seçimi, hatırlatıcı, sil). |
| Takvim | `/takvim?gorunum=gun\|hafta\|ay\|yil&tarih=Y-m-d` | TickTick takvim etkileşimi: solda mini ay + liste süzgeci; Gün/Hafta saatli ızgara (üstte "Gün boyu" satırı), Ay ızgarası (çok günlük bantlar), Yıl (12 küçük ay). Güne/saate tıklayınca küçük hızlı ekleme kutusu (not o tarihle, ana tarih olarak). Ajanda görünümü takvimde **yok** (Gelen Kutusu'nda). |
| Ara | `/ara?q=` | Başlık ve metin eklentilerinde arama (Türkçe karakter/büyük-küçük harf duyarsız), süzgeç: liste, tamamlanan dahil mi, tarih aralığı. |
| Asistan | `/asistan` | Şablon listesi (hazır + benim), şablonla not oluşturma akışı (soru soru, ilerleme göstergesi), şablon oluştur/düzenle (sorular, bağlı eklenti türü, başlık kalıbı, hedef liste, periyodik ise sıklık). |
| Ayarlar | `/ayarlar` | Profil (ad), e-posta değiştir (yeniden doğrulama), şifre değiştir, bildirim tercihleri, saat dilimi (varsayılan Europe/Istanbul), eklenti türlerim (oluştur/düzenle/sil), hesabı sil. |
| Yönetim | `/yonetim/kullanicilar` | **Yalnızca kullanıcı yönetimi** (kullanıcı kararı): listele, ara, ayrıntı (kayıt tarihi, son giriş, not sayısı), askıya al / etkinleştir, sil, yönetici yetkisi ver/al. Kendi yetkisini alamaz, son yöneticiyi silemez. |

## 4. Mimari (saf PHP — kullanıcı kararı: framework yok, her satır açıklanabilir olmalı)
- **PHP 8.1+** (yerelde 8.5; hosting için 8.1 uyumlu yaz: `readonly` sınıf, `never` vb. 8.2+ özellik **yok**). **MySQL 5.7+ / MariaDB 10.4+**, `utf8mb4`.
- **Composer yok.** Tek dış kütüphane **PHPMailer**, `lib/PHPMailer/` altında depoya dahil (sürümü `lib/PHPMailer/VERSION`'da). Hostinge **FTP** ile yüklenir.
- Ön yüz: **düz HTML, CSS, JavaScript** (React, Tailwind, derleme adımı yok). Sayfa PHP ile çizilir; sayfadan ayrılmadan yapılan işlemler `fetch` ile JSON API'ye gider.
```
public/            ← hostingte belge kökü (public_html). index.php = ön denetleyici; assets/
  .htaccess        ← her isteği index.php'ye yönlendirir
app/
  core/            ← Router, Veritabani (PDO), Oturum, Csrf, Gorunum (şablon), Dogrula, Posta, Yanit
  denetleyiciler/  ← sayfa ve API denetleyicileri (her biri ince; iş modellerde)
  modeller/        ← SQL burada; yalnızca hazırlıklı sorgu
  gorunumler/      ← yerlesim/, parcalar/, sayfalar/
config/            ← config.php (git'e girmez), config.ornek.php (girer)
veritabani/        ← sema.sql, ornek-veri.sql (hazır eklenti türleri + şablonlar), gocler/ (sıralı .sql değişiklikleri)
cron/              ← bildirimler.php (hostingte her 15 dk), periyodik.php
lib/PHPMailer/
depo/              ← yüklenen dosyalar ve günlükler; **web kökünün dışında**, denetleyiciden yetki kontrolüyle sunulur
```
Hosting belge kökü değiştirilemiyorsa: kökteki `.htaccess` her şeyi `public/`'e yönlendirir, `app/ config/ depo/` dizinlerine erişim `Deny`.

## 5. Veritabanı (ana tablolar — ayrıntı `veritabani/sema.sql`)
`kullanicilar` (eposta benzersiz, sifre_hash, ad, rol `kullanici|yonetici`, durum `aktif|askida`, eposta_dogrulandi, saat_dilimi, son_giris) ·
`eposta_jetonlari` (tür `dogrulama|sifirlama|eposta_degistir`, **jetonun özeti** saklanır, son geçerlilik, kullanıldı) ·
`giris_denemeleri` (hız sınırı) · `listeler` (sistem=“Notlar”, ad, renk, ikon, gorunum, sira) · `bolumler` · `notlar` (baslik, liste, bolum, onemli, tamamlandi_at, silindi_at, sira, olusturma) ·
`eklenti_turleri` (kullanici_id NULL = hazır, ad, tip, ayarlar JSON) · `not_eklentileri` (not, tür, deger_metin, deger_sayi, deger_tarih, deger_bitis, saat_var, **ana_tarih**, sira) · `yuklemeler` ·
`hatirlaticilar` (not, ne kadar önce, gönderildi) · `bildirimler` (tür, mesaj, not/şablon, okundu, e-posta gönderildi) · `bildirim_ayarlari` ·
`asistan_sablonlari` (kullanici_id NULL = hazır, ad, tur `not|periyodik`, baslik_kalibi, hedef liste/bölüm, siklik, gun, saat, aktif, sonraki_calisma) · `asistan_sorulari` (şablon, sıra, metin, eklenti türü, zorunlu, seçenekler, ana_tarih_mi).
Her kullanıcı verisi sorgusu **`kullanici_id` ile süzülür** (başkasının notuna id tahminiyle erişilemez).
Şema kararları (Aşama 1):
- Ana tarih tekilliği: `not_eklentileri.ana_tarih` = `1` ya da `NULL`, `UNIQUE(not_id, ana_tarih)` → bir notta en çok bir ana tarih.
- `notlar.liste_id/bolum_id` `ON DELETE CASCADE` (hesap silme için); **liste/bölüm silinirken uygulama notları önce taşır**, notlar asla bu yolla silinmez.
- Hazır periyodik şablon kullanıcıya özel çalışır: kullanıcı etkinleştirince kendi kopyası oluşur (`asistan_sablonlari.kaynak_sablon_id`).
- Eklenti türü silinince notlardaki o eklentiler de gider (arayüz önceden uyarır); bir şablon sorusunda kullanılan tür silinemez (`RESTRICT`).
- `eposta_jetonlari.yeni_eposta` (e-posta değiştirme); `bildirim_ayarlari`: `eposta_acik, siklik, gonderim_saati, gun_sayisi, tarayici_bildirimi, son_ozet`.

## 5b. API ve değer biçimleri (Aşama 3; sonraki aşamalar buna dayanır)
- **Tüm yazma işlemleri POST** (hostingte PUT/DELETE kapalı olabilir). Yanıt `{tamam, veri}` / `{tamam:false, hata, alanlar}`.
- Notlar: `GET /api/notlar?liste_id=&bolum_id=&silinen=1` · `POST /api/notlar` (201) · `GET|POST /api/notlar/{id}` (kısmi: baslik, liste_id, bolum_id, onemli, tamamlandi) · `POST /api/notlar/{id}/cope-at|geri-al` · `POST /api/notlar/{id}/eklentiler` · `POST /api/notlar/{id}/ana-tarih {eklenti_id}`.
- Eklentiler: `POST /api/eklentiler/{id} {deger}` · `POST /api/eklentiler/{id}/sil` (yanıt `{eklenti, not}`). Türler: `GET|POST /api/eklenti-turleri`, `POST /api/eklenti-turleri/{id}`, `…/{id}/sil`. `GET /api/listeler` (listeler+bölümler). Yükleme: `POST /api/yuklemeler` (multipart `dosya`), `…/{id}/sil` (yalnızca bağsız); indirme `GET /dosya/{id}`.
- **Not nesnesi:** `id, baslik, liste_id, liste_ad, bolum_id, bolum_ad, onemli, tamamlandi, tamamlandi_at, silindi, sira, olusturma (UTC ISO Z), olusturma_gosterim, eklentiler[]`. **Eklenti nesnesi:** `id, not_id, tur_id, tur_ad, tip, ayarlar, ana_tarih, sira, deger, gosterim`.
- **Değerler:** metin/uzun_metin/konum/secim → string; baglanti → yalnızca http/https; sayi (≤4 ondalık), para (₺, ≤2 ondalık, ≥0) → `12` / `12,5` girdisi, JSON sayı çıktısı; sure → tam sayı **dakika**; evet_hayir → bool; dosya → girdide yükleme id'si, çıktıda `{id, ad, boyut, mime, adres}`; **tarih** → `{tarih:"Y-m-d", saat:"HH:MM"|null, bitis_tarih|null, bitis_saat|null}` kullanıcının saat diliminde.
- **Tarih saklama:** saatli tarih UTC'ye çevrilir; **saatsiz (tüm gün) tarih dönüşümsüz** `Y-m-d 00:00:00` + `saat_var=0`. Takvim/Gelen Kutusu/cron sorguları bu ayrımı bilmek **zorunda**. Bitiş saati yoksa başlangıç saati; yalnızca bitiş saati varsa aynı gün. Tür ayarları: tarih `{saat, bitis}`, secim `{secenekler}` (≤20, her biri ≤40).
- **Ana tarih değişmezi:** notta tarih eklentisi varsa tam biri ana; eklenti silen her kod `NotEklentisi::anaTarihiGarantile()` çağırır.
- Çöpteki not düzenlenemez (409). Hazır tür adıyla aynı adlı kullanıcı türü olmaz. Tür silinince eklentileri ve dosyaları silinir. Not kalıcı silinirken `Yukleme::eklentilerinSatirlariniSil` + `dosyalariSil` çağrılır. JS: girdi oluşturucular `eklentiler.js`, panel `not-paneli.js`; PHP biçimlendirici `EklentiBicim`.
- **Listeler/bölümler (Aşama 4):** `GET /api/listeler` → `[{id, ad, renk, ikon, gorunum, sistem, acik_sayi, bolumler:[{id, ad, liste_id}]}]` · `POST /api/listeler {ad, renk?, ikon?}` · `POST /api/listeler/{id}` · `…/{id}/sil` → `{tasinan, hedef_liste_id, hedef_bolum_id}` (sistem listesi 409) · `…/{id}/gorunum {gorunum}` · `POST /api/listeler/{id}/bolumler {ad}` · `POST /api/bolumler/{id} {ad}` · `…/{id}/sil {hedef_bolum_id}` (not varsa hedef zorunlu, son bölüm 409) · `POST /api/notlar/{id}/tasi {bolum_id, liste_id?, sira?}` (`sira` hedef bölümdeki açık notlar arasında 0 tabanlı, yoksa sona; yanıt not nesnesi + `etkilenen:[{bolum_id, notlar:[{id, sira}]}]`) · `POST /api/notlar/{id}/kalici-sil` (yalnızca çöpteki).
  Renkler `adacayi|kraft|hardal|zeytin|mavi|gul`; ikonlar `notlar|ev|kitap|is|alisveris|kalp|hedef|bayrak|okul|gezi`. Sistem "Notlar"ın yalnızca adı sabit. Liste silinince çöptekiler dahil tüm notları "Notlar"ın ilk bölümüne taşınır.
- Sayfalar: `/notlar`, `/notlar/{id}?gorunum=&not=`, `/notlar/tamamlananlar`, `/notlar/cop` (menüde listelerin altında; kullanıcı onayladı 2026-12-11). Zaman çizelgesi bugünden en çok ±1100 gün genişler. Bir listede en çok 5000 not (çöp dahil; aşılırsa 422, sayfada `kirpildi` uyarısı; sayfalama yok). Panel dışarıdan `notPaneli.guncelle(not)` ile beslenir. `Veritabani::islem` en dış işlemde 1020/1213'te bir kez yeniden dener. Geliştirme verisi: `php veritabani/gelistirme-tohum.php` (yalnızca CLI + geliştirme; şifre `tohum-sifre-1`).
- **Takvim (Aşama 5):** `GET /api/takvim?baslangic=Y-m-d&bitis=Y-m-d&listeler=1,2` → `{ogeler, kesildi}` (5000'i aşarsa `kesildi:true` + sayfada uyarı; PHP'de `Takvim::notlar()` düz dizi, `Takvim::sorgula()` bu biçim) · `GET /api/takvim/sayim?yil=YYYY&listeler=` → `{"Y-m-d": adet}` (Yıl görünümü yalnızca bunu kullanır). Öğeler `{id, baslik, liste_id, liste_ad, liste_renk, onemli, tamamlandi, eklenti_id, tarih, saat, bitis_tarih, bitis_saat}` (kullanıcı saat diliminde; saatsiz `saat:null`); aralık ≤400 gün, ≤5000 not; `listeler` yoksa hepsi, boşsa hiçbiri. Sayfa açılınca JS API'den alır; ‹ › `pushState/popstate` ile yenilemeden. Gece yarısını aşan <24 sa saatli not Gün/Hafta'da iki güne bölünür; ≥24 sa saatli not "Gün boyu"nda. Hızlı ekleme kutusunda isteğe bağlı saat (bitiş +1 sa). Sürükleme pointer olaylarıyla (yalnızca fare; 15 dk adım), düğme karşılığı paneldeki tarih alanı. Liste süzgeci `localStorage` `takvim-gizli-listeler`. Kısayollar t/g/h/a/y. Hızlı ekleme kutusu `role=dialog` + Tab döngüsü. Dokunmatikte Ay öğeleri 44px; Gün/Hafta saat blokları süreyle orantılı kalır (bilinçli istisna).
- **Gelen Kutusu ve bildirimler (Aşama 6):** `GET /api/gelen-kutusu?gorunum=gun|hafta&tarih=` → `{gorunum, tarih, bugun, gun_sayisi, gecikenler[], gunler:[{tarih, notlar[]}], onemli[]}` (öğe = takvim öğesi + `eklenti_ozeti, saat_etiketi, aralik, gun_etiketi`, gecikenlerde `gecikme_gun`); Gecikenler (≤30 gün geri) ve Önemli yalnızca referans gün bugünken. `POST /api/notlar/{id}/ertele {tarih}` (saat ve süre korunur). `POST /api/notlar/{id}/hatirlaticilar {once_dk:[0,5,15,30,60,1440,2880,10080]}` (≤3, ana tarihsiz 422); not nesnesinde `hatirlaticilar`. `hatirlaticilar.tetik_utc` ana tarih/saat dilimi değişince yeniden hesaplanır; saatsiz tarihte "tam zamanında" = yerel `bildirim.saatsiz_saat` (09:00); geçmişe düşen tetik kapanır; tamamlanmış/çöpteki not tetiklenmez. `GET /api/bildirimler?sonra=` → `{bildirimler[], okunmamis, tarayici}`, `POST /api/bildirimler/{id}/okundu`, `POST /api/bildirimler/okundu`; zil 60 sn yoklar (gizli sekmede durur). Periyodik soru kartları için kanca: `gelen-kutusu-sorular.php` + `Ajanda.gelenKutusu.sorularKap/.yenile`.
  Cron `cron/bildirimler.php` (15 dk; flock; web'den 404; `--simdi="…UTC"` yalnızca geliştirmede, `--ayrinti`; günlük `depo/gunluk/cron.log`): hatırlatıcılar (>24 sa geç olan bildirimsiz kapanır) + e-posta özeti (yalnızca doğrulanmış e-posta; günlük/haftalık=pazartesi; `son_ozet` önce sahiplenilir, hata olursa geri alınır; boş özet gönderilmez). Ayarlar: `/ayarlar/bildirimler` (saat dilimi de burada; değişimde tek transaction + kilit). Göç `001-hatirlatici-tetik.sql` + tek seferlik `001b-tetik-doldur.php` (sıra: `veritabani/gocler/BENIOKU.md`).
  Düzeltmeler (`e0edfe8`): hatırlatıcının asıl anı (ana tarih anı; saatsizde yerel gün sonu) 15 dk'dan eskiyse bildirimsiz kapanır (≥1 gün seçeneklerinde 24 sa pencere); saatsiz notta seçenekler yalnızca O gün (09:00)/1/2 gün/1 hafta, yerel takvim günüyle; ana tarih silinince hatırlatıcılar silinir; cron zaman bütçesi `cron.butce_sn` (240); cron (d) okunmuş ve 90 günden eski bildirimleri siler; `GET /api/gelen-kutusu` → `kesildi`.
- **Asistan (Aşama 7):** `GET /api/asistan`, `GET|POST /api/asistan/{id}`, `POST /api/asistan` (201), `…/{id}/sil|kopyala|etkinlestir|kapat|onizleme`, `POST /api/asistan/{id}/olustur {cevaplar:[{soru_id, deger}], baslik?, bekleyen_id?}` → not (201), `GET /api/asistan/bekleyenler`, `POST /api/asistan/bekleyenler/{id}/atla`, `POST /api/notlar/{id}/sablon-taslagi`. Hazır şablon okunur, yazma 403; başkasınınki 404. Sayfalar `/asistan`, `/asistan/sablon/yeni|{id}`, `/asistan/kullan/{id}?bekleyen=`.
  Başlık kalıbı: `{Tür adı}` tam eşleşme, `{tarih}` = oluşturma günü "9 Ara"; dosya türü kalıpta olmaz; boş yer tutucu ve artık ayırıcılar temizlenir; boş kalıp → periyodikte "ad · {tarih}", not şablonunda başlık sorulur. **Bir periyodik cevap oturumu = bir not** (her cevap o notun eklentisi). Hazır periyodik şablon etkinleşince kullanıcı kopyası (`kaynak_sablon_id`) oluşur, hazır kart kopyanın durumunu gösterir; "Kopyala" bağımsız ve kapalı kopya. Şablon kapatılınca bekleyen "kaçırıldı". Sınırlar: kullanıcı başına ≤50 şablon, 1–15 soru. Seçenekler türden gelir (`asistan_sorulari.secenekler` kullanılmaz). Cron (c) adımı: zamanı gelen etkin şablon → `asistan_bekleyenler` (şablon başına en çok bir `bekliyor`, eskisi `kacirildi`) + `periyodik_soru` bildirimi; "Cevapla" ayrı sayfada. Hazır tür "Uyku kalitesi" (İyi/Orta/Kötü). Göç `002-asistan-bekleyenler.sql`; göç `005-asistan-kopya-tekil.sql` → `UNIQUE(kullanici_id, kaynak_sablon_id)` (`d54e533`; etkinleştirme kullanıcı satırını kilitler). Tür adında `{`/`}` yasak. Asistan akışında isteğe bağlı `evet_hayir` üç durumludur (Seçin…/Evet/Hayır; seçilmezse eklenti yok).
- **Tanıtım (Aşama 9):** `/` (girişliyse `/gelen-kutusu`'na). `config` → `uygulama.github` (`https://github.com/sahip/depo`; boşsa GitHub öğeleri hiç çıkmaz), `uygulama.github_api` (yalnızca sınama), `uygulama.ad`. Yıldız sayısı `app/core/GitHub.php`: 3 sn zaman aşımı, `depo/onbellek/github.json` 1 sa taze, hata sonrası 5 dk ağa gidilmez, sayı gizlenir ya da eski değer; `User-Agent: Ajanda`. Tek CSS `tanitim.css`, JS yok. Eksik: `meta description`/Open Graph; `kafa.php` sekme başlığı `uygulama.ad`'dan okunmuyor.
- **Yönetim (Aşama 10):** `/yonetim/kullanicilar` (özet kartlar, arama, rol/durum süzgeci, beyaz listeli sıralama, 25/sayfa, JS'siz GET formu), `/yonetim/kullanicilar/{id}` (istatistik, son 10 giriş — IP ilk iki bölüm, denetim kayıtları), `POST /yonetim/kullanicilar/{id}/askiya-al|etkinlestir|yonetici-yap|yetkiyi-al|sil|dogrulama-gonder` (sunucudan gelen `<dialog>` onayı; silme e-posta yazılarak), `/yonetim/kayitlar` (son 100). Kurallar transaction + `FOR UPDATE`: kendine işlem yok, son aktif yönetici korunur, askıdaki yönetici yapılamaz. Denetim tablosu `yonetim_kayitlari` (göç 003; silinen hedef NULL, e-posta `ayrinti`'da). Başarılı girişler de `giris_denemeleri`'ne (`basarili=1`, e-posta başına 10). İlk yönetici: `php veritabani/yonetici-yap.php eposta`. Tohum yöneticileri `yonetici@ornek.com`, `yonetici2@ornek.com`.
- **Ara ve Ayarlar (Aşama 8):** `GET /api/ara?q=&liste=&tamamlanan=1&baslangic=&bitis=&sayfa=` → `{sonuclar[], toplam, sayfa, sayfa_boyu}` (sonuçta `<mark>` için `{t, e}` parçaları); 2–100 karakter, ≤6 kelime (AND), `%`/`_`/`!` kaçışlı; Türkçe katlama `Arama::katla()` + SQL'de `REPLACE(…,'ı','i')` (ı/I/İ/i, ş/s, ö/o, ü/u, ç/c, ğ/g, harf büyüklüğü duyarsız) — MySQL'de harmanlama hostingte doğrulanmalı. `/` kısayolu aramayı açar (yazma alanında ve panellerde çalışmaz). Sayfalar `/ara`, `/ayarlar` (Profil), `/ayarlar/guvenlik`, `/ayarlar/bildirimler`, `/ayarlar/eklentiler`, `/ayarlar/hesap`; POST `/ayarlar`, `/ayarlar/eposta`, `/ayarlar/sifre`, `/ayarlar/oturumlar-kapat`, `/ayarlar/hesap-sil`; `GET|POST /eposta-degistir`. **`kullanicilar.oturum_surumu`** (göç 004): şifre değiştir/sıfırla ve "diğer oturumlardan çık" artırır, `giris_gerekli` karşılaştırır. Şifre soran ayar formları yanlış denemeyi giriş hız sınırına sayar.
- **Hesap silme tek çekirdek** (`ee43b78`): `HesapSilme::sil($hedefId, ?int $yoneticiId, ?string $onayEposta)` — aktif yönetici satırları + hedef `ORDER BY id FOR UPDATE`, son **aktif** yönetici korunur, kopya şablonlar → tüm şablonlar → `giris_denemeleri` → kullanıcı (CASCADE) → commit sonrası dosyalar; denetim kaydı `sil` ya da `kendini_sil`. Şifre değişince (`sifreyiDegistir`/`oturumlariDusur`) bekleyen e-posta jetonları geçersiz olur ve kullanıcıya bilgi e-postası gider. Askıya alma `oturum_surumu` artırır. Denetim kayıtları 1 yıl saklanır (cron temizler; KVKK metninde yazılı). Ayar formları PRG (`Oturum::formDurumuKoy/Al`). Arama `<mark>` için `Arama::katlaKonumlu()` aksan katlaması (yalnızca işaretlemede).
- Hostingte `upload_max_filesize ≥ 5M`, `post_max_size ≥ 6M`.

## 6. Güvenlik kuralları (her kodda)
- SQL: **yalnızca PDO hazırlıklı sorgu**, `ATTR_EMULATE_PREPARES=false`; sorguya değişken birleştirilmez (sütun/sıralama adı gerekiyorsa beyaz liste).
- Şifre: `password_hash` (`PASSWORD_DEFAULT`) / `password_verify`; en az 8 karakter. Girişte hız sınırı (15 dk'da 5 hatalı deneme → bekleme).
- Oturum: `httponly`, `secure` (HTTPS'te), `SameSite=Lax`; girişte `session_regenerate_id(true)`.
- **CSRF:** her POST formunda gizli alan, her `fetch` isteğinde `X-CSRF-Token` başlığı; GET hiçbir şey değiştirmez.
- Çıktı: HTML'e basılan her metin `e()` ile kaçışlanır; JS'te kullanıcı metni `textContent`/`el()` ile eklenir, **`innerHTML` ile asla**.
- Yetki: her not/liste/eklenti işlemi sahibini doğrular; yönetim yolları `rol = yonetici` ister.
- Yükleme: en çok 5 MB, beyaz liste (pdf, png, jpg, webp, docx, txt), MIME `finfo` ile doğrulanır, rastgele adla `depo/`'ya; indirme yetki kontrollü.
- Jetonlar `random_bytes`, veritabanında özetleri; doğrulama 24 sa, sıfırlama 1 sa geçerli, tek kullanımlık. "Şifremi unuttum" e-postanın kayıtlı olup olmadığını **belli etmez**.
- Router POST yollarına `csrf` ara katmanını kendiliğinden ekler.
- Güvenlik başlıkları: CSP `default-src 'self'`, `X-Frame-Options`, `nosniff` → **satır içi `<script>`, `style=""` ve `on…=` öznitelikleri yasak**; JS/CSS dosyadan gelir, PHP'den JS'e veri `data-*` ya da `<script type="application/json">` ile.
- Oturum tembel başlar (çerez yoksa ve form yoksa açılmaz), dosyaları `depo/oturumlar/`. `giris_gerekli`/`yonetici` her istekte kullanıcıyı DB'den doğrular (askıya alınan hesabın oturumu hemen düşer).
- **E-posta bağlantıları GET ile bir şey değiştirmez:** `/eposta-dogrula` ve `/sifre-sifirla` GET'te onay/form sayfası, işlem POST ile (e-posta tarayıcıları bağlantıyı önceden açıp jetonu harcamasın).
- Giriş hatasında tek genel mesaj (yanlış şifre / hesap yok / askıda aynı). Şifre sıfırlama e-postayı doğrulanmış sayar. Kayıtta "bu e-posta kayıtlı" genel hatası **bilinçli kabul edilen** küçük bir sızıntıdır (ders projesi; Aşama 11'de yeniden değerlendirilir).
- Sırlar (`config/config.php`: DB, SMTP, uygulama anahtarı) git'e girmez. Hata ayrıntısı üretimde ekrana basılmaz, `depo/gunluk/`'e yazılır.

## 7. Kod kuralları
- Arayüz **Türkçe**, kod yorumları **Türkçe**, tanımlayıcılar Türkçe (ASCII: `notlar`, `eklenti_turleri`, `ListeDenetleyici`).
- Denetleyici ince, SQL yalnızca modelde, HTML yalnızca görünümde. Bir dosya tek iş.
- API yanıtı: `{"tamam": true, "veri": …}` ya da `{"tamam": false, "hata": "Türkçe mesaj", "alanlar": {…}}` + uygun HTTP kodu.
- Tarihler veritabanında **UTC**, ekranda kullanıcının saat diliminde.
- Yeni tablo/sütun = `veritabani/gocler/NNN-ad.sql` + `sema.sql` güncellemesi.

## 8. Erişilebilirlik
Dokunma hedefi ≥44px · odak çerçevesi her zaman görünür · sürüklemenin her zaman düğme karşılığı var (HTML5 sürükleme dokunmatikte çalışmaz) · `prefers-reduced-motion` · ızgaralarda ok tuşları (tek sekme durağı) · açılır paneller Esc ile kapanır, odak tetikleyiciye döner · ikonlar SVG, **emoji yok** · renk tek başına anlam taşımaz.

## 9. Görsel kimlik (önceki karar korunur)
Minimalizm (Obsidian/Linear yaklaşımı), kendi açık paletimiz, kâğıt dokusu yok. Tüm değerler `public/assets/css/tokens.css`; bileşende ham renk yok.
Palet: `#ccd5ae` adaçayı (seçili), `#e9edc9` açık adaçayı (yan menü), `#fefae0` kâğıt (zemin), `#faedcd` krem, `#d4a373` kraft (birincil düğme); metin: mürekkep `#3a2e22`, soluk mürekkep `#605039` (Aşama 11c'de `#6b5a45`'ten koyulaştırıldı: adaçayı üstünde AA 5,07:1; kraft metin rengi olmaz).
Yazı: sistem yazı tipi; başlıklarda hafif negatif harf aralığı; başlık/vurgu ağırlığı `--agirlik-baslik` 600 (700 yok); büyük harfli izli etiket yok. Onay kutuları `--onay-boyut` 24px. Sayfa başlığı satırı `.sayfa-baslik` 44px, başlık ve eylemler aynı çizgide; içerik sola yaslı (Yeni Not hariç, ortada). Boş durumlar tek kalıp (açık yüzey + 1px iç çizgi + soluk metin). Boşluk 4px tabanı. Köşe: etiket 9999px, girdi/düğme 8px, kart 12px, ana alan 16px. Gölge yok, 1px iç çizgi.
Masaüstü: sol menü 208px; 720px altında üst çubuk + soldan çekmece menü.

## 10. Yol haritası (sırayla; biten adım `[x]` yapılır)
| # | Aşama | İçerik | Bitti ölçütü |
|---|---|---|---|
| 0 | [x] Hazırlık | Git, eski ön yüz yedeği (`eski-on-yuz`), eklentiler, bu plan | — |
| 1 | [x] Altyapı (`dd0719d`; .htaccess Apache'de sınanmadı) | Klasör yapısı, çekirdek (router, PDO, oturum, CSRF, görünüm, doğrulama), `sema.sql` + `ornek-veri.sql`, yerleşim + tokens + sol menü iskeleti | Boş korumalı sayfa açılır, `sema.sql` temiz kurulur |
| 2 | [x] Hesap (`4f88e7a`; PHPMailer 7.5.0) | Kayıt, giriş/çıkış, e-posta doğrulama, şifre sıfırlama (PHPMailer, yerelde e-posta günlüğe), yasal sayfalar, hız sınırı | Uçtan uca kayıt→doğrula→giriş→sıfırla çalışır |
| 3 | [x] Not çekirdeği (`ba2f653`) | Not + eklenti modeli ve API'si, eklenti türleri (Ayarlar'daki bölüm dahil), **Yeni Not** sayfası, ayrıntı paneli, dosya yükleme | Not oluştur, eklenti ekle/düzenle, ana tarih seç |
| 4 | [x] Notlar (`c369ccc`..`f0a2808`; gerçek fare sürüklemesi elle denenmeli) | Listeler + bölümler, Liste / Kanban / Zaman çizelgesi görünümleri, hızlı ekleme, taşıma, tamamlama, çöp | Üç görünüm aynı veriyi gösterir, yenileyince kalıcı |
| 5 | [x] Takvim (`90ca104`, `3719ef0`, düzeltme `d6c30b9`; dokunmatik elle denenmeli) | Gün/Hafta/Ay/Yıl, mini ay, hızlı ekleme, çok günlük | — |
| 6 | [x] Gelen Kutusu + bildirim (`935fe61`..`a5305b0`; gerçek SMTP/cron/izin penceresi hostingte denenmeli) | Ajanda düzeni (Gün/Hafta), önemli kuralı, zil, tarayıcı bildirimi, hatırlatıcılar, e-posta özeti cron'u, bildirim ayarları | Cron yerelde elle çalıştırılınca doğru e-postalar günlüğe düşer |
| 7 | [x] Asistan (`6b0a607`, `8115843`) | Şablon CRUD, not şablonu akışı, periyodik sorular (cron) → not | Ödev şablonu ile not oluşur; periyodik soru Gelen Kutusu'na düşer |
| 8 | [x] Ara + Ayarlar (`7b2ec06`, `bc00187`) | Arama sayfası; Ayarlar'ın kalanı (profil, e-posta/şifre değiştir, hesabı sil) | — |
| 9 | [x] Tanıtım (`fa18db9`) | Tanıtım sayfası, GitHub yıldız sayısı | — |
| 10 | [x] Yönetim paneli (`beb8ed1`, `7955b37`) | Kullanıcı yönetimi | — |
| 11 | [x] Denetim (11a `e2c4f06` `3849571`, 11b denetim, 11d `f2fcf79`, 11c `7db6a13` `75d61d6`) | `security-audit` ile güvenlik denetimi, `unslop` ile arayüz cilası, erişilebilirlik taraması, düzeltmeler | Doğrulanmış bulgu kalmaz |
| 12 | [x] Yayın (`KURULUM.md` `668c447`, `ee36e82`; canlı 2026-12-12: SSH + sembolik bağ, §13) | Hosting kurulumu (FTP, DB içe aktarma, cron, SMTP, HTTPS), kurulum belgesi `KURULUM.md` | Canlı adreste uçtan uca çalışır |
| 13 | [~] Bot koruması (kullanıcı kararı 2026-12-12) | Bal kabı, süre, site geneli sınırlar, doğrulanmamış hesap temizliği, reCAPTCHA v2 (kayıt + unuttum), KVKK güncellemesi | Botlar kayıt/unuttum ile e-posta yağdıramaz; canlıda reCAPTCHA çalışır |

## 11. Ajan düzeni (yönetici bu sohbettir)
- **Yönetici** (ana sohbet): planlar, iş böler, alt ajanların çıktısını inceler, kararları buraya yazar, kullanıcıya sorar.
- **Alt ajanlar varsayılan `sonnet`** (kullanıcı kararı). Basit tarama/arama `haiku`. `opus` yalnızca gerçekten zor yerde (ör. güvenlik bulgularının doğrulanması) ve kullanıcıya söylenerek. **`fable` hiç kullanılmaz.**
- Her aşama: 1 **uygulayıcı** (sonnet) → 1 **gözden geçiren** (sonnet, `/code-review`) → yönetici kabulü → `[x]`. 5, 9, 10 aşamaları 4'ten sonra birbirinden bağımsızdır; gerekirse git worktree ile paralel yürütülür.
- Plan/şartname incelemesi: **EGM** (`/egm:…`, taze gözlü gözden geçiriciler). Güvenlik: **security-audit**. Arayüz: **frontend-design**, **ui-ux-pro-max**, **unslop**. Kütüphane belgeleri (PHPMailer, PDO, MDN): **context7**. İş akışı: **superpowers** (plan yazma, alt ajanla geliştirme).
- Bilinçli olarak kurulmayanlar: claude-mem (bellek CLAUDE.md'de), ECC (superpowers ile çakışır), graphify (kod tabanı küçük), Agent-Reach (gereksiz), ponytail (erişilebilirlik ve güvenlik ayrıntısını kısabilir), REA (TickTick'in iç yapısı gerekmiyor; davranış ekran görüntüsü/videodan alınır).

## 12. Çalıştırma (yerel)
```
php -d opcache.revalidate_freq=0 -S localhost:8000 -t public public/index.php
```
Bu bilgisayarda opcache dosyaları 180 sn önbellekte tutar; `-d opcache.revalidate_freq=0` olmadan değişiklik 3 dk'ya kadar görünmez.
Veritabanı: yerelde MariaDB; `mariadb -u … ajanda < veritabani/sema.sql && … < veritabani/ornek-veri.sql`. Yerelde e-posta gönderilmez, `depo/gunluk/eposta.log`'a yazılır (`config.php` → `posta.surucu = 'gunluk'`).

## 12b. Teknik borç
Aşama 11a'da kapandı (`e2c4f06`, `3849571`): IP hız sınırı (`hiz_kayitlari`, göç 006, `config` → `hiz_siniri`; 429 + `Retry-After`), güvenilir vekil (`Istek::ip()`, `config` → `guvenilir_vekiller`), cron (e) temizlik (`Temizlik`: jetonlar, eski giriş/hız kayıtları, 24 sa'ten eski bağsız yüklemeler, biten bekleyenler, `sess_*`), doğrulama tek transaction + `oturum_surumu` artışı, yanıt sonrası e-posta (`Sonra`: `fastcgi_finish_request` ya da `Content-Length`+`flush`), girişsiz API 401, sekme başlığı + meta/OG, panel taslak oluşturma `keepalive` + dar `beforeunload` yedeği.
Aşama 11b güvenlik denetimi (Sonnet; kritik/yüksek yok) → 11d düzeltmeleri (`f2fcf79`): **kotalar** `Kota` modeli, kullanıcı satırı kilidi altında (`config` → `kota.not` 20.000, `kota.liste` 50, `kota.bolum` 30/liste, `kota.tur` 50, `kota.not_eklenti` 30, `kota.metin_mb` 5); gelen kutusu/özet metni `LEFT(…,300)`; cron sırası (a)(c)(d)(yönetim kaydı)(e) ve **en son (b) özet**, %70 bellek koruması, ölümcül hatada `son_ozet` geri alma; `config.ornek.php` varsayılanı `ortam=uretim`, `smtp_guvenlik=tls`; `Posta` varsayılan `smtp`, üretimde `gunluk` reddedilir; `httpsMi` `X-Forwarded-Proto`'ya yalnızca güvenilir vekilden güvenir; `uygulama.zorla_https` (301 + Secure; `uygulama.url` https olmalı, vekil arkasında önce `guvenilir_vekiller`).
Kalanlar:
- **Kabul edilen risk:** doğrulanmamış hesabın önceden ele geçirilmesinde saldırganın şifresi doğrulamadan sonra da geçerli (oturumu düşer). Gerçek sahip "şifremi unuttum" ile şifreyi değiştirince tamamen kapanır; ders projesi için yeterli sayıldı.
- Kayıt/unuttum 429'u genel hata sayfası (form içi mesaj değil); kayıtta e-posta hatası artık yalnızca günlüğe (yanıt sonrası gönderim).
- `sema.sql` ve göçler yalnızca MariaDB 13.1'de sınandı; hostingte doğrulanmalı (MySQL 5.7 FK sırası, üretilmiş sütun, harmanlama ı/i).
- Yükleme sınırları (20 dosya / 50 MB bağsız, 200 MB toplam) hostinge göre onaylanmalı.
- Seçim türünden kaldırılan seçenek eski notlarda kalır. Asistan şablonu düzenlenince soru id'leri değişir. Arama ilgi sıralaması yok.
- Yasal metinlerdeki ad/iletişim `config.php` → `yasal` bölümünden doldurulmalı.
- Erişilebilirlik istisnaları (kabul): takvim Ay gün numarası 28px / "+N daha" 24px (dokunmatikte 44px), Gün/Hafta blokları, Yıl mini günleri 38px, takvim yan paneli `h2`'leri DOM'da `h1`'den önce; ikincil düğme çizgisi görsel olarak sönük (1,35:1, metin AA geçiyor).
- Hostingte elle denenecek: `/config/config.php`, `/depo/gunluk/…`, `/veritabani/sema.sql`, `/app/…`, `/.git/` → 403/404; gerçek SMTP; cron; `memory_limit` ≥ 128M (CLI).
- Kurulum: `KURULUM.md` (senaryo A belge kökü `public/`; B1 `public_html` + üst dizinde kod, `public/kok.php`; B2 her şey `public_html`'de, kök `.htaccess`). **MySQL 5.7 riski:** `eklenti_turleri.sahip_anahtar` (dizinli VIRTUAL üretilmiş sütun) + `kullanici_id` CASCADE FK 5.7'de hata verebilir → hosting MariaDB 10.4+ ya da MySQL 8 seçilmeli; yoksa uygulama düzeyinde benzersizlik denetimine geçilir. `dd0719d` dönemi şemadan göç yolu yok (canlı kurulum olmadığı için gerek yok).
- Hostingte sırasıyla göçler 001, 001b (PHP), 002, 003, 004, 005 (bir kez), 006 (`veritabani/gocler/BENIOKU.md`).

## 13. Hosting, GitHub ve açık konular (kullanıcı kararları 2026-12-11)
- **Hosting: Hostinger** (paylaşımlı, hPanel). Belge kökü `public_html` sabit → kurulum senaryosu **B1** (kod `domains/<alan>/` altında `public_html`'in bir üstünde, `public_html` = `public/` içeriği + `kok.php`) tercih edilir; olmazsa B2. Veritabanı sürümü (MariaDB/MySQL) hPanel'de doğrulanmalı (§12b MySQL 5.7 riski). Cron hPanel → Gelişmiş → Cron Jobs. SMTP: Hostinger e-posta hesabı (`smtp.hostinger.com`, 465 SSL) önerilir. SSH plana bağlı; yoksa ilk yönetici phpMyAdmin SQL'iyle.
- Renk değişikliği (`#605039`) ve kotalar (§12b) kullanıcı tarafından onaylandı.
- **GitHub:** hesap `MuhammedEminHacibektasoglu` (id 134552928). Depo kullanıcı tarafından oluşturulacak (bu bilgisayarda `gh` yok), herkese açık; push'u kullanıcı yapar. **Commit kimliği** (kullanıcı onayı): `MuhammedEminHacibektasoglu <134552928+MuhammedEminHacibektasoglu@users.noreply.github.com>` — tüm geçmiş bununla yeniden yazıldı (2026-12-11), depo yerel ayarı da bu; gerçek e-posta hiçbir commit'e girmez.
- **Yayın yolu (kullanıcı kararı):** Hostinger planı alındı (kullanıcı "Unlimited" diyor), alan adı ve e-posta henüz yok. Dosyalar **GitHub'dan** taşınacak: önerilen hPanel Git → `public_html` (B2, kök `.htaccess` koruması; yayından sonra 403/404 kontrolü zorunlu); SSH varsa B1 alternatif.
- **Özel dizin** (`4da883b`): config arama sırası `$AJANDA_OZEL/config.php` → uygulama kökünün bir üstündeki `ajanda-ozel/config.php` → `config/config.php`; `config` → `depo_yolu` (mutlak; yükleme/oturum/günlük/önbellek/kilit hep `Yapilandirma::depo()`'dan). Hostinger Git/B2'de config ve depo `domains/<alan>/ajanda-ozel/`'de durur → Redeploy silemez, sırlar web kökü dışında. Kodda sabit `depo/` yolu yazılmaz.
- **Ders projesi uyarısı (kullanıcı kararı):** gerçek hizmet değildir; veri güvenliği ve gizliliği **garanti edilmez**, hassas bilgi girilmemeli — kullanım şartları (garanti reddi), KVKK, kayıt onayı ve tanıtım alt bilgisinde yazar. Veri sorumlusu: kullanıcının adı + sitenin e-posta adresi (sunucudaki `config.php` → `yasal`).
- `KURULUM.md` başında "Hostinger ile hızlı kurulum" (B1: kod `domains/<alan>/ajanda/`, `public_html/` = `public/` + `kok.php`); hPanel'de doğrulanacaklar orada işaretli (PHP eklentileri, DB sunucusu/sürümü, FTP kökü, cron PHP yolu, SSH).
- **Depo:** `https://github.com/MuhammedEminHacibektasoglu/Ajanda-takip-sistemi` (yerelde `origin`; yalnızca `main` ve etiketler gönderilir). **Alan adı:** `hacibektasoglukouprojeleri.store`. Sitenin e-posta hesabı açıldı (adres yalnızca sunucudaki `config.php` → `posta`/`yasal`'da; depoya yazılmaz). Hostinger ilk kurulumda boş site seçilir; Git ile yayın için `public_html` boş olmalı.
- Sunucu: **PHP 8.3**; SSH planda var ama henüz etkin değil. Veri sorumlusu adı: **Muhammet Emin Hacıbektaşoğlu** (sunucu `config.php` → `yasal.sorumlu_ad`).
- Sunucu veritabanı: **MariaDB 12.3.4** (2026-12-12) → §12b MySQL 5.7 riski bu hostingte yok. `README.md` depoda (tanıtım, teknolojiler, yerel çalıştırma).
- **Canlı kurulum (2026-12-12, çalışıyor):** SSH ile `~/domains/hacibektasoglukouprojeleri.store/` altında `ajanda/` (git clone, `main`), `ajanda-ozel/` (`config.php` 600 + `depo/`), `public_html -> ajanda/public` (sembolik bağ; hPanel Git kullanılmıyor). DB adı/kullanıcısı hPanel'de verilen adlar (büyük-küçük harf duyarlı). HTTPS + `zorla_https=true`, SMTP `smtp.hostinger.com:465 ssl` (doğrulama e-postası geldi), yönetici `yonetici-yap.php` ile, cron hPanel'de 15 dk. Dışarıdan sızıntı kontrolü: config/.git/app/veritabani/cron/lib → 403/404.
- **Güncelleme yolu:** yerelde commit → kullanıcı `git push origin main` → SSH'de `cd ~/domains/<alan>/ajanda && git pull` (sembolik bağ sayesinde kopyalama yok). Şema değişikliği varsa göç `mysql … < ajanda/veritabani/gocler/NNN-….sql`. Canlı DB'ye tohum/örnek kullanıcı **kurulmaz**.
- **Bot koruması (kullanıcı kararı 2026-12-12, Aşama 13):** hem kendi önlemlerimiz hem **Google reCAPTCHA v2 onay kutusu**, yalnızca **kayıt + şifremi unuttum** formlarında (giriş formu hız sınırıyla korunur). Kendi önlemlerimiz: bal kabı alanı, en az doldurma süresi (imzalı zaman damgası), site geneli saatlik kayıt ve günlük e-posta sınırı, 7 günde doğrulanmayan hesapların cron ile silinmesi. CSP istisnası **yalnızca bu iki sayfada** (google.com/gstatic.com betik + çerçeve); KVKK'da Google'a (yurt dışı) aktarım yazılır. Kullanıcı CSP/KVKK ödünleşimini bilerek kabul etti. Anahtarlar `config` → `recaptcha` (boşsa kapalı).
- Push yalnızca `git push origin main` + `--tags` (`--all`/`--mirror` yerel orca kayıtlarını gönderir, yasak).
- Yerel geliştirme: `config/config.php` hazır (ortam gelistirme, posta `gunluk`, DB `ajanda`), şema + tohum kurulu. Tohum girişleri: `ornek@ornek.com`, `yonetici@ornek.com` (şifre `tohum-sifre-1`).
