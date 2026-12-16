# Günlük Ajanda Takip Sistemi

Kısa görevler alıp onları listelerde, takvimde ve günlük ajandada takip etmeye yarayan bir web uygulaması.

> **Bu bir üniversite ders projesidir, gerçek bir hizmet değildir.** Sitede verilerin güvenliği ve gizliliği garanti edilmez; önemli ya da hassas bilgi girmeyin.

Canlı adres: **https://hacibektasoglukouprojeleri.store**

## Ne yapar?

- **Kısa görevler, eklentiler:** Görev yalnızca bir başlıktır ("Mat101 ödev"). Tarih, açıklama, konum, harcama, süre, dosya, bağlantı gibi her şey göreve **eklenti** olarak eklenir. Kullanıcı kendi eklenti türlerini de oluşturabilir.
- **Gelen Kutusu:** Bugünün ve önümüzdeki günlerin görevleri ajanda düzeninde, gün ya da hafta görünümüyle.
- **Görevler:** Aynı listeyi iki biçimde görme: **Liste** ve **Kanban** (bölümler sütun olur, sürükle-bırak). Ayrı sekme **Zaman çizelgesi** tüm listelerin tarihli görevlerini günler boyunca çubuk olarak gösterir.
- **Takvim:** Gün, hafta, ay ve yıl görünümleri; güne ya da saate tıklayarak hızlı görev ekleme.
- **Asistan:** Hazır ya da kullanıcının oluşturduğu şablonlarla soru sorarak görev oluşturur (ör. "Ödev hangi dersin? Son teslim tarihi ne?"). Periyodik şablonlar (haftalık harcama, uyku düzeni) belirlenen zamanda soru gönderir.
- **Bildirimler:** Site içi bildirim zili, tarayıcı bildirimi, göreve özel hatırlatıcılar ve e-posta özeti.
- **Arama:** Başlıklarda ve metin eklentilerinde Türkçe karakter duyarsız arama.
- **Hesap:** Kayıt, e-posta doğrulama, şifre sıfırlama, ayarlar, hesabı silme.
- **Yönetim paneli:** Kullanıcıları listeleme, askıya alma, yönetici yetkisi verme, silme ve işlem kayıtları.

## Teknolojiler

- **PHP 8.1+** (framework yok; her satır açıklanabilir olsun diye düz PHP)
- **MySQL / MariaDB** (PDO, yalnızca hazırlıklı sorgular)
- **HTML, CSS, JavaScript** (kütüphane ve derleme adımı yok)
- **PHPMailer** (e-posta gönderimi; `lib/` içinde)

Güvenlik önlemleri: şifreler `password_hash` ile saklanır; her formda CSRF koruması vardır; sıkı içerik güvenlik politikası (CSP) uygulanır; giriş denemeleri ve istekler hız sınırına tabidir; her veri sorgusu kullanıcıya göre süzülür.

## Klasörler

```
public/       web kökü: index.php (tüm istekler buradan geçer), CSS, JS
app/          çekirdek, denetleyiciler, modeller, görünümler
config/       ayar dosyası örneği (gerçek ayar dosyası depoda yok)
veritabani/   şema, hazır veriler, göçler
cron/         zamanlanmış görev (bildirimler, periyodik sorular, temizlik)
lib/          PHPMailer
depo/         yüklemeler, oturumlar, günlükler (içeriği depoda yok)
```

## Yerelde çalıştırma

1. Bir MariaDB/MySQL veritabanı oluşturun ve sırasıyla `veritabani/sema.sql` ile `veritabani/ornek-veri.sql` dosyalarını içe aktarın.
2. `config/config.ornek.php` dosyasını `config/config.php` adıyla kopyalayıp veritabanı bilgilerini girin; `ortam` değerini `gelistirme` yapın.
3. Sunucuyu başlatın:
   ```
   php -S localhost:8000 -t public public/index.php
   ```
4. İsteğe bağlı deneme verisi: `php veritabani/gelistirme-tohum.php`

Sunucuya kurulum (Hostinger dahil) adım adım [KURULUM.md](KURULUM.md) dosyasında anlatılır.

## Geliştiren

Muhammet Emin Hacıbektaşoğlu, üniversite ders projesi (2026).
