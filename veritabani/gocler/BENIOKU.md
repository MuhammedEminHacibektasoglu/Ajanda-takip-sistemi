# Göçler

Göçler `sema.sql` kurulu bir veritabanına sonradan uygulanır; numara sırasıyla çalıştırılır. Yeni kurulumda gerekmez (`sema.sql` zaten günceldir).

## Sıra

1. `001-hatirlatici-tetik.sql` (mysql ile): `hatirlaticilar.tetik_utc` sütununu ve bildirim dizinini ekler.
2. `001b-tetik-doldur.php` (**001'den hemen sonra, bir kez**): mevcut hatırlatıcıların `tetik_utc` değerini hesaplar.
   `php veritabani/gocler/001b-tetik-doldur.php` — idempotent; yalnızca CLI. Bu adım atlanırsa mevcut hatırlatıcılar tetik NULL kaldığı için
   cron tarafından hiç işlenmez. Geçmişe düşen tetikler bildirim üretmeden kapatılır; ana tarihi olmayan notların hatırlatıcıları silinir.
   Bu adımı cron'u ilk kez çalıştırmadan önce yapın.
3. `002-asistan-bekleyenler.sql` (mysql ile): periyodik sorular için `asistan_bekleyenler` tablosu.
4. `003-yonetim-kayitlari.sql` (mysql ile): yönetim paneli denetim kaydı tablosu `yonetim_kayitlari`.
5. `004-oturum-surumu.sql` (mysql ile): `kullanicilar.oturum_surumu` (şifre değişince diğer oturumları düşürür). Açık oturumlar bir kez düşer.

## İlk yönetici
Yönetim paneline girecek ilk hesap panelden atanamaz. Hesabı normal kayıtla açtıktan sonra sunucuda (yalnızca CLI):
`php veritabani/yonetici-yap.php eposta@ornek.com` (hesabı yönetici yapar; askıdaysa etkinleştirir).
