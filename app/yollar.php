<?php
// Tüm yollar tek yerde. Hesap sayfaları gerçek; uygulama sayfaları şimdilik "Yakında" gövdesi döndürür.

return function (Router $r): void {
    // Herkese açık
    $r->get('/', [SayfaDenetleyici::class, 'tanitim']);

    // Hesap
    $r->get('/kayit', [KayitDenetleyici::class, 'form'], ['misafir']);
    $r->post('/kayit', [KayitDenetleyici::class, 'gonder'], ['misafir']);
    $r->get('/giris', [GirisDenetleyici::class, 'form'], ['misafir']);
    $r->post('/giris', [GirisDenetleyici::class, 'gonder'], ['misafir']);
    $r->post('/cikis', [GirisDenetleyici::class, 'cikis']);
    $r->get('/eposta-dogrula', [EpostaDogrulamaDenetleyici::class, 'onay']);
    $r->post('/eposta-dogrula', [EpostaDogrulamaDenetleyici::class, 'dogrula']);
    $r->post('/eposta-dogrula/yeniden-gonder', [EpostaDogrulamaDenetleyici::class, 'yenidenGonder'], ['giris_gerekli']);
    $r->get('/sifremi-unuttum', [SifreDenetleyici::class, 'unuttumForm'], ['misafir']);
    $r->post('/sifremi-unuttum', [SifreDenetleyici::class, 'unuttumGonder'], ['misafir']);
    $r->get('/sifre-sifirla', [SifreDenetleyici::class, 'sifirlaForm']);
    $r->post('/sifre-sifirla', [SifreDenetleyici::class, 'sifirlaGonder']);

    // Yasal metinler
    $r->get('/kullanim-sartlari', [YasalDenetleyici::class, 'kullanimSartlari']);
    $r->get('/kvkk', [YasalDenetleyici::class, 'kvkk']);

    // Uygulama (giriş gerekir)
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
