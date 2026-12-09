<?php
// /api/asistan: şablon CRUD, kopyala, etkinleştir/kapat, önizleme, cevaplardan not oluşturma ve bekleyen periyodik sorular.
// İş modellerdedir (AsistanSablonu, AsistanNotu, AsistanBekleyen). Hazır şablon herkese okunur, kimse yazamaz; başkasının şablonu 404.
//   GET  /api/asistan                       → şablonlar (hazır + benim)
//   GET  /api/asistan/{id}                  → tek şablon (sorularıyla)
//   POST /api/asistan                       → oluştur (201) · POST /api/asistan/{id} güncelle · …/{id}/sil · …/{id}/kopyala (201)
//   POST /api/asistan/{id}/etkinlestir|kapat → periyodik şablon (yanıt: çalışan şablon + sonraki_metin)
//   POST /api/asistan/{id}/onizleme {cevaplar:[{soru_id, deger}]} → {baslik, hedef_ad, eklentiler}
//   POST /api/asistan/{id}/olustur  {cevaplar, baslik?, bekleyen_id?} → not nesnesi (201)
//   GET  /api/asistan/bekleyenler · POST /api/asistan/bekleyenler/{id}/atla

class AsistanApiDenetleyici extends ApiDenetleyici
{
    public function listele(): void
    {
        $this->yap(fn() => array_map(fn(array $s) => $this->zamanliNesne($s), AsistanSablonu::hepsi($this->kullaniciId(), $this->saatDilimi())));
    }

    public function getir(array $p): void
    {
        $this->yap(fn() => $this->zamanliNesne(AsistanSablonu::bul($this->id($p), $this->kullaniciId()) ?? throw $this->bulunamadi('Şablon')));
    }

    public function olustur(): void
    {
        $this->yap(fn() => $this->zamanliNesne(AsistanSablonu::olustur($this->kullaniciId(), $this->saatDilimi(), $this->govde())), 201);
    }

    public function guncelle(array $p): void
    {
        $this->yap(fn() => $this->zamanliNesne(
            AsistanSablonu::guncelle($this->id($p), $this->kullaniciId(), $this->saatDilimi(), $this->govde()) ?? throw $this->bulunamadi('Şablon')
        ));
    }

    public function sil(array $p): void
    {
        $this->yap(function () use ($p) {
            if (!AsistanSablonu::sil($this->id($p), $this->kullaniciId())) {
                throw $this->bulunamadi('Şablon');
            }
            return null;
        });
    }

    public function kopyala(array $p): void
    {
        $this->yap(fn() => $this->zamanliNesne(
            AsistanSablonu::kopyala($this->id($p), $this->kullaniciId(), $this->saatDilimi()) ?? throw $this->bulunamadi('Şablon')
        ), 201);
    }

    public function etkinlestir(array $p): void
    {
        $this->yap(fn() => $this->zamanliNesne(
            AsistanSablonu::etkinlestir($this->id($p), $this->kullaniciId(), $this->saatDilimi()) ?? throw $this->bulunamadi('Şablon')
        ));
    }

    public function kapat(array $p): void
    {
        $this->yap(fn() => $this->zamanliNesne(AsistanSablonu::kapat($this->id($p), $this->kullaniciId()) ?? throw $this->bulunamadi('Şablon')));
    }

    public function onizleme(array $p): void
    {
        $this->yap(fn() => AsistanNotu::onizle($this->kullaniciId(), $this->saatDilimi(), $this->id($p), $this->cevaplar($this->govde())));
    }

    public function notOlustur(array $p): void
    {
        $this->yap(function () use ($p) {
            $g = $this->govde();
            return AsistanNotu::olustur(
                $this->kullaniciId(), $this->saatDilimi(), $this->id($p), $this->cevaplar($g),
                $this->metinAlani($g, 'baslik', null), $this->tamSayiAlani($g, 'bekleyen_id')
            );
        }, 201);
    }

    public function bekleyenler(): void
    {
        $this->yap(fn() => AsistanBekleyen::liste($this->kullaniciId()));
    }

    public function bekleyenAtla(array $p): void
    {
        $this->yap(function () use ($p) {
            AsistanBekleyen::atla($this->id($p), $this->kullaniciId());
            return null;
        });
    }

    /** Gövdedeki cevap listesi (nesne dizisi olmalı). */
    private function cevaplar(array $g): array
    {
        $c = $g['cevaplar'] ?? [];
        if (!is_array($c) || !array_is_list($c) || count($c) > AsistanSablonu::SORU_EN_COK) {
            throw new DogrulamaHatasi('Geçersiz cevap listesi.', ['cevaplar' => 'Geçersiz cevap listesi.'], 422);
        }
        return $c;
    }

    /** Şablon nesnesine kullanıcının saat diliminde okunur "sonraki_metin" ekler ("13 Ara 2026 20:00"; yoksa null). */
    private function zamanliNesne(array $s): array
    {
        $s['sonraki_metin'] = AsistanSablonu::sonrakiMetni($s['sonraki_calisma'], $this->saatDilimi());
        return $s;
    }
}
