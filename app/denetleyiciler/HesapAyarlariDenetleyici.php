<?php
// Ayarlar: Profil (/ayarlar), Güvenlik (e-posta, şifre, oturumlar) ve Hesap (silme). Bildirimler ve Eklentiler AyarlarDenetleyici'de.
// Şifre isteyen her işlem mevcut şifreyi doğrular; yanlış denemeler giriş hız sınırına (GirisDenemesi) sayılır.

class HesapAyarlariDenetleyici
{
    private const AD_EN_COK = 60;

    // ---------- Profil ----------
    public function profil(): void
    {
        $k = Kullanici::bul($this->kid());
        $this->profilGoster(['ad' => $k['ad']], []);
    }

    public function profilKaydet(): void
    {
        $ad = trim((string) preg_replace('/\s+/u', ' ', postMetni('ad')));
        $hatalar = [];
        if (mb_strlen($ad) > self::AD_EN_COK) {
            $hatalar['ad'] = 'Ad en çok ' . self::AD_EN_COK . ' karakter olabilir.';
        } elseif (preg_match('/[\x00-\x1f\x7f]/', $ad)) {
            $hatalar['ad'] = 'Ad geçersiz karakter içeriyor.';
        }
        if ($hatalar) {
            $this->profilGoster(['ad' => $ad], $hatalar, 422);
            return;
        }
        Kullanici::adiYaz($this->kid(), $ad);
        Oturum::flash('basari', 'Profil kaydedildi.');
        Yanit::yonlendir('/ayarlar');
    }

    // ---------- Güvenlik ----------
    public function guvenlik(): void
    {
        $d = Oturum::formDurumuAl('guvenlik');
        $this->guvenlikGoster($d['girdi'] ?? [], $d['hatalar'] ?? []);
    }

    public function epostaDegistir(): void
    {
        if (!HizSiniri::izin('eposta_degistir')) {
            return;
        }
        $k = Kullanici::bul($this->kid());
        $yeni = epostaNormallestir(postMetni('yeni_eposta'));
        $hatalar = Dogrula::kontrol(['yeni_eposta' => $yeni] + $_POST, [
            'yeni_eposta' => 'zorunlu|eposta|en_cok:190',
            'sifre'       => 'zorunlu|ham',
        ]);
        if (!$hatalar && $yeni === $k['eposta']) {
            $hatalar['yeni_eposta'] = 'Bu zaten hesabının e-posta adresi.';
        }
        if (!$hatalar && ($mesaj = $this->sifreHatasi($k, postMetni('sifre'))) !== null) {
            $hatalar['sifre'] = $mesaj;
        }
        if ($hatalar) {
            Oturum::formDurumuKoy('guvenlik', ['girdi' => ['yeni_eposta' => $yeni], 'hatalar' => ['eposta' => $hatalar]]);
            Yanit::yonlendir('/ayarlar/guvenlik#eposta-degistir');
        }

        // Dakikada en çok 1 e-posta
        $gecen = EpostaJetonu::sonUretimdenBeri((int) $k['id'], EpostaJetonu::DEGISTIR);
        if ($gecen !== null && $gecen < 60) {
            Oturum::flash('bilgi', 'Yeni bir bağlantı istemek için ' . (60 - $gecen) . ' saniye bekle.');
            Yanit::yonlendir('/ayarlar/guvenlik');
        }
        // Adres başkasında kayıtlıysa bağlantı gitmez ama yanıt aynıdır (hesap varlığı sezdirilmez)
        // (arama ve gönderim yanıttan sonra yapılır: yanıt süresi de farklı olmaz)
        Sonra::ekle(function () use ($k, $yeni): void {
            if (Kullanici::epostayaGore($yeni) === null) {
                HesapPostasi::epostaDegistirGonder($k, $yeni);
                HesapPostasi::epostaDegisimBildirimi($k['eposta'], $k['ad'], $yeni, 'istek');
            }
        });
        Oturum::flash('bilgi', 'Bu adres kullanılabiliyorsa onay bağlantısı ' . $yeni . ' adresine gönderildi. Onaylayana kadar eski adresin geçerli.');
        Yanit::yonlendir('/ayarlar/guvenlik');
    }

    public function sifreDegistir(): void
    {
        $k = Kullanici::bul($this->kid());
        $hatalar = Dogrula::kontrol($_POST, [
            'mevcut'       => 'zorunlu|ham',
            'yeni'         => 'zorunlu|ham|en_az:8|en_cok_bayt:72',
            'yeni_tekrar'  => 'zorunlu|ham|sifre_ayni:yeni',
        ]);
        if (!$hatalar && ($mesaj = $this->sifreHatasi($k, postMetni('mevcut'))) !== null) {
            $hatalar['mevcut'] = $mesaj;
        }
        if ($hatalar) {
            Oturum::formDurumuKoy('guvenlik', ['hatalar' => ['sifre' => $hatalar]]); // şifreler saklanmaz
            Yanit::yonlendir('/ayarlar/guvenlik#sifre-degistir');
        }
        $surum = Kullanici::sifreyiDegistir((int) $k['id'], postMetni('yeni'));
        Oturum::yenile();                // oturum kimliği yenilenir
        Oturum::surumuGuncelle($surum);  // bu oturum sürdü, diğerleri düşer
        HesapPostasi::sifreDegistiBildir(Kullanici::bul((int) $k['id']) ?? $k); // "sen yapmadıysan sıfırla" (jetonlar değişimden sonra üretilir)
        Oturum::flash('basari', 'Şifren değiştirildi. Diğer cihazlardaki oturumların kapatıldı.');
        Yanit::yonlendir('/ayarlar/guvenlik');
    }

    public function digerOturumlariKapat(): void
    {
        $surum = Kullanici::oturumlariDusur($this->kid());
        Oturum::surumuGuncelle($surum);
        Oturum::flash('basari', 'Diğer tüm oturumlar kapatıldı. Bu oturum açık kalır.');
        Yanit::yonlendir('/ayarlar/guvenlik');
    }

    // ---------- Hesap ----------
    public function hesap(): void
    {
        $d = Oturum::formDurumuAl('hesap');
        $this->hesapGoster([], $d['hatalar'] ?? [], $d['form_hatasi'] ?? null);
    }

    public function hesapSil(): void
    {
        $k = Kullanici::bul($this->kid());
        $hatalar = [];
        if (postMetni('onay') !== '1') {
            $hatalar['onay'] = 'Devam etmek için hesabın silineceğini onaylaman gerekir.';
        }
        if (postMetni('sifre') === '') {
            $hatalar['sifre'] = 'Bu alan zorunludur.';
        } elseif (($mesaj = $this->sifreHatasi($k, postMetni('sifre'))) !== null) {
            $hatalar['sifre'] = $mesaj;
        }
        if ($hatalar) {
            Oturum::formDurumuKoy('hesap', ['hatalar' => $hatalar]);
            Yanit::yonlendir('/ayarlar/hesap');
        }
        try {
            $ozet = HesapSilme::sil((int) $k['id']); // kilit, son aktif yönetici denetimi ve denetim kaydı çekirdekte
        } catch (DogrulamaHatasi $h) {
            Oturum::formDurumuKoy('hesap', ['form_hatasi' => $h->getMessage()]);
            Yanit::yonlendir('/ayarlar/hesap');
        }
        HesapPostasi::hesapSilindiBildir($ozet['eposta'], $ozet['ad']);
        Oturum::cikisYap();
        Oturum::flash('bilgi', 'Hesabın ve tüm verilerin silindi.');
        Yanit::yonlendir('/');
    }

    // ---------- Yardımcılar ----------
    private function kid(): int
    {
        return (int) Oturum::kullanici()['id'];
    }

    /** Mevcut şifre doğru mu? Doğruysa null; değilse hata metni (yanlış deneme hız sınırına sayılır). */
    private function sifreHatasi(array $k, string $sifre): ?string
    {
        $eposta = epostaNormallestir($k['eposta']);
        $ip = Istek::ip();
        $bekleme = GirisDenemesi::beklemeSaniyesi($eposta, $ip);
        if ($bekleme > 0) {
            return 'Çok fazla hatalı deneme yapıldı. ' . (int) ceil($bekleme / 60) . ' dakika sonra tekrar dene.';
        }
        if (!password_verify($sifre, $k['sifre_hash'])) {
            GirisDenemesi::hataKaydet($eposta, $ip);
            return 'Şifre hatalı.';
        }
        GirisDenemesi::temizle($eposta, $ip);
        return null;
    }

    private function profilGoster(array $girdi, array $hatalar, int $kod = 200): void
    {
        $k = Kullanici::bul($this->kid());
        Yanit::html(Gorunum::cizdir('ayarlar-profil', [
            'baslik' => 'Profil', 'kimlik' => 'ayarlar', 'css' => ['ayarlar'],
            'girdi' => $girdi, 'hatalar' => $hatalar, 'eposta' => $k['eposta'], 'dogrulandi' => (bool) $k['eposta_dogrulandi'],
        ]), $kod);
    }

    /** @param array $hatalar grup => (alan => mesaj): 'eposta' | 'sifre' */
    private function guvenlikGoster(array $girdi, array $hatalar, int $kod = 200): void
    {
        $k = Kullanici::bul($this->kid());
        Yanit::html(Gorunum::cizdir('ayarlar-guvenlik', [
            'baslik' => 'Güvenlik', 'kimlik' => 'ayarlar', 'css' => ['ayarlar'],
            'girdi' => $girdi, 'hatalar' => $hatalar, 'eposta' => $k['eposta'],
        ]), $kod);
    }

    private function hesapGoster(array $girdi, array $hatalar, ?string $formHatasi = null, int $kod = 200): void
    {
        Yanit::html(Gorunum::cizdir('ayarlar-hesap', [
            'baslik' => 'Hesap', 'kimlik' => 'ayarlar', 'css' => ['ayarlar'],
            'hatalar' => $hatalar, 'formHatasi' => $formHatasi, 'sonYonetici' => HesapSilme::sonYoneticiMi($this->kid()),
        ]), $kod);
    }
}
