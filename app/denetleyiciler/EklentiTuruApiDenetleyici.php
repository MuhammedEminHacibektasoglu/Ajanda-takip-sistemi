<?php
// /api/eklenti-turleri: hazır + kullanıcının türleri. Hazırlar salt okunur; tür silme kuralları modeldedir.

class EklentiTuruApiDenetleyici extends ApiDenetleyici
{
    public function listele(): void
    {
        $this->yap(fn() => EklentiTuru::hepsi($this->kullaniciId()));
    }

    public function olustur(): void
    {
        $this->yap(function () {
            $g = $this->govde();
            return EklentiTuru::olustur($this->kullaniciId(), $this->metinAlani($g, 'ad'), $this->metinAlani($g, 'tip'), $g['ayarlar'] ?? null);
        }, 201);
    }

    public function guncelle(array $p): void
    {
        $this->yap(function () use ($p) {
            $g = $this->govde();
            $this->metinAlani($g, 'ad'); // metin değilse 422 (model dizi/sayıyı metne çevirmesin)
            return EklentiTuru::guncelle($this->id($p), $this->kullaniciId(), $g) ?? throw $this->bulunamadi('Eklenti türü');
        });
    }

    public function sil(array $p): void
    {
        $this->yap(function () use ($p) {
            $silinen = EklentiTuru::sil($this->id($p), $this->kullaniciId()) ?? throw $this->bulunamadi('Eklenti türü');
            return ['silinen_eklenti' => $silinen];
        });
    }
}
