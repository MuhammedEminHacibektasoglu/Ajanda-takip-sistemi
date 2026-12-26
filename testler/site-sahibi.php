<?php
// Site sahibi: başka yönetici askıya alamaz, yetkisini alamaz, silemez; öbür yöneticilerde kurallar değişmez.
require __DIR__ . '/ortak.php';

geciciKullanici(function (int $sahip): void {
    geciciKullanici(function (int $diger) use ($sahip): void {
        $pdo = Veritabani::baglan();
        $pdo->prepare("UPDATE kullanicilar SET rol = 'yonetici' WHERE id IN (?, ?)")->execute([$sahip, $diger]);
        $pdo->prepare('UPDATE kullanicilar SET site_sahibi = 1 WHERE id = ?')->execute([$sahip]);
        $eposta = Kullanici::bul($sahip)['eposta'];
        $eylemler = [
            'askıya alma'  => fn() => YonetimKullanici::askiyaAl($diger, $sahip, ''),
            'yetki alma'   => fn() => YonetimKullanici::yetkiyiAl($diger, $sahip),
            'silme'        => fn() => YonetimKullanici::sil($diger, $sahip, $eposta),
        ];
        foreach ($eylemler as $ad => $eylem) {
            try {
                $eylem();
                esit("sahibe $ad", 'hata', 'kabul edildi');
            } catch (DogrulamaHatasi $h) {
                esit("sahibe $ad reddedilir", [409, true], [$h->http, str_starts_with($h->getMessage(), 'Site sahibi')]);
            }
        }
        $k = Kullanici::bul($sahip);
        esit('sahip değişmedi', ['yonetici', 'aktif'], [$k['rol'], $k['durum']]);

        YonetimKullanici::askiyaAl($sahip, $diger, '');
        YonetimKullanici::etkinlestir($sahip, $diger);
        YonetimKullanici::yetkiyiAl($sahip, $diger);
        esit('sahip öbür yöneticinin yetkisini alır', 'kullanici', Kullanici::bul($diger)['rol']);
    });
});
echo "Hepsi geçti.\n";
