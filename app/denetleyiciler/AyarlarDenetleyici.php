<?php
// /ayarlar ve alt bölümleri: eklenti türleri, bildirimler (Aşama 8 profil, şifre vb. ekler).

class AyarlarDenetleyici
{
    public function index(): void
    {
        Yanit::html(Gorunum::cizdir('ayarlar', ['baslik' => 'Ayarlar', 'kimlik' => 'ayarlar', 'css' => ['ayarlar']]));
    }

    public function eklentiler(): void
    {
        Yanit::html(Gorunum::cizdir('ayarlar-eklentiler', [
            'baslik' => 'Eklenti türleri',
            'kimlik' => 'ayarlar',
            'css'    => ['eklentiler', 'ayarlar'],
            'js'     => ['eklentiler', 'ayarlar-eklentiler'],
            'sayfaVerisi' => ['turler' => EklentiTuru::hepsi((int) Oturum::kullanici()['id'])],
        ]));
    }

    /** /ayarlar/bildirimler: e-posta özeti, "yaklaşan" gün sayısı, tarayıcı bildirimi, saat dilimi. */
    public function bildirimler(): void
    {
        $this->bildirimSayfasi(BildirimAyari::bul((int) Oturum::kullanici()['id']), []);
    }

    public function bildirimleriKaydet(): void
    {
        $kid = (int) Oturum::kullanici()['id'];
        $gun = trim(postMetni('gun_sayisi'));
        $girdi = [
            'eposta_acik' => postMetni('eposta_acik') === '1',
            'siklik' => postMetni('siklik'),
            'gonderim_saati' => postMetni('gonderim_saati'),
            'gun_sayisi' => ctype_digit($gun) && strlen($gun) <= 3 ? (int) $gun : null,
            'tarayici_bildirimi' => postMetni('tarayici_bildirimi') === '1',
            'saat_dilimi' => postMetni('saat_dilimi'),
        ];
        try {
            BildirimAyari::kaydet($kid, $girdi);
        } catch (DogrulamaHatasi $h) {
            // Girilen değerler korunur; geçersiz alanlar işaretlenir
            $this->bildirimSayfasi($girdi + ['son_ozet' => null], $h->alanlar, $h->getMessage(), 422);
            return;
        }
        Oturum::flash('basari', 'Bildirim ayarları kaydedildi.');
        Yanit::yonlendir('/ayarlar/bildirimler');
    }

    private function bildirimSayfasi(array $ayar, array $hatalar, ?string $formHatasi = null, int $kod = 200): void
    {
        $bolgeler = [];
        foreach (DateTimeZone::listIdentifiers() as $tz) {
            $bolgeler[str_contains($tz, '/') ? explode('/', $tz)[0] : 'Diğer'][] = $tz;
        }
        Yanit::html(Gorunum::cizdir('ayarlar-bildirimler', [
            'baslik' => 'Bildirim ayarları',
            'kimlik' => 'ayarlar',
            'css' => ['ayarlar'],
            'js' => ['ayarlar-bildirimler'],
            'ayar' => $ayar,
            'hatalar' => $hatalar,
            'formHatasi' => $formHatasi,
            'bolgeler' => $bolgeler,
            'dogrulandi' => !empty(Oturum::kullanici()['dogrulandi']),
        ]), $kod);
    }
}
