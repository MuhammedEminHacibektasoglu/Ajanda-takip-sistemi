<?php
// Asistan sayfaları: şablon listesi (/asistan), şablon düzenleyici (/asistan/sablon/yeni, /asistan/sablon/{id}) ve
// not oluşturma akışı (/asistan/kullan/{id}). Veri sayfaya JSON olarak gömülür; etkileşim public/assets/js/asistan*.js'tedir.

class AsistanSayfasiDenetleyici
{
    private int $kid;
    private string $tz;

    public function __construct()
    {
        $this->kid = (int) Oturum::kullanici()['id'];
        $this->tz = Kullanici::saatDilimi($this->kid);
    }

    public function liste(): void
    {
        $this->goster('asistan', 'Şablonlar', ['asistan'], ['asistan'], ['sablonlar' => AsistanSablonu::hepsi($this->kid, $this->tz), 'tz' => $this->tz]);
    }

    /** /asistan/sablon/yeni?tur=periyodik&not={id} — not verilirse düzenleyici o notun taslağıyla (API'den) dolar. */
    public function yeniSablon(): void
    {
        $tur = ($_GET['tur'] ?? '') === 'periyodik' ? 'periyodik' : 'not';
        $notId = ctype_digit((string) ($_GET['not'] ?? '')) ? (int) $_GET['not'] : null;
        $this->duzenleyici(null, $tur, $notId);
    }

    public function sablon(array $p): void
    {
        $s = ctype_digit($p['id']) ? AsistanSablonu::bul((int) $p['id'], $this->kid) : null;
        if ($s === null) {
            Yanit::hata(404, 'Şablon bulunamadı.');
            return;
        }
        if ($s['hazir']) {
            $this->goster('asistan-sablon-hazir', $s['ad'], ['asistan'], ['asistan'], ['sablon' => $s]);
            return;
        }
        $this->duzenleyici($s, $s['tur'], null);
    }

    /** /asistan/kullan/{id}?bekleyen={id}: sohbet benzeri soru akışı. Bekleyen kaydı geçersizse Gelen Kutusu'na yönlendirir. */
    public function kullan(array $p): void
    {
        $s = ctype_digit($p['id']) ? AsistanSablonu::bul((int) $p['id'], $this->kid) : null;
        if ($s === null) {
            Yanit::hata(404, 'Şablon bulunamadı.');
            return;
        }
        $bekleyenId = null;
        if (isset($_GET['bekleyen'])) {
            $b = ctype_digit((string) $_GET['bekleyen']) ? AsistanBekleyen::bul((int) $_GET['bekleyen'], $this->kid) : null;
            if ($b === null || $b['durum'] !== 'bekliyor' || (int) $b['sablon_id'] !== $s['id']) {
                Oturum::flash('bilgi', 'Bu soru artık beklemiyor (cevaplanmış ya da atlanmış olabilir).');
                Yanit::yonlendir('/gelen-kutusu');
            }
            $bekleyenId = (int) $b['id'];
        }
        $this->goster('asistan-akisi', $s['ad'], ['eklentiler', 'asistan'], ['eklentiler', 'asistan-akisi'], ['sablon' => $s, 'bekleyenId' => $bekleyenId]);
    }

    private function duzenleyici(?array $sablon, string $tur, ?int $notId): void
    {
        $this->goster('asistan-sablon', $sablon === null ? 'Yeni şablon' : 'Şablonu düzenle', ['eklentiler', 'asistan'], ['eklentiler', 'asistan-duzenleyici'], [
            'sablon' => $sablon, 'varsayilanTur' => $tur, 'taslakNotId' => $notId,
            'turler' => EklentiTuru::hepsi($this->kid), 'listeler' => Liste::hepsi($this->kid),
            'bugunMetni' => EklentiBicim::kisaGunMetni((new DateTimeImmutable('now', new DateTimeZone($this->tz)))->format('Y-m-d')),
        ]);
    }

    private function goster(string $sayfa, string $baslik, array $css, array $js, array $veri): void
    {
        Yanit::html(Gorunum::cizdir($sayfa, array_merge($veri, ['baslik' => $baslik, 'kimlik' => 'asistan', 'css' => $css, 'js' => $js])));
    }
}
