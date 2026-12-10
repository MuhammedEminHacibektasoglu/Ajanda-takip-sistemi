<?php
// E-posta değiştirme onayı (/eposta-degistir). Bağlantıyı açmak (GET) hiçbir şeyi değiştirmez; değişiklik onay düğmesiyle (POST) olur
// (e-posta tarayıcıları bağlantıyı önceden açıp jetonu harcamasın). Giriş gerekmez: jeton kanıttır.

class EpostaDegistirDenetleyici
{
    public function onay(): void
    {
        $jeton = is_string($_GET['jeton'] ?? null) ? $_GET['jeton'] : '';
        $kayit = EpostaJetonu::bul(EpostaJetonu::DEGISTIR, $jeton);
        $this->goster($kayit !== null ? 'onay' : 'gecersiz', $jeton, (string) ($kayit['yeni_eposta'] ?? ''), $kayit !== null ? 200 : 400);
    }

    public function degistir(): void
    {
        $jeton = postMetni('jeton');
        $kayit = EpostaJetonu::bul(EpostaJetonu::DEGISTIR, $jeton);
        if ($kayit === null || $kayit['yeni_eposta'] === null) {
            $this->goster('gecersiz', $jeton, '', 400);
            return;
        }
        $kid = (int) $kayit['kullanici_id'];
        $yeni = (string) $kayit['yeni_eposta'];
        $eski = Kullanici::bul($kid);
        if ($eski === null || $eski['durum'] !== 'aktif') {
            $this->goster('gecersiz', $jeton, '', 400);
            return;
        }

        $pdo = Veritabani::baglan();
        $pdo->beginTransaction();
        try {
            if (!EpostaJetonu::tuket((int) $kayit['id'])) { // eşzamanlı ikinci kullanım
                $pdo->rollBack();
                $this->goster('gecersiz', $jeton, '', 400);
                return;
            }
            if (!Kullanici::epostayiDegistir($kid, $yeni)) { // bu arada adres başkası tarafından alındı
                $pdo->rollBack();
                $this->goster('alinmis', $jeton, '', 409);
                return;
            }
            // Eski adrese gelmiş bekleyen sıfırlama/doğrulama bağlantıları ve başka e-posta değiştirme istekleri geçersiz olur
            EpostaJetonu::hepsiniGecersizKil($kid);
            $pdo->commit();
        } catch (Throwable $hata) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $hata;
        }

        HesapPostasi::epostaDegisimBildirimi($eski['eposta'], $eski['ad'], $yeni, 'degisti');
        Oturum::flash('basari', 'E-posta adresin değiştirildi.');
        $benim = Oturum::girisliMi() && (int) Oturum::kullanici()['id'] === $kid;
        Yanit::yonlendir($benim ? '/ayarlar/guvenlik' : '/giris');
    }

    private function goster(string $durum, string $jeton, string $yeni, int $kod): void
    {
        Yanit::html(Gorunum::cizdir('eposta-degistir', [
            'baslik' => 'E-posta değiştirme', 'durum' => $durum, 'jeton' => $jeton, 'yeni' => $yeni,
        ], 'acik'), $kod);
    }
}
