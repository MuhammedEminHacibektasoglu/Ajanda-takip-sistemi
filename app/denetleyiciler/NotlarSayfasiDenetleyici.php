<?php
// Notlar sayfaları: bir listenin Liste / Kanban görünümleri, Tamamlananlar ve Çöp kutusu.
// Veri sayfaya JSON olarak gömülür; çizim ve değişiklikler public/assets/js/ altındaki betiklerdedir.

class NotlarSayfasiDenetleyici
{
    private int $kid;
    private string $tz;

    public function __construct()
    {
        $this->kid = (int) Oturum::kullanici()['id'];
        $this->tz = Kullanici::saatDilimi($this->kid);
    }

    /** /notlar: sistem "Notlar" listesi. */
    public function sistemListesi(): void
    {
        $this->listeSayfasi(Liste::sistemListesiId($this->kid));
    }

    /** /notlar/{id}?gorunum=liste|kanban&not={id} */
    public function liste(array $p): void
    {
        $this->listeSayfasi(ctype_digit($p['id']) ? (int) $p['id'] : 0);
    }

    public function tamamlananlar(): void
    {
        $notlar = Not::tamamlananlar($this->kid, $this->tz, $kirpildi);
        $this->koleksiyon('tamamlananlar', 'Tamamlananlar', $notlar, $kirpildi);
    }

    public function cop(): void
    {
        $notlar = Not::listele($this->kid, $this->tz, null, null, true, $kirpildi);
        $this->koleksiyon('cop', 'Çöp kutusu', $notlar, $kirpildi);
    }

    private function listeSayfasi(int $listeId): void
    {
        $listeler = Liste::hepsi($this->kid);
        $liste = null;
        foreach ($listeler as $l) {
            if ($l['id'] === $listeId) {
                $liste = $l;
            }
        }
        if ($liste === null) {
            Yanit::hata(404, 'Liste bulunamadı.');
            return;
        }
        $gorunum = $_GET['gorunum'] ?? '';
        if ($gorunum === 'zaman') { // eski bağlantı: zaman çizelgesi artık ayrı sayfa
            Yanit::yonlendir('/zaman-cizelgesi', 301);
        }
        $gorunum = is_string($gorunum) && in_array($gorunum, Liste::GORUNUMLER, true) ? $gorunum : $liste['gorunum'];
        $acNot = $_GET['not'] ?? '';
        $notlar = Not::listele($this->kid, $this->tz, $listeId, null, false, $kirpildi);
        Yanit::html(Gorunum::cizdir('notlar', [
            'baslik' => $liste['ad'],
            'kimlik' => 'liste-' . $listeId,
            'css' => ['eklentiler', 'not-paneli', 'notlar'],
            'js' => ['eklentiler', 'not-paneli', 'notlar-ortak', 'notlar'],
            'menuListeleri' => $listeler,
            'liste' => $liste,
            'sayfaVerisi' => [
                'liste_id' => $listeId,
                'gorunum' => $gorunum,
                'ac_not' => is_string($acNot) && ctype_digit($acNot) ? (int) $acNot : null,
                'bugun' => (new DateTimeImmutable('now', new DateTimeZone($this->tz)))->format('Y-m-d'),
                'turler' => EklentiTuru::hepsi($this->kid),
                'notlar' => $notlar,
                'kirpildi' => $kirpildi,
            ],
        ]));
    }

    private function koleksiyon(string $mod, string $baslik, array $notlar, bool $kirpildi): void
    {
        $listeler = Liste::hepsi($this->kid);
        Yanit::html(Gorunum::cizdir('notlar-koleksiyon', [
            'baslik' => $baslik,
            'kimlik' => $mod,
            'mod' => $mod,
            'css' => ['eklentiler', 'not-paneli', 'notlar'],
            'js' => ['eklentiler', 'not-paneli', 'notlar-ortak', 'koleksiyon'],
            'menuListeleri' => $listeler,
            'sayfaVerisi' => [
                'mod' => $mod,
                'bugun' => (new DateTimeImmutable('now', new DateTimeZone($this->tz)))->format('Y-m-d'),
                'turler' => EklentiTuru::hepsi($this->kid),
                'notlar' => $notlar,
                'kirpildi' => $kirpildi,
            ],
        ]));
    }
}
