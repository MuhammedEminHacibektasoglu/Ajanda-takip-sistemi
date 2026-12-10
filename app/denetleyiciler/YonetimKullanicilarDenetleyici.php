<?php
// Yönetim paneli: kullanıcı listesi, ayrıntı ve eylemler. Yollar 'yonetici' ara katmanıyla korunur;
// kurallar (kendini askıya alma, son yönetici vb.) ayrıca YonetimKullanici modelinde denetlenir.

class YonetimKullanicilarDenetleyici
{
    public function liste(): void
    {
        $suz = [];
        foreach (['q', 'rol', 'durum', 'sirala', 'yon', 'sayfa'] as $ad) {
            $suz[$ad] = is_string($_GET[$ad] ?? null) ? $_GET[$ad] : '';
        }
        $sonuc = YonetimKullanici::liste($suz);
        Yanit::html(Gorunum::cizdir('yonetim-kullanicilar', [
            'baslik' => 'Kullanıcılar',
            'kimlik' => 'yonetim',
            'css'    => ['yonetim'],
            'ozet'   => YonetimKullanici::ozet(),
            'sonuc'  => $sonuc,
            'tz'     => Kullanici::saatDilimi((int) Oturum::kullanici()['id']),
        ]));
    }

    public function ayrinti(array $p): void
    {
        $id = $this->id($p);
        $k = YonetimKullanici::ayrinti($id);
        if ($k === null) {
            Yanit::hata(404, 'Kullanıcı bulunamadı.');
            return;
        }
        $benId = (int) Oturum::kullanici()['id'];
        Yanit::html(Gorunum::cizdir('yonetim-kullanici', [
            'baslik'    => 'Kullanıcı: ' . $k['eposta'],
            'kimlik'    => 'yonetim',
            'css'       => ['yonetim'],
            'js'        => ['yonetim'],
            'k'         => $k,
            'kendisi'   => $id === $benId,
            'girisler'  => YonetimKullanici::sonGirisler($k['eposta']),
            'kayitlar'  => YonetimKaydi::son(20, $id),
            'tz'        => Kullanici::saatDilimi($benId),
        ]));
    }

    public function askiyaAl(array $p): void
    {
        $gerekce = trim(postMetni('gerekce'));
        if (mb_strlen($gerekce) > 500) {
            $this->bitir($this->id($p), 'hata', 'Gerekçe en çok 500 karakter olabilir.');
        }
        $this->calistir($p, 'Hesap askıya alındı; açık oturumları bir sonraki istekte düşer.', function (int $yonetici, int $hedef) use ($gerekce): void {
            $h = YonetimKullanici::askiyaAl($yonetici, $hedef, $gerekce);
            Posta::sablonlaGonder($h['eposta'], 'Hesabın askıya alındı', 'askiya', ['ad' => $h['ad'], 'gerekce' => $gerekce]);
        });
    }

    public function etkinlestir(array $p): void
    {
        $this->calistir($p, 'Hesap yeniden etkinleştirildi.', fn(int $y, int $h) => YonetimKullanici::etkinlestir($y, $h));
    }

    public function yoneticiYap(array $p): void
    {
        $this->calistir($p, 'Kullanıcı yönetici yapıldı.', fn(int $y, int $h) => YonetimKullanici::yoneticiYap($y, $h));
    }

    public function yetkiyiAl(array $p): void
    {
        $this->calistir($p, 'Yönetici yetkisi alındı.', fn(int $y, int $h) => YonetimKullanici::yetkiyiAl($y, $h));
    }

    public function sil(array $p): void
    {
        $onay = postMetni('onay_eposta');
        try {
            YonetimKullanici::sil((int) Oturum::kullanici()['id'], $this->id($p), $onay);
        } catch (DogrulamaHatasi $h) {
            $this->bitir($this->id($p), 'hata', $h->getMessage(), $h->http);
        }
        Oturum::flash('basari', 'Hesap ve tüm verisi silindi.');
        Yanit::yonlendir('/yonetim/kullanicilar');
    }

    public function dogrulamaGonder(array $p): void
    {
        $id = $this->id($p);
        try {
            $gitti = YonetimKullanici::dogrulamaGonder((int) Oturum::kullanici()['id'], $id);
        } catch (DogrulamaHatasi $h) {
            $this->bitir($id, 'hata', $h->getMessage(), $h->http);
        }
        $this->bitir($id, $gitti ? 'basari' : 'hata', $gitti ? 'Doğrulama e-postası gönderildi.' : 'E-posta gönderilemedi; ayrıntı günlükte.');
    }

    /** Ortak akış: eylemi çalıştır, hata varsa mesajı göster, sonunda ayrıntı sayfasına dön. */
    private function calistir(array $p, string $basari, callable $eylem): void
    {
        $id = $this->id($p);
        try {
            $eylem((int) Oturum::kullanici()['id'], $id);
        } catch (DogrulamaHatasi $h) {
            $this->bitir($id, 'hata', $h->getMessage(), $h->http);
        }
        $this->bitir($id, 'basari', $basari);
    }

    /** Mesajı bırakıp yönlendirir. Yönetici yetkisi kalmadıysa (403) ya da kullanıcı yoksa (404) uygun yere gider. */
    private function bitir(int $id, string $tur, string $mesaj, int $http = 200): never
    {
        Oturum::flash($tur, $mesaj);
        if ($http === 403) {
            Yanit::yonlendir('/gelen-kutusu');
        }
        Yanit::yonlendir($http === 404 ? '/yonetim/kullanicilar' : '/yonetim/kullanicilar/' . $id);
    }

    private function id(array $p): int
    {
        if (!ctype_digit($p['id'] ?? '') || strlen($p['id']) > 10) {
            Yanit::hata(404, 'Kullanıcı bulunamadı.');
            exit;
        }
        return (int) $p['id'];
    }
}
