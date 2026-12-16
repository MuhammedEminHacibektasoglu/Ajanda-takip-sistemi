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
6. `005-asistan-kopya-tekil.sql` (mysql ile): aynı hazır periyodik şablonun yinelenen kullanıcı kopyalarını temizler (en eskisi kalır; diğerlerinin bekleyenleri "kaçırıldı", kendileri silinir) ve `UNIQUE (kullanici_id, kaynak_sablon_id)` ekler. Bir kez çalıştırın.
7. `006-hiz-kayitlari.sql` (mysql ile): IP başına hız sınırı için `hiz_kayitlari` tablosu. Yeni config anahtarları (`hiz_siniri`, `guvenilir_vekiller`) isteğe bağlıdır; yoksa varsayılanlar geçerlidir.
8. `007-sistem-listesi-gorevlerim.sql` (mysql ile): sistem listesinin adını "Notlar" -> "Görevlerim" yapar; aynı adlı sıradan kullanıcı listesi önce "Görevlerim (<id>)" olur. Bir kez çalıştırın (tekrarı zararsızdır). `sema.sql`'de ad yoktur (ad kodda atanır).
9. `008-onem-derecesi.sql` (mysql ile): `notlar.onemli` yerine `notlar.onem` (0-5); eski önemli notlar 3 olur, eski sütun ve dizini silinir. **Bir kez** çalıştırın (tekrarı hata verir: sütun yok); kodla birlikte (aynı yayında) uygulanmalı.

### Mevcut kurulumlar için hazır veri ("Uyku kalitesi" türü, Uyku düzeni 2. sorusu)
Hazır tür "Uyku kalitesi" ve "Uyku düzeni" şablonunun 2. sorusu Aşama 7 sırasında eklendi. `veritabani/ornek-veri.sql` **tekrar çalıştırılabilir**
(var olan hazır tür/şablon/soru yeniden eklenmez), bu yüzden mevcut kurulumda göçlerden sonra şunu çalıştırmak yeter:
`mysql -u … ajanda < veritabani/ornek-veri.sql`. Yeni kurulumda `sema.sql` + `ornek-veri.sql` zaten yeterlidir.
İsteğe bağlı: eski kurulumlarda hazır şablonlar `aktif = 1` kayıtlıdır (yeni kurulumda `0`); zararsızdır (`sonraki_calisma` boş olduğundan cron onları işlemez),
istenirse `UPDATE asistan_sablonlari SET aktif = 0 WHERE kullanici_id IS NULL;` ile eşitlenir.

Şema doğrulaması (Aşama 12): `a4438f7` şeması + göçler 001–006 uygulanınca elde edilen şema, `sema.sql` temiz kurulumuyla (`mysqldump --no-data`) aynıdır (yalnızca dizinlerin dökümdeki sırası farklı). `dd0719d` (Aşama 1 ilk şeması) için göç yoktur; o şemadan gelen kurulum yeniden kurulmalıdır.

## İlk yönetici
Yönetim paneline girecek ilk hesap panelden atanamaz. Hesabı normal kayıtla açtıktan sonra sunucuda (yalnızca CLI):
`php veritabani/yonetici-yap.php eposta@ornek.com` (hesabı yönetici yapar; askıdaysa etkinleştirir).
