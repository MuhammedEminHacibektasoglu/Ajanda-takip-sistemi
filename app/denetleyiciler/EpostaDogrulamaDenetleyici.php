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
        if ($kayit === null || !EpostaJetonu::tuket((int) $kayit['id'])) {
            $this->goster('gecersiz', $jeton, 400);
            return;
        }
        Kullanici::epostayiDogrulandiYap((int) $kayit['kullanici_id']);
        Oturum::flash('basari', 'E-posta adresin doğrulandı.');
        Yanit::yonlendir(Oturum::girisliMi() ? '/gelen-kutusu' : '/giris');
    }

    /** Doğrulama bağlantısını yeniden gönderir (dakikada en çok 1). */
    public function yenidenGonder(): void
    {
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
        HesapPostasi::dogrulamaGonder($kullanici);
        Oturum::flash('basari', 'Doğrulama bağlantısını yeniden gönderdik.');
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
