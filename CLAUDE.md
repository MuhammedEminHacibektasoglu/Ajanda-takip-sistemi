# CLAUDE.md

## Proje Özeti
Kullanıcılar kısa notlar alır, notları dosyalarda toplar, zaman verir, tamamlandı işaretler ve hatırlatıcı kurar.
Ön yüz **tamamlandı** (yeniden yapılanma 2026-12-07'de bitti); sıradaki aşama MySQL, **yönetim paneli** (ders şartı, zorunlu) ve hosting.

> **Yönetim:** Kararlar bir "yönetici" sohbetinde kullanıcıyla onaylanıp buraya işlenir. Her sohbet işe başlamadan bu dosyayı okur.
> Burada yazmayan büyük bir tasarım kararı gerekiyorsa kendin seçme; kullanıcıya seçenek sun.

## Hedef Kitle ve Not Anlayışı
- Notion/Obsidian gibi uzun, birbirine bağlı notlar **yok**.
- Notlar kısa hatırlatmalardır: "Mat101 dersi", "DnD için buluşma", "Kulüp toplantısı", "Mantar yemeği".
- Uzun açıklama gerekiyorsa notun kendisine değil, **"Açıklama" (metin) özelliği** olarak eklenir.
- Temel ilke: **not her sayfada sade bir şekilde alınır** (hızlı ekleme satırı / küçük kutu). Ayrıntılar sonra eklenir.

## Ayırt Edici Fikrimiz
- **Rehberli sorular:** not hızlı eklemeyle önce kaydedilir; başlıktaki anahtar kelimeye göre ardından **küçük, atlanabilir bir öneri** çıkar ("Ne kadar sürecek?"), cevap nota özellik olarak eklenir. Not alırken önü kesilmez. Ayrıntı: "Ortak Kurallar".
- **Özellikler:** notlara süre, para, metin, sayı gibi özelleştirilebilir özellikler eklenir (`includes/veri/ozellikler.php`). Süre özellikleri için "başka işlerle çakışabilir mi" ayarı vardır.

## Veri Modeli (sahte diziler: `includes/veri/`)
- **Not** (`notlar.php`): `id`, `baslik`, `dosya` (`'notlar'` = dosyasız), `bolum`, `tamamlandi`, `tarih`/`saat`/`bitis_tarih`/`bitis_saat`, `etiketler` (id dizisi), `silindi`, `hatirlatici`, `ozellikler` (`ad`, `tip`, `deger`). Not mutlaka bir dosyadadır. Alanların ayrıntısı `notlar.php` başındaki yorumdadır.
  - **Zaman:** `tarih` doluysa not "zamanlı", boşsa "zamansız" (Takvim, Ajanda ve Zaman çizelgesinde görünmez). `saat` isteğe bağlı. `bitis_tarih` > `tarih` ise not çok günlüktür ve her güne yayılır. "Süre" özelliği bitişi hesaplamaz.
  - **Tamamlama bölümden bağımsızdır:** tamamlanan not kendi bölümünde üstü çizili hâlde bölümün sonuna iner; "Tamamlandı" sayfasında da görünür. Kutu kaldırılırsa not eski yerine döner.
  - **Silme:** `silindi` işareti; not Çöp kutusuna taşınır, dosyası ve bölümü korunur (geri alınca oraya döner).
- **Dosya** (`dosyalar.php`; eski adı "klasör", arayüzde her yerde "Dosya"): `id`, `ad` (en çok 24, benzersiz), `renk`, `ikon`, `bolumler`, `gorunum` (son seçilen görünüm). Dosyaya konmamış notlar sabit `notlar` dosyasındadır, arayüzde **"Notlar"** adıyla görünür: normal dosya gibi çalışır (üç görünüm, bölümler), yalnızca silinemez ve adı değişmez. Dosya silinirse notları "Notlar"a düşer, notlar silinmez. Renk seçenekleri `--klasor-<renk>` (adacayi, kraft, hardal, zeytin, mavi, gul); renk ve ikon seçenekleri `dosyalar.php` içinde listelenir. Renk tek başına anlam taşımaz: kimliği ad + ikon verir, renk şerit/dolgu/nokta olarak kullanılır (metin rengi olmaz).
- **Bölüm:** dosyaya özel, görünümler arasında paylaşılır (Kanban'da sütun, Liste'de açılır bölüm). Yeni dosya tek bölümle ("Genel") başlar. En az bir bölüm kalır. Ad en çok 24 karakter, benzersiz. Sıra değiştirme yok.
- **Etiket** (`etiketler.php`): düz (iç içe yok), `id`, `ad`, `renk` (`tokens.css` paletinden). Renk tek başına anlam taşımaz, ad her zaman yazılır. Bir notun birden çok etiketi olabilir.
- Diğer: `ozellikler.php` (`tipler`, `tanimli`), `sorular.php` (rehberli sorular), `kullanici.php` (sahte kullanıcı).

## Menü ve Sayfalar
**Sol menü** (`includes/menu.php`, tüm sayfalarda ortak): Notlar · Dosyalar (liste + "Dosya ekle") · Etiketler (liste) · Takvim · Ajanda · Özellikler · Sihirbaz · ayırıcı · Tamamlandı · Çöp kutusu. Masaüstünde 208px geniş (`--menu-genislik`), ikon solda yazı sağda; liste uzarsa yalnızca orta alan kaydırılır (logo ve kullanıcı sabit). Dosya öğeleri kendi renginde ikon kutusuyla, etiketler renkli noktayla gösterilir (renk adı → değişken eşlemesi `[data-renk]`, `components.css`'te). Menü, değişkenleri sayfa kapsamına sızdırmasın diye kendi işlev kapsamında çalışır. Sayfa menüde `$sayfa['kimlik']` ile (dosya ve etiket sayfalarında ayrıca `$sayfa['dosya']` / `$sayfa['etiket']` id'siyle) seçili görünür.
**Mobil menü (karar 2026-12-07):** 720px altında üstte ince çubuk (☰ + sayfa adı); ☰ aynı menüyü soldan açılan **çekmece** olarak gösterir (Esc, örtüye dokunma ya da ✕ kapatır; açıkken arka plan `inert`, kapanınca odak ☰'ye döner; masaüstüne geçilirse temizlenir).

| Sayfa | Dosya | Not |
|---|---|---|
| Notlar / Dosya | `public/index.php`, `public/dosya.php` | `index.php` Notlar dosyasını açar. `dosya.php?id=<dosya>&gorunum=liste\|kanban\|zaman` (id yok → Notlar, geçersiz görünüm → liste). Denetleyici `includes/dosya-sayfasi.php`. `dosya.php?yeni=1` **yer tutucu** (dosya oluşturma yok). |
| Etiket | `public/etiket.php?id=` | Etiketli notlar, tüm dosyalardan, dosyaya göre gruplu. |
| Tamamlandı | `public/tamamlandi.php` | Tüm dosyalardaki tamamlanmış notlar. |
| Çöp kutusu | `public/cop.php` | Silinen notlar; Geri al / Kalıcı sil. |
| Takvim | `public/takvim.php` | Gün / Hafta / Ay / Yıl. |
| Ajanda | `public/ajanda.php` | Zamanlı notlar bugünden ileriye, gün gün. |
| Özellikler | `public/ozellikler.php` | **Taslak** (tasarımı sonra değişecek). |
| Sihirbaz | `public/sihirbaz.php` | **Boş sayfa** (soru yönetimi buraya gelecek). |
| (uç) | `public/gorunum.php` | Dosya görünümünü hatırlatan POST ucu (204); sayfa değil. |

## Sayfa Kuralları

### Dosya sayfası (Liste · Kanban · Zaman çizelgesi)
- **Üç görünüm aynı sayfada**, aynı not modelini paylaşır; görünüm seçici sayfayı **yenilemez** (`assets/js/dosya.js`): bir görünümde yapılan değişiklik (bölüm, not, zaman) öbürlerinde de görünür. `history.replaceState` adresi günceller; dosya son seçilen görünümü hatırlar: `gorunum.php`'ye `sendBeacon` ile bildirilir, PHP oturumunda tutulur (veritabanı gelince dosya kaydına yazılacak). Hangi görünümlerin bittiği `includes/dosya-gorunum.php` → `dosyaHazirGorunumler()`; yeni görünüm yazılırken bitene kadar oraya eklenmez.
- **Liste ve Kanban aynı DOM'u paylaşır** (`.ls-bolum` bölüm/sütun, `.ls` satır/kart; `#dosya-duzen[data-gorunum]` ile CSS farklı gösterir). Bölüm bileşeni `liste-bolumu.php`, satır `liste-satiri.php`; yeni bölüm `<template id="sablon-bolum">` ile çoğaltılır.
- **Liste:** üstte hızlı ekleme satırı (Enter ya da Ekle; not **ilk bölüme**, zamansız girer). Bölümler açılır/kapanır; başlıkta ad + not sayısı + "+" (o bölüme hızlı ekleme; Enter ekler, Esc vazgeçer) + "…" (yeniden adlandır, sil). Satırda onay kutusu + başlık düğmesi (ayrıntıyı açar) + zaman, hatırlatıcı, etiketler, özellikler. Tamamlanan bölümün sonuna iner, geri alınırsa eski sırasına döner; bölüm içi sıra notun `sira` değerindendir. Liste'de sürükle-bırak yok, taşıma ayrıntı panelindeki Dosya/Bölüm seçicileriyle yapılır.
- **Bölüm yönetimi** (ortak panel `#panel-bolum`): ad en çok 24 karakter ve benzersiz (büyük/küçük harfe duyarsız); en az bir bölüm kalır (sonuncunun silme düğmesi kapalı); silinen bölümün notları sorulan bölüme taşınır, **notlar asla silinmez**; yeni bölüm sona ("Bölüm ekle"nin önüne) eklenir.
- **Kanban:** her sütunun başında "+" ve "…", en sağda "Bölüm ekle"; bölümler yan yana sütun, notlar kart (900px altında sütunlar alt alta). Sütunlar kapanmaz, üstteki hızlı ekleme satırı gizlidir. Taşıma: **sürükle-bırak** (yalnızca Kanban, hedef sütun vurgulanır) **+ her kartta önceki/sonraki bölüm okları** (ilk bölümde "önceki", sonuncuda "sonraki" gizli) **+ ayrıntı panelindeki Bölüm seçicisi**. Bölüme bırakma konumu sırayı değiştirmez.
- **Zaman çizelgesi:** yalnızca zamanlı notlar; zamansız not sayısı üstte bilgi satırında yazar. Günler yatayda, notlar çubuk: başlangıç gününden bitiş gününe uzanır (bitiş yoksa tek gün); üst üste binenler alt satıra iner (açgözlü yerleştirme: başlangıca, sonra uzunluğa göre). Çubuk hep tam günleri kaplar (saat çubuk metninde ve erişilebilir adda). **Yakınlık** Gün / Hafta (varsayılan) / Ay yalnızca gün sütunu genişliğini değiştirir (200/88/36 px, `YAKINLIKLAR`; Gün'de saat+başlık, Hafta/Ay'da yalnızca başlık, tam metin `title` ve `aria-label`'da); yakınlık değişince orta gün korunur. Aralık bugünden 30 gün geri, 90 gün ileri (daha uzak not aralığı genişletir). Açılışta bugün ortalanır; ‹ › görünür genişliğin %75'i kadar kaydırır, "Bugün" ortalar (`prefers-reduced-motion` ise anında). Bugün dikey çizgi (`--bugun-cizgi`) + başlıkta `aria-current="date"`; hafta sonu sütunları tonlu; ay adı kaydırırken solda yapışık kalır. Pano `role="region"` + `tabindex="0"`, kendi kapsayıcısında yatay kaydırılır; çubuklar `<button>` (DOM sırası tarih sırası, 44px), Enter ayrıntıyı açar, Esc'de odak çubuğa döner. Üst şerit `aria-hidden`, tarih bilgisi çubuğun `aria-label`'ında. Panelde yapılan her değişiklik çizelgeyi yeniden çizer (odak, seçim, kaydırma korunur). Zaman çizelgesinde hızlı ekleme yoktur.
- **Not ayrıntı paneli** (sağda, `not-ayrintisi.php`; kullanıcı onaylı): başlık, tamamlandı, dosya, bölüm, zaman (başlangıç/bitiş tarih+saat, doğrulamalı, "Zamanı temizle"), hatırlatıcı (zamansız notta kilitli), etiketler, özellikler (**yalnızca gösterilir**; ekleme/düzenleme yok), Sil (Çöp kutusuna taşır). Değişiklikler anında uygulanır, Kaydet yok. Başka dosyaya taşınan not o dosya sayfasından çıkar. 1000px altında sağdan kayan sayfa, 720px altında tam ekran; o zaman arka plan `inert`, Esc/✕ kapatır, odak tetikleyiciye döner. Görünüm değişince panel kapanır.
- **`?not=<id>`:** ayrıntı paneli o notla açık gelir (denetleyicide `$acNot`, `dosya.js` sonunda `data-ac-not`); not yoksa ya da bu dosyada değilse yok sayılır, her görünümde çalışır. Ajanda kartları buraya bağlanır.

### Koleksiyon sayfaları: Etiket ve Tamamlandı
`includes/koleksiyon-sayfasi.php`; dosya sayfasının satır, bölüm başlığı, ayrıntı paneli bileşenleri ve `dosya.js` yeniden kullanılır (`#dosya-duzen[data-mod="koleksiyon"]`). Süzgece uyan silinmemiş notlar **dosyaya göre gruplanır** (dosya sırasıyla, dosya ikonu başlıkta, notu olmayan grup gizli); satırda notun dosya içindeki yeri (bölüm) görünür. Hızlı ekleme, "+", "…", Bölüm ekle, Kanban/Zaman yoktur. Not süzgece uymaz hale gelince (Etiket'te etiket kaldırıldı; Tamamlandı'da kutu ya da panelden tamamlandı işareti kaldırıldı) listeden çıkar, bildirim verir, odak sayfa başlığına gider. Tamamlandı'da bildirim notun döndüğü yeri söyler ("… yeniden açıldı, Ev & Para › Ödendi yerine döndü"): dosyası ve bölümü hiç değişmediği için **not eski yerine döner**. Etiket'te tamamlama notu çıkarmaz. Panelde Dosya değişirse not yeni dosya grubuna geçer; Sil Çöp kutusuna taşır. Tümü çıkınca boş durum görünür, başlıktaki sayı güncellenir.

### Çöp kutusu (`cop.php`, `assets/js/cop.js`)
`silindi` notlar, en son eklenen üstte; satırda başlık, "Dosya › Bölüm", zaman, etiketler, özellikler. **Geri al** notu kendi dosyasına ve bölümüne döndürür (satır kalkar, bildirim yeri söyler). **Kalıcı sil geri alınamadığı için iki adımlıdır:** önce onay metni (odak "Vazgeç"te), sonra "Evet, kalıcı sil". Satır kalkınca odak sıradaki satıra, yoksa başlığa gider. Çöpteki not Takvim, Ajanda ve dosya sayfalarında görünmez. Çöpü topluca boşaltma yok.

### Takvim (`includes/takvim.php`, `includes/bilesenler/takvim-*.php`, `assets/js/takvim.js`)
- **URL:** `?gorunum=gun|hafta|ay|yil` (geçersiz → ay), `?tarih=Y-m-d` (**referans gün**, aynı zamanda seçili gün; varsayılan bugün), eski `?ay=Y-m` hâlâ çalışır. Görünüm seçici referans günü korur. Önceki/sonraki kendi birimiyle (gün ±1, hafta ±7 gün, ay ±1 ay, yıl ±1 yıl; ay/yıl kaydırmada gün ay sonuna sıkıştırılır: 31 Mart → 30 Nisan). "Bugün" referansı sıfırlar. Hafta pazartesi başlar.
- **İçerik:** yalnızca zamanlı, silinmemiş notlar (`takvimGunlukNotlar()`; Ajanda da aynı gün öğelerini kullanır). Çok günlük notlar her güne yayılır (en çok 366 gün); gün öğesinde `gun_no/gun_toplam`, `ilk/son`, `zaman_etiketi`, `saat_satiri`, `gun_etiketi` ("2/3. gün"), `aralik` bulunur.
- **Ay:** çok günlük notlar günlere yayılan **bantlar**dır (dosya renginde; ay içinde sabit satırda kalır, günler arasında hizalı; en çok 3 satır + "+N"; ad bandın ilk gününde ve her hafta satırının başında, satırdaki uzunluğu kadar yayılır; dar ekranda ince çizgi, ad yok). Tek günlük notlar nokta + ilk notun başlığı.
- **Gün / Hafta:** aynı `<table>` (`takvim-saatli.php`): solda sabit saat sütunu, üstte **"Gün boyu"** satırı (saati olmayan notlar + çok günlük notun devam eden günleri), sonra iki grup "Öğleden önce 00:00–11:00" / "Öğleden sonra 12:00–23:00" (aç/kapa düğmeli). `HH:MM` → `HH:00` satırına (16:30 → 16:00); çok günlük notun ilk günü saati varsa o saat satırında, son günü "→ bitiş saati" ile Gün boyu'nda; tek günde aralık "10:00–12:00". Hücreler `data-tarih` + `data-satir` taşır (JS'in yeni not eklemesi için). Hafta tablosu `min-width` ile geniştir; mobilde kapsayıcısında yatay kaydırılır (`role="region"`, `tabindex="0"`), sayfa taşmaz. Hafta'da panel tablonun altındadır ve gün seçilince görünür olacak şekilde kaydırılır; Gün'de yan panel yok, hızlı ekleme kutusu tablonun üstündedir.
- **Yıl:** 12 küçük ay. **Yoğunluk renklendirmesi askıda:** her gün düğmesinde `data-yogunluk` (not sayısı), her ay kutusunda `data-yogunluk-toplam` + düz metin toplam hazır; `takvim.css`'te renk kuralı yok, yalnızca yorum.
- **Gün paneli (Ay, Hafta, Yıl):** o günün notları (dosya adı, etiketler renkli nokta + ad, özellikler, hatırlatıcı, "2/3. gün", tarih aralığı) + **üstte hızlı ekleme kutusu** ("Ne yapmak istiyorsunuz?" + dosya seçici, varsayılan Notlar; karar 2026-12-07: panelin içinde). Not o tarihle, saatsiz kaydedilir ve ekranda hücrelere yansır (Ay noktaları, Yıl yoğunluğu ve ay toplamı, Hafta/Gün "Gün boyu"); sayfa yenilenince sıfırlanır.
- **Klavye:** Ay ve Yıl ızgarasında tek tab durağı + ok tuşları (←/→ ±1 gün, ↑/↓ ±7 gün, Enter/Boşluk seçer); ay sınırında durur, yıl ızgarasında aylar arası geçer.

### Ajanda (`ajanda.php`, `ajanda-gunu.php`, `ajanda-notu.php`, `assets/js/ajanda.js`)
Tüm dosyalardaki zamanlı, silinmemiş notlar, bugünden ileriye, **yalnızca notu olan günler** gün gün gruplu; bugünün başlığı notu olmasa da görünür ("Bugün için not yok."). Ay değişince ay başlığı girer. Solda gün (sayı + kısa gün adı; bugün koyu daire, "Bugün"/"Yarın" rozeti), ortada saat sütunu (başlangıç saati; saatsiz ve devam eden günler "Gün boyu", son gün "→ bitiş"), yanında not kartı (dosya renginde sol şerit; saat aralığı varsa üstte; dosya, etiketler, hatırlatıcı, özellikler; tamamlananın başlığı üstü çizili). Günün başında saatsizler, sonra saate göre. Dar ekranda gün başlığı notların üstüne geçer. **"Önceki günler"** düğmesi bugünden önceki günleri (ve yalnızca onlardan oluşan ay başlıklarını) açıp kapatır (`data-gecmis hidden`, `aria-expanded` + `aria-controls`, sayfa yenilenmez). Kartın başlığı `dosya.php?id=<dosya>&not=<id>` bağlantısıdır (`::after` ile kartın tamamı tıklanır). Ajanda salt okunurdur; sınır yok (çok not olursa sayfalama düşünülür).

### Özellikler (`ozellikler.php`, `assets/js/ozellikler.js`) — taslak
`includes/veri/ozellikler.php`: `tipler` ve `tanimli` (ad, tip, `ust_uste`, sahte `kullanim` sayısı, `eklenme` tarihi). Tanımlı özellikler kartlar hâlinde (ad, tür, kullanım sayısı, eklenme tarihi, süre türünde zaman çakışması). Üstte arama (Türkçe karakter ve büyük/küçük harf duyarsız: "isin" → "İşin süresi"), tür filtresi (Tümü/Süre/Para/Metin/Sayı, `aria-pressed`) ve sıralama (ada göre, en sık kullanılan, en son eklenen); hepsi JS ile yenilenmeden çalışır. Sıralama DOM sırasını da değiştirir (klavye/ekran okuyucu sırası görünenle aynı kalır). Sonuç özeti `role="status"`; eşleşme yoksa yönlendirici boş durum + "Filtreleri temizle".

### Sihirbaz (`sihirbaz.php`)
Boş sayfa (başlık ve açıklama). Soru yönetimi buraya taşınacak, şimdilik askıda; o zamana kadar sorular yalnızca `includes/veri/sorular.php` dosyasından düzenlenir.

## Ortak Kurallar
- **Hızlı ekleme + rehberli sorular** (`assets/js/rehber.js`, `Ajanda.rehber.oner`): not önce kaydedilir; kutu boş ve odaklı kalır, öneri odağı çalmaz ve kutunun hemen altında `aria-live="polite"` kapta belirir. Kurallar `includes/veri/sorular.php` (anahtarlar **kök hâlinde**: "yemek" değil "yeme", "yemeği" de eşleşsin). Bir not için **en çok 2 soru**; aynı özellik adı bir kez, not zaten sahipse hiç sorulmaz; anahtarı boş "genel" soru **önerilmez**. Öneri: "“Başlık” için soru" + hazır seçenekler (hap düğme) + "Başka…" kutusu + Ekle + **Atla** (bu soru) + **Hepsini atla** (birden çok soruda); Esc kapatır, odak not kutusuna döner. Yeni not eski öneriyi değiştirir; görünüm değişince ya da not silinince kapanır. Cevap nota özellik olarak eklenir (satır/kart/panel anında güncellenir, bildirim verir). Özel cevap doğrulanır: sayı/para türünde sayı, süre türünde en az bir rakam ("45" → "45 dk", "250" → "₺250"). Çıktığı yerler: dosya sayfası (üst ekleme satırının altı `#oneri-hizli`, her bölümün "+" formunun altı `[data-oneri]`, Kanban sütunu dahil) ve Takvim (`#gun-ekle-oneri`); Etiket, Tamamlandı, Çöp, Ajanda'da ekleme yok.
- **Taşıma kuralı:** sürükle-bırak (fare) + **her zaman düğme karşılığı**. HTML5 sürükleme dokunmatik ekranda çalışmaz, telefonda tek yol düğmedir (Kanban'da kart okları ve ayrıntı panelindeki Bölüm/Dosya seçicileri).
- **Veritabanı yokken** her değişiklik (ekle, taşı, tamamla, sil, geri al) yalnızca ekranda görünür ve sayfa yenilenince sıfırlanır; bir sayfada silinen not başka sayfada çöpte görünmez. Tek istisna: dosyanın son seçilen görünümü PHP oturumunda tutulur.
- **Ortak stiller** (`components.css`): sayfa ortasında açılan panel `.acilir-panel--orta`, hata metni `.not-hata`, silme düğmeleri `.dugme--tehlike` / `.dugme--tehlike-dolu`, etiket `.ls__etiket` + `.ls__nokta`.

## Teknik Kurallar
- Framework serbest.
- Arayüz **Türkçe**; kod yorumları **Türkçe**.
- Ön yüz: **düz HTML, CSS ve JavaScript**. React, Tailwind ya da derleme adımı yok.
- HTML'e basılan her metin `e()` ile kaçışlanır. JS'te kullanıcı metni `innerHTML` ile değil `el()` / `textContent` ile eklenir.
- Dosyalar `.php`; ortak parçalar `include`/`require` ile gelir; veri **sahte örnek dizilerden** gelir (`includes/veri/`, tarihler bugüne göre hesaplanır). Veritabanı **henüz yok**; bağlantı kodu yazılmaz.

## Geliştirme Notları
- Bileşenler sayfa kapsamında çalışır: döngü değişkenleri sayfanın değişkenlerini ezebilir (`$dosya` çakışması yüzünden menü kendi işlev kapsamında çalışır, ayrıntı panelinin döngüsü `$dosyaSecenegi` kullanır). Yeni bileşende ayırt edici değişken adları seç.
- Yatay kaydırılan kapsayıcılarda `position: relative` olmalı (konumlu gizli etiketler sayfayı genişletmesin).
- PHP'nin yerleşik sunucusu olmayan adresleri `index.php`'ye düşürür: 404 yalnızca gerçek hostingte görülür.
- Başsız tarayıcı testinde sanal zaman geçişleri ve yumuşak kaydırmayı ilerletmez; geçici test dosyalarını işin sonunda sil.

## Görsel Kimlik
Minimalizm temelli (Obsidian/Linear yaklaşımı), kendi açık renk paletimizle. Kâğıt dokusu yok.
Tüm değerler `public/assets/css/tokens.css` içinde. Bileşenlerde ham renk kodu yazılmaz.
- **Palet:** `#ccd5ae` adaçayı (seçili öğe), `#e9edc9` açık adaçayı (yan menü), `#fefae0` kâğıt (zemin),
  `#faedcd` krem (alt çubuk), `#d4a373` kraft (birincil düğme).
  Metin için eklenen koyu tonlar: mürekkep `#3a2e22`, soluk mürekkep `#6b5a45`. Kraft metin rengi olarak kullanılmaz (kontrastı düşük).
- **Yazı:** sistem yazı tipi (`ui-sans-serif, system-ui`), başlıklarda hafif negatif harf aralığı.
- **Boşluk:** 4px tabanı (4, 8, 12, 16, 20, 24, 32, 40, 48).
- **Köşe:** etiket 9999px, girdi/düğme 8px, kart 12px, ana not alanı 16px.
- **Derinlik:** gölge yok; 1px iç çizgi (`--ic-cizgi`).
- **Erişilebilirlik:** dokunma hedefi en az 44px, odak çerçevesi her zaman görünür, sürüklemenin düğmeyle karşılığı var, `prefers-reduced-motion` destekleniyor. İkonlar SVG (`includes/ikonlar.php`), emoji kullanılmaz.

## Bekleyenler ve Fikirler
- **Dosya oluşturma, yeniden adlandırma, silme yok:** menüdeki "Dosya ekle" yer tutucu sayfaya gider (`dosya.php?yeni=1`, `includes/bilesenler/yakinda.php`).
- **Özellik ekleme/düzenleme** not ayrıntı panelinde yok (özellikler yalnızca gösterilir; rehberli sorular dışında eklenemez).
- **Soru yönetimi** Sihirbaz sayfasında yapılacak; "genel" (anahtarsız) soru şimdilik önerilmiyor.
- Yıl yoğunluk renklendirmesi (askıda), Ajanda sayfalaması, Çöp'ü topluca boşaltma.
- Hatırlatıcılar için ayrı sayfa yok (ayrıntı panelinden kurulur); tüm özellikleri listeleyen sayfa fikri beklemede. Giriş/kayıt ve tanıtım sayfası yok.
- Fikir (şimdi yapılmayacak): taşıma yöntemini kullanıcıya seçenek olarak sunmak (ayrıntı panelindeki seçici ↔ kartta yerel `<select>`).
- **Sonraki aşama:** MySQL, **yönetim paneli** (ders şartı, zorunlu), hosting.

## Klasör Yapısı
- `public/` — sayfalar ve `assets/`
  - `assets/css/` — `tokens.css` (değişkenler), `base.css` (sıfırlama, iskelet), `components.css` (ortak bileşenler), `pages/` (`dosya.css`, `takvim.css`, `ajanda.css`, `cop.css`, `ozellikler.css`)
  - `assets/js/` — `app.js` (ortak: `Ajanda.bildir`, `el`, `ikon`, `veriOku`, tarih yardımcıları, mobil menü), `rehber.js` (rehberli sorular), `dosya.js` (dosya ve koleksiyon sayfaları), `takvim.js`, `ajanda.js`, `cop.js`, `ozellikler.js`
- `includes/` — ortak parçalar
  - `head.php`, `menu.php`, `alt.php`, `yardimcilar.php` (`e()`, tarih ve zaman yardımcıları), `ikonlar.php`, `takvim.php` (takvim yardımcıları), `dosya-sayfasi.php` ve `koleksiyon-sayfasi.php` (sayfa denetleyicileri), `dosya-gorunum.php` (hazır görünümler)
  - `bilesenler/` — dosya sayfası `liste-bolumu.php` (bölüm/sütun), `liste-satiri.php` (satır/kart), `not-ayrintisi.php` (sağdaki panel); `takvim-*.php` (`ust`, `ay`, `saatli`, `yil`, `panel`, `ekle`); `ajanda-gunu.php`, `ajanda-notu.php`; `cop-satiri.php`; `ikon-sablonlari.php` (JS'in kullandığı ikon şablonları); `yakinda.php` (yer tutucu gövde)
  - `veri/` — sahte örnek diziler: `notlar.php`, `dosyalar.php`, `etiketler.php`, `ozellikler.php`, `sorular.php`, `kullanici.php`
- `config/` — yapılandırma dosyaları, **git'e girmez** (`.gitignore`'a eklendi)

Yeni sayfa eklerken: `$sayfa = ['baslik', 'kimlik', 'css' => [...], 'js' => [...]]` tanımla, `head.php` ve `alt.php` dosyalarını `require` et, menüye `includes/menu.php` içinden ekle.

## Çalıştırma
```
php -d opcache.revalidate_freq=0 -S localhost:8000 -t public
```
Bu bilgisayarda PHP'nin opcache'i komut satırında açık ve dosyaları 180 saniye önbellekte tutuyor.
`-d opcache.revalidate_freq=0` olmadan yapılan değişiklikler sunucuda 3 dakikaya kadar görünmez.
