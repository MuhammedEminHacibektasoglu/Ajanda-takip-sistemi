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
    $r->get('/eposta-degistir', [EpostaDegistirDenetleyici::class, 'onay']);
    $r->post('/eposta-degistir', [EpostaDegistirDenetleyici::class, 'degistir']);
    $r->post('/eposta-dogrula/yeniden-gonder', [EpostaDogrulamaDenetleyici::class, 'yenidenGonder'], ['giris_gerekli']);
    $r->get('/sifremi-unuttum', [SifreDenetleyici::class, 'unuttumForm'], ['misafir']);
    $r->post('/sifremi-unuttum', [SifreDenetleyici::class, 'unuttumGonder'], ['misafir']);
    $r->get('/sifre-sifirla', [SifreDenetleyici::class, 'sifirlaForm']);
    $r->post('/sifre-sifirla', [SifreDenetleyici::class, 'sifirlaGonder']);

    // Yasal metinler
    $r->get('/kullanim-sartlari', [YasalDenetleyici::class, 'kullanimSartlari']);
    $r->get('/kvkk', [YasalDenetleyici::class, 'kvkk']);

    // Uygulama (giriş gerekir)
    // Yeni Not, not ayrıntısı, ayarlar
    $giris = ['giris_gerekli'];
    $r->get('/yeni-gorev', [YeniNotDenetleyici::class, 'goster'], $giris);
    $r->get('/gorevler', [NotlarSayfasiDenetleyici::class, 'sistemListesi'], $giris);
    $r->get('/gorevler/tamamlananlar', [NotlarSayfasiDenetleyici::class, 'tamamlananlar'], $giris);
    $r->get('/gorevler/cop', [NotlarSayfasiDenetleyici::class, 'cop'], $giris);
    $r->get('/gorevler/etiket/{id}', [NotlarSayfasiDenetleyici::class, 'etiket'], $giris);
    $r->get('/gorevler/{id}', [NotlarSayfasiDenetleyici::class, 'liste'], $giris);
    // Eski adresler (sayfa adları değişti): sorgu dizgisi korunarak kalıcı yönlendirme
    $eskiYol = function (string $yeni) {
        return function (array $p) use ($yeni): void {
            $sorgu = (string) ($_SERVER['QUERY_STRING'] ?? '');
            $yeni = str_replace('{id}', rawurlencode($p['id'] ?? ''), $yeni);
            Yanit::yonlendir($yeni . ($sorgu !== '' ? '?' . $sorgu : ''), 301);
        };
    };
    $r->get('/yeni-not', $eskiYol('/yeni-gorev'));
    $r->get('/notlar', $eskiYol('/gorevler'));
    $r->get('/notlar/tamamlananlar', $eskiYol('/gorevler/tamamlananlar'));
    $r->get('/notlar/cop', $eskiYol('/gorevler/cop'));
    $r->get('/notlar/{id}', $eskiYol('/gorevler/{id}'));
    $r->get('/asistan', [AsistanSayfasiDenetleyici::class, 'liste'], $giris);
    $r->get('/asistan/sablon/yeni', [AsistanSayfasiDenetleyici::class, 'yeniSablon'], $giris);
    $r->get('/asistan/sablon/{id}', [AsistanSayfasiDenetleyici::class, 'sablon'], $giris);
    $r->get('/asistan/kullan/{id}', [AsistanSayfasiDenetleyici::class, 'kullan'], $giris);
    $r->get('/gelen-kutusu', [GelenKutusuDenetleyici::class, 'goster'], $giris);
    $r->get('/takvim', [TakvimSayfasiDenetleyici::class, 'goster'], $giris);
    $r->get('/zaman-cizelgesi', [ZamanCizelgesiSayfasiDenetleyici::class, 'goster'], $giris);
    $r->get('/istatistik', $eskiYol('/ayarlar/istatistik'));
    $r->get('/ayarlar/istatistik', [IstatistikSayfasiDenetleyici::class, 'goster'], $giris);
    $r->get('/yardim', [SayfaDenetleyici::class, 'yardim'], $giris);
    $r->get('/ara', [AramaSayfasiDenetleyici::class, 'goster'], $giris);
    $r->get('/ayarlar', [HesapAyarlariDenetleyici::class, 'profil'], $giris);
    $r->post('/ayarlar', [HesapAyarlariDenetleyici::class, 'profilKaydet'], $giris);
    $r->get('/ayarlar/guvenlik', [HesapAyarlariDenetleyici::class, 'guvenlik'], $giris);
    $r->post('/ayarlar/eposta', [HesapAyarlariDenetleyici::class, 'epostaDegistir'], $giris);
    $r->post('/ayarlar/sifre', [HesapAyarlariDenetleyici::class, 'sifreDegistir'], $giris);
    $r->post('/ayarlar/oturumlar-kapat', [HesapAyarlariDenetleyici::class, 'digerOturumlariKapat'], $giris);
    $r->get('/ayarlar/hesap', [HesapAyarlariDenetleyici::class, 'hesap'], $giris);
    $r->post('/ayarlar/hesap-sil', [HesapAyarlariDenetleyici::class, 'hesapSil'], $giris);
    $r->get('/ayarlar/eklentiler', [AyarlarDenetleyici::class, 'eklentiler'], $giris);
    $r->get('/ayarlar/bildirimler', [AyarlarDenetleyici::class, 'bildirimler'], $giris);
    $r->post('/ayarlar/bildirimler', [AyarlarDenetleyici::class, 'bildirimleriKaydet'], $giris);
    $r->get('/dosya/{id}', [YuklemeDenetleyici::class, 'indir'], $giris);

    // JSON API (giriş gerekir; POST'larda CSRF başlığı yönlendiricide kendiliğinden denetlenir).
    // Güncelleme ve silme de POST'tur: bazı hostinglerde PUT/DELETE kapalıdır.
    $r->get('/api/ara', [AramaApiDenetleyici::class, 'ara'], $giris);
    $r->get('/api/takvim', [TakvimApiDenetleyici::class, 'listele'], $giris);
    $r->get('/api/takvim/sayim', [TakvimApiDenetleyici::class, 'sayim'], $giris);
    $r->get('/api/istatistik', [IstatistikApiDenetleyici::class, 'getir'], $giris);
    $r->get('/api/gelen-kutusu', [GelenKutusuApiDenetleyici::class, 'getir'], $giris);
    $r->get('/api/bildirimler', [BildirimApiDenetleyici::class, 'listele'], $giris);
    $r->post('/api/bildirimler/okundu', [BildirimApiDenetleyici::class, 'hepsiOkundu'], $giris);
    $r->post('/api/bildirimler/{id}/okundu', [BildirimApiDenetleyici::class, 'okundu'], $giris);
    // Asistan: "bekleyenler" yolları {id}'li yollardan ÖNCE tanımlanır (yoksa "bekleyenler" bir id sanılır)
    $r->get('/api/asistan/bekleyenler', [AsistanApiDenetleyici::class, 'bekleyenler'], $giris);
    $r->post('/api/asistan/bekleyenler/{id}/atla', [AsistanApiDenetleyici::class, 'bekleyenAtla'], $giris);
    $r->get('/api/asistan', [AsistanApiDenetleyici::class, 'listele'], $giris);
    $r->post('/api/asistan', [AsistanApiDenetleyici::class, 'olustur'], $giris);
    $r->get('/api/asistan/{id}', [AsistanApiDenetleyici::class, 'getir'], $giris);
    $r->post('/api/asistan/{id}', [AsistanApiDenetleyici::class, 'guncelle'], $giris);
    $r->post('/api/asistan/{id}/sil', [AsistanApiDenetleyici::class, 'sil'], $giris);
    $r->post('/api/asistan/{id}/kopyala', [AsistanApiDenetleyici::class, 'kopyala'], $giris);
    $r->post('/api/asistan/{id}/etkinlestir', [AsistanApiDenetleyici::class, 'etkinlestir'], $giris);
    $r->post('/api/asistan/{id}/kapat', [AsistanApiDenetleyici::class, 'kapat'], $giris);
    $r->post('/api/asistan/{id}/onizleme', [AsistanApiDenetleyici::class, 'onizleme'], $giris);
    $r->post('/api/asistan/{id}/olustur', [AsistanApiDenetleyici::class, 'notOlustur'], $giris);
    $r->post('/api/notlar/{id}/sablon-taslagi', [NotApiDenetleyici::class, 'sablonTaslagi'], $giris);
    $r->get('/api/notlar', [NotApiDenetleyici::class, 'listele'], $giris);
    $r->post('/api/notlar', [NotApiDenetleyici::class, 'olustur'], $giris);
    $r->get('/api/notlar/{id}', [NotApiDenetleyici::class, 'getir'], $giris);
    $r->post('/api/notlar/{id}', [NotApiDenetleyici::class, 'guncelle'], $giris);
    $r->post('/api/notlar/{id}/cope-at', [NotApiDenetleyici::class, 'copeAt'], $giris);
    $r->post('/api/notlar/{id}/geri-al', [NotApiDenetleyici::class, 'geriAl'], $giris);
    $r->post('/api/notlar/{id}/eklentiler', [EklentiApiDenetleyici::class, 'ekle'], $giris);
    $r->post('/api/notlar/{id}/ertele', [NotApiDenetleyici::class, 'ertele'], $giris);
    $r->post('/api/notlar/{id}/tekrarla', [NotApiDenetleyici::class, 'tekrarla'], $giris);
    $r->post('/api/notlar/{id}/tekrari-bitir', [NotApiDenetleyici::class, 'tekrariBitir'], $giris);
    $r->post('/api/notlar/{id}/hatirlaticilar', [NotApiDenetleyici::class, 'hatirlaticilar'], $giris);
    $r->post('/api/eklentiler/{id}', [EklentiApiDenetleyici::class, 'guncelle'], $giris);
    $r->post('/api/eklentiler/{id}/sil', [EklentiApiDenetleyici::class, 'sil'], $giris);
    $r->get('/api/eklenti-turleri', [EklentiTuruApiDenetleyici::class, 'listele'], $giris);
    $r->post('/api/eklenti-turleri', [EklentiTuruApiDenetleyici::class, 'olustur'], $giris);
    $r->post('/api/eklenti-turleri/{id}', [EklentiTuruApiDenetleyici::class, 'guncelle'], $giris);
    $r->post('/api/eklenti-turleri/{id}/sil', [EklentiTuruApiDenetleyici::class, 'sil'], $giris);
    $r->post('/api/notlar/{id}/tasi', [NotApiDenetleyici::class, 'tasi'], $giris);
    $r->post('/api/notlar/{id}/kalici-sil', [NotApiDenetleyici::class, 'kaliciSil'], $giris);
    $r->post('/api/etiketler/{id}', [EtiketApiDenetleyici::class, 'guncelle'], $giris);
    $r->post('/api/etiketler/{id}/sil', [EtiketApiDenetleyici::class, 'sil'], $giris);
    $r->post('/api/notlar/{id}/etiketler', [EtiketApiDenetleyici::class, 'goreveEkle'], $giris);
    $r->post('/api/notlar/{id}/etiketler/{etiket}/sil', [EtiketApiDenetleyici::class, 'gorevdenCikar'], $giris);
    $r->get('/api/listeler', [ListeApiDenetleyici::class, 'listele'], $giris);
    $r->post('/api/listeler', [ListeApiDenetleyici::class, 'olustur'], $giris);
    $r->post('/api/listeler/{id}', [ListeApiDenetleyici::class, 'guncelle'], $giris);
    $r->post('/api/listeler/{id}/sil', [ListeApiDenetleyici::class, 'sil'], $giris);
    $r->post('/api/listeler/{id}/gorunum', [ListeApiDenetleyici::class, 'gorunum'], $giris);
    $r->post('/api/listeler/{id}/bolumler', [ListeApiDenetleyici::class, 'bolumEkle'], $giris);
    $r->post('/api/bolumler/{id}', [BolumApiDenetleyici::class, 'guncelle'], $giris);
    $r->post('/api/bolumler/{id}/sil', [BolumApiDenetleyici::class, 'sil'], $giris);
    $r->post('/api/yuklemeler', [YuklemeDenetleyici::class, 'yukle'], $giris);
    $r->post('/api/yuklemeler/{id}/sil', [YuklemeDenetleyici::class, 'bagsizSil'], $giris);

    // Yönetim paneli (yalnızca yönetici; kurallar ayrıca modelde denetlenir)
    $yonetici = ['yonetici'];
    $r->get('/yonetim', fn() => Yanit::yonlendir('/yonetim/kullanicilar'), $yonetici);
    $r->get('/yonetim/kullanicilar', [YonetimKullanicilarDenetleyici::class, 'liste'], $yonetici);
    $r->get('/yonetim/kullanicilar/{id}', [YonetimKullanicilarDenetleyici::class, 'ayrinti'], $yonetici);
    $r->post('/yonetim/kullanicilar/{id}/askiya-al', [YonetimKullanicilarDenetleyici::class, 'askiyaAl'], $yonetici);
    $r->post('/yonetim/kullanicilar/{id}/etkinlestir', [YonetimKullanicilarDenetleyici::class, 'etkinlestir'], $yonetici);
    $r->post('/yonetim/kullanicilar/{id}/yonetici-yap', [YonetimKullanicilarDenetleyici::class, 'yoneticiYap'], $yonetici);
    $r->post('/yonetim/kullanicilar/{id}/yetkiyi-al', [YonetimKullanicilarDenetleyici::class, 'yetkiyiAl'], $yonetici);
    $r->post('/yonetim/kullanicilar/{id}/sil', [YonetimKullanicilarDenetleyici::class, 'sil'], $yonetici);
    $r->post('/yonetim/kullanicilar/{id}/dogrulama-gonder', [YonetimKullanicilarDenetleyici::class, 'dogrulamaGonder'], $yonetici);
    $r->get('/yonetim/kayitlar', [YonetimKayitDenetleyici::class, 'liste'], $yonetici);
};
