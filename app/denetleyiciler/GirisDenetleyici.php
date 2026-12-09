<?php
// Giriş (/giris) ve çıkış (/cikis).

class GirisDenetleyici
{
    // Kayıtlı olmayan e-postada da aynı sürede password_verify çalışsın (zamanlamayla hesap sezilmesin)
    private const SAHTE_OZET = '$2y$12$/C9HI/EkzoyjxSspN6xQUeOoMQj8zZaNq.N4vtIT03Xdioh2suCQi';

    public function form(): void
    {
        $this->goster(['eposta' => '', 'sonraki' => $this->sonraki((string) ($_GET['sonraki'] ?? ''))]);
    }

    public function gonder(): void
    {
        $eposta = epostaNormallestir(postMetni('eposta'));
        $sifre = postMetni('sifre');
        $sonraki = $this->sonraki(postMetni('sonraki'));
        $veri = ['eposta' => $eposta, 'sonraki' => $sonraki];

        $hatalar = Dogrula::kontrol(['eposta' => $eposta] + $_POST, [
            'eposta' => 'zorunlu|eposta|en_cok:190',
            'sifre'  => 'zorunlu|ham',
        ]);
        if ($hatalar) {
            $this->goster($veri, $hatalar, null, 422);
            return;
        }

        $ip = istemciIp();
        $bekleme = GirisDenemesi::beklemeSaniyesi($eposta, $ip);
        if ($bekleme > 0) {
            $dakika = (int) ceil($bekleme / 60);
            $this->goster($veri, [], "Çok fazla hatalı deneme yapıldı. Lütfen $dakika dakika sonra tekrar deneyin.", 429);
            return;
        }

        $kullanici = Kullanici::epostayaGore($eposta);
        $dogruMu = password_verify($sifre, $kullanici['sifre_hash'] ?? self::SAHTE_OZET);
        if ($kullanici === null || !$dogruMu || $kullanici['durum'] !== 'aktif') {
            GirisDenemesi::hataKaydet($eposta, $ip);
            // Genel mesaj: yanlış şifre, olmayan hesap ve askıdaki hesap ayırt edilmez
            $this->goster($veri, [], 'E-posta ya da şifre hatalı ya da hesap kullanıma kapalı.', 422);
            return;
        }

        GirisDenemesi::temizle($eposta, $ip);
        if (password_needs_rehash($kullanici['sifre_hash'], PASSWORD_DEFAULT)) {
            Kullanici::sifreyiGuncelle((int) $kullanici['id'], $sifre);
        }
        Kullanici::sonGirisiGuncelle((int) $kullanici['id']);
        Oturum::girisYap($kullanici);
        Yanit::yonlendir($sonraki);
    }

    public function cikis(): void
    {
        Oturum::cikisYap();
        Oturum::flash('bilgi', 'Çıkış yaptın.');
        Yanit::yonlendir('/giris');
    }

    /** Giriş sonrası gidilecek yer: yalnızca iç yol, yoksa Gelen Kutusu. */
    private function sonraki(string $istenen): string
    {
        return Yanit::icYolMu($istenen) ? $istenen : '/gelen-kutusu';
    }

    private function goster(array $veri, array $hatalar = [], ?string $formHatasi = null, int $kod = 200): void
    {
        Yanit::html(Gorunum::cizdir('giris', $veri + [
            'baslik'     => 'Giriş yap',
            'hatalar'    => $hatalar,
            'formHatasi' => $formHatasi,
        ], 'acik'), $kod);
    }
}
