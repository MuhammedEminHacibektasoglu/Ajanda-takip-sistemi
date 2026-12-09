<?php
// Listelerin ve bölümlerin salt okunur listesi (seçiciler için). Liste yönetimi Aşama 4'tedir.

class ListeApiDenetleyici extends ApiDenetleyici
{
    public function listele(): void
    {
        $this->yap(fn() => Liste::hepsi($this->kullaniciId()));
    }
}
