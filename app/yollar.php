<?php
// Tüm yollar tek yerde. Şimdilik uygulama sayfaları "Yakında" gövdesi döndürür.

return function (Router $r): void {
    // Herkese açık
    $r->get('/', [SayfaDenetleyici::class, 'tanitim']);
    $r->get('/giris', fn() => SayfaDenetleyici::yakinda('Giriş', 'giris', 'acik'), ['misafir']);

    // Uygulama (giriş gerekir). Giriş henüz olmadığından hepsi /giris'e yönlenir.
    $uygulama = [
        '/yeni-not'              => ['Yeni Not', 'yeni-not'],
        '/gelen-kutusu'          => ['Gelen Kutusu', 'gelen-kutusu'],
        '/notlar'                => ['Notlar', 'notlar'],
        '/takvim'                => ['Takvim', 'takvim'],
        '/ara'                   => ['Ara', 'ara'],
        '/asistan'               => ['Asistan', 'asistan'],
        '/ayarlar'               => ['Ayarlar', 'ayarlar'],
    ];
    foreach ($uygulama as $yol => [$baslik, $kimlik]) {
        $r->get($yol, fn() => SayfaDenetleyici::yakinda($baslik, $kimlik), ['giris_gerekli']);
    }
    $r->get('/yonetim/kullanicilar', fn() => SayfaDenetleyici::yakinda('Kullanıcılar', 'yonetim'), ['yonetici']);
};
