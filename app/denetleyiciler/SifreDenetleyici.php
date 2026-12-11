<?php
// Şifremi unuttum (/sifremi-unuttum) ve sıfırlama (/sifre-sifirla).

class SifreDenetleyici
{
    public function unuttumForm(): void
    {
        $this->unuttumGoster(Oturum::eskiGirdiAl()['eposta'] ?? '');
    }

    public function unuttumGonder(): void
    {
        $eposta = epostaNormallestir(postMetni('eposta'));
        $bot = BotKorumasi::kontrol('unuttum');
        if ($bot === BotKorumasi::SAHTE) { // bota her zamanki genel yanıt verilir; hiçbir şey yapılmaz
            $this->genelYanit();
            return;
        }
        if ($bot === BotKorumasi::SURESI_DOLDU) {
            $this->unuttumGoster($eposta, [], 422, BotKorumasi::SURE_MESAJI);
            return;
        }
        if (!Recaptcha::dogrula()) { // IP kotasından önce: başarısız kutular kullanıcının hakkını yakmasın
            $this->unuttumGoster($eposta, [], 422, Recaptcha::MESAJ);
            return;
        }
        if (!HizSiniri::izin('sifirlama')) { // yalnızca IP'ye bağlı: e-postanın kayıtlı olup olmadığı sezdirilmez
            return;
        }
        $hatalar = Dogrula::kontrol(['eposta' => $eposta], ['eposta' => 'zorunlu|eposta|en_cok:190']);
        if ($hatalar) {
            $this->unuttumGoster($eposta, $hatalar, 422);
            return;
        }

        // E-posta kayıtlı olsun olmasın aynı yanıt aynı sürede verilir: arama ve gönderim yanıttan sonra yapılır
        Sonra::ekle(function () use ($eposta): void {
            $kullanici = Kullanici::epostayaGore($eposta);
            if ($kullanici !== null && $kullanici['durum'] === 'aktif') {
                $gecen = EpostaJetonu::sonUretimdenBeri((int) $kullanici['id'], EpostaJetonu::SIFIRLAMA);
                if ($gecen === null || $gecen >= 60) { // dakikada en çok 1 e-posta
                    HesapPostasi::sifirlamaGonder($kullanici);
                }
            }
        });
        $this->genelYanit();
    }

    private function genelYanit(): void
    {
        Oturum::flash('bilgi', 'Bu e-posta adresi kayıtlıysa şifre sıfırlama bağlantısı gönderildi. Gelen kutunu kontrol et.');
        Yanit::yonlendir('/sifremi-unuttum');
    }

    public function sifirlaForm(): void
    {
        $jeton = is_string($_GET['jeton'] ?? null) ? $_GET['jeton'] : '';
        $gecerli = EpostaJetonu::bul(EpostaJetonu::SIFIRLAMA, $jeton) !== null;
        $this->sifirlaGoster($gecerli ? 'form' : 'gecersiz', $jeton, [], null, $gecerli ? 200 : 400);
    }

    public function sifirlaGonder(): void
    {
        $jeton = postMetni('jeton');
        $kayit = EpostaJetonu::bul(EpostaJetonu::SIFIRLAMA, $jeton);
        if ($kayit === null) {
            $this->sifirlaGoster('gecersiz', $jeton, [], null, 400);
            return;
        }
        $hatalar = Dogrula::kontrol($_POST, [
            'sifre'        => 'zorunlu|ham|en_az:8|en_cok_bayt:72',
            'sifre_tekrar' => 'zorunlu|ham|sifre_ayni:sifre',
        ]);
        if ($hatalar) {
            $this->sifirlaGoster('form', $jeton, $hatalar, null, 422);
            return;
        }

        $pdo = Veritabani::baglan();
        $pdo->beginTransaction();
        try {
            if (!EpostaJetonu::tuket((int) $kayit['id'])) { // eşzamanlı ikinci kullanım
                $pdo->rollBack();
                $this->sifirlaGoster('gecersiz', $jeton, [], null, 400);
                return;
            }
            $kullaniciId = (int) $kayit['kullanici_id'];
            Kullanici::sifreyiDegistir($kullaniciId, postMetni('sifre')); // diğer oturumlar düşer, bekleyen jetonlar geçersiz olur
            Kullanici::epostayiDogrulandiYap($kullaniciId); // e-postaya erişim kanıtlandı
            $pdo->commit();
        } catch (Throwable $hata) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $hata;
        }

        $kullanici = Kullanici::bul($kullaniciId);
        if ($kullanici !== null) {
            GirisDenemesi::temizle(epostaNormallestir($kullanici['eposta'])); // kilitliyse açılır
            HesapPostasi::sifreDegistiBildir($kullanici); // sıfırlamayı sen yapmadıysan uyarı + yeni sıfırlama bağlantısı
        }
        // Açık bir oturum varsa kapatılır; yeni şifreyle yeniden girilir
        Oturum::cikisYap();
        Oturum::flash('basari', 'Şifren değiştirildi. Yeni şifrenle giriş yapabilirsin.');
        Yanit::yonlendir('/giris');
    }

    private function unuttumGoster(string $eposta, array $hatalar = [], int $kod = 200, ?string $formHatasi = null): void
    {
        Recaptcha::cspGenislet();
        Yanit::html(Gorunum::cizdir('sifremi-unuttum', [
            'baslik' => 'Şifremi unuttum', 'eposta' => $eposta, 'hatalar' => $hatalar, 'formHatasi' => $formHatasi,
        ], 'acik'), $kod);
    }

    private function sifirlaGoster(string $durum, string $jeton, array $hatalar, ?string $formHatasi, int $kod): void
    {
        Yanit::html(Gorunum::cizdir('sifre-sifirla', [
            'baslik' => 'Yeni şifre belirle', 'durum' => $durum, 'jeton' => $jeton,
            'hatalar' => $hatalar, 'formHatasi' => $formHatasi,
        ], 'acik'), $kod);
    }
}
