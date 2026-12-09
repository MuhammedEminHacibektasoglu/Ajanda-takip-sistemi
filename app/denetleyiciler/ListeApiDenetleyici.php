<?php
// /api/listeler: liste ve bölüm yönetimi. İş modelde (Liste). Yazmalar POST'tur.

class ListeApiDenetleyici extends ApiDenetleyici
{
    public function listele(): void
    {
        $this->yap(fn() => Liste::hepsi($this->kullaniciId()));
    }

    public function olustur(): void
    {
        $this->yap(function () {
            $g = $this->govde();
            foreach (['ad', 'renk', 'ikon'] as $alan) {
                $this->metinAlani($g, $alan);
            }
            return Liste::olustur($this->kullaniciId(), $g);
        }, 201);
    }

    public function guncelle(array $p): void
    {
        $this->yap(function () use ($p) {
            $g = $this->govde();
            foreach (['ad', 'renk', 'ikon'] as $alan) {
                $this->metinAlani($g, $alan);
            }
            return Liste::guncelle($this->id($p), $this->kullaniciId(), $g) ?? throw $this->bulunamadi('Liste');
        });
    }

    public function sil(array $p): void
    {
        $this->yap(fn() => Liste::sil($this->id($p), $this->kullaniciId()) ?? throw $this->bulunamadi('Liste'));
    }

    public function gorunum(array $p): void
    {
        $this->yap(function () use ($p) {
            $g = $this->govde();
            if (!Liste::gorunumKaydet($this->id($p), $this->kullaniciId(), $g['gorunum'] ?? null)) {
                throw $this->bulunamadi('Liste');
            }
            return ['gorunum' => $g['gorunum']];
        });
    }

    public function bolumEkle(array $p): void
    {
        $this->yap(function () use ($p) {
            $g = $this->govde();
            $this->metinAlani($g, 'ad');
            return Liste::bolumEkle($this->id($p), $this->kullaniciId(), $g['ad'] ?? '') ?? throw $this->bulunamadi('Liste');
        }, 201);
    }
}
