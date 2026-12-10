<?php
// E-posta doğrulama. Bağlantıyı açmak (GET) hiçbir şeyi değiştirmez; doğrulama onay düğmesiyle (POST) olur.
// Böylece e-posta tarayıcılarının/antivirüslerin bağlantıyı önceden açması jetonu harcamaz.

class EpostaDogrulamaDenetleyici
{
    public function onay(): void
    {
        $jeton = is_string($_GET['jeton'] ?? null) ? $_GET['jeton'] : '';
        $gecerli = EpostaJetonu::bul(EpostaJetonu::DOGRULAMA, $jeton) !== null;
        $this->goster($gecerli ? 'onay' : 'gecersiz', $jeton, $gecerli ? 200 : 400);
    }

    public function dogrula(): void
    {
        $jeton = postMetni('jeton');
        $kayit = EpostaJetonu::bul(EpostaJetonu::DOGRULAMA, $jeton);
        if ($kayit === null) {
            $this->goster('gecersiz', $jeton, 400);
            return;
        }
        $kid = (int) $kayit['kullanici_id'];

        // Jetonu harcamak ve işaretlemek tek transaction'dır: biri olup öteki olmaz.
        // Oturum sürümü de artar (önceden ele geçirme): bir başkası bu e-postayla kendi şifresiyle hesap açıp
        // oturumunu açık bırakmış olabilir; adresin gerçek sahibi doğrulayınca o oturum düşer.
        $pdo = Veritabani::baglan();
        $pdo->beginTransaction();
        try {
            if (!EpostaJetonu::tuket((int) $kayit['id'])) { // eşzamanlı ikinci kullanım
                $pdo->rollBack();
                $this->goster('gecersiz', $jeton, 400);
                return;
            }
            $onceki = Kullanici::bul($kid);
            Kullanici::epostayiDogrulandiYap($kid);
            $yeniSurum = Kullanici::oturumSurumunuArtir($kid);
            $pdo->commit();
        } catch (Throwable $hata) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $hata;
        }

        // Doğrulamayı yapan tarayıcı bu kullanıcıyla (geçerli sürümle) girişliyse oturumu sürer; değilse girişe gider
        $oturum = Oturum::kullanici();
        $benim = $oturum !== null && (int) $oturum['id'] === $kid
            && $onceki !== null && (int) ($oturum['surum'] ?? 0) === (int) $onceki['oturum_surumu'];
        Oturum::flash('basari', 'E-posta adresin doğrulandı.');
        if ($benim) {
            Oturum::surumuGuncelle($yeniSurum);
            Yanit::yonlendir('/gelen-kutusu');
        }
        Yanit::yonlendir('/giris');
    }

    /** Doğrulama bağlantısını yeniden gönderir (dakikada en çok 1). */
    public function yenidenGonder(): void
    {
        if (!HizSiniri::izin('dogrulama')) {
            return;
        }
        $sonraki = Yanit::icYolMu(postMetni('sonraki')) ? postMetni('sonraki') : '/gelen-kutusu';
        $kullanici = Kullanici::bul((int) Oturum::kullanici()['id']);
        if ($kullanici === null || $kullanici['eposta_dogrulandi']) {
            Oturum::flash('bilgi', 'E-posta adresin zaten doğrulanmış.');
            Yanit::yonlendir($sonraki);
        }
        $gecen = EpostaJetonu::sonUretimdenBeri((int) $kullanici['id'], EpostaJetonu::DOGRULAMA);
        if ($gecen !== null && $gecen < 60) {
            Oturum::flash('bilgi', 'Yeni bağlantı istemek için ' . (60 - $gecen) . ' saniye bekle.');
            Yanit::yonlendir($sonraki);
        }
        Sonra::ekle(fn() => HesapPostasi::dogrulamaGonder($kullanici));
        Oturum::flash('basari', 'Doğrulama bağlantısını yeniden gönderiyoruz.');
        Yanit::yonlendir($sonraki);
    }

    private function goster(string $durum, string $jeton, int $kod): void
    {
        Yanit::html(Gorunum::cizdir('eposta-dogrula', [
            'baslik' => 'E-posta doğrulama',
            'durum'  => $durum,
            'jeton'  => $jeton,
        ], 'acik'), $kod);
    }
}
