<?php
// /api/notlar: not oluştur, getir, listele, güncelle, çöpe at, geri al. İş modelde (Not).
// Güncelleme ve silme de POST'tur (bazı hostinglerde PUT/DELETE kapalıdır).

class NotApiDenetleyici extends ApiDenetleyici
{
    public function listele(): void
    {
        $this->yap(fn() => Not::listele(
            $this->kullaniciId(), $this->saatDilimi(), $this->sorguId('liste_id'), $this->sorguId('bolum_id'),
            ($_GET['silinen'] ?? '') === '1'
        ));
    }

    /** POST /api/notlar: baslik, liste_id?, bolum_id?, onem?, eklentiler?, etiketler?, tekrar?: {siklik, son_tarih: 'Y-m-d'}. */
    public function olustur(): void
    {
        $this->yap(function () {
            $g = $this->govde();
            $this->metinAlani($g, 'baslik');
            $t = $g['tekrar'] ?? null;
            if ($t !== null && !is_array($t)) {
                throw new DogrulamaHatasi('Geçersiz tekrar.', ['siklik' => 'Geçersiz tekrar.']);
            }
            return Not::olustur($this->kullaniciId(), $this->saatDilimi(), $g, false,
                $t === null ? null : ['siklik' => $this->metinAlani($t, 'siklik'), 'son_tarih' => $this->gunAlani($t, 'son_tarih')]);
        }, 201);
    }

    public function getir(array $p): void
    {
        $this->yap(fn() => Not::nesne($this->id($p), $this->kullaniciId(), $this->saatDilimi()) ?? throw $this->bulunamadi('Görev'));
    }

    public function guncelle(array $p): void
    {
        $this->yap(function () use ($p) {
            $g = $this->govde();
            $this->metinAlani($g, 'baslik');
            return Not::guncelle($this->id($p), $this->kullaniciId(), $this->saatDilimi(), $g) ?? throw $this->bulunamadi('Görev');
        });
    }

    /** POST /api/notlar/{id}/cope-at {sonrakiler?: true}: tekrarda daha ileri tarihli açık görevler de gider. */
    public function copeAt(array $p): void
    {
        $this->yap(function () use ($p) {
            $id = $this->id($p);
            $atilan = ($this->govde()['sonrakiler'] ?? false) === true
                ? Tekrar::sonrakileriCopeAt($id, $this->kullaniciId())
                : (Not::copeAt($id, $this->kullaniciId()) ? 1 : null);
            if ($atilan === null) {
                throw $this->bulunamadi('Görev');
            }
            return Not::nesne($id, $this->kullaniciId(), $this->saatDilimi()) + ['atilan' => $atilan];
        });
    }

    public function geriAl(array $p): void
    {
        $this->yap(function () use ($p) {
            $id = $this->id($p);
            if (!Not::geriAl($id, $this->kullaniciId())) {
                throw $this->bulunamadi('Görev');
            }
            return Not::nesne($id, $this->kullaniciId(), $this->saatDilimi());
        });
    }

    public function tasi(array $p): void
    {
        $this->yap(function () use ($p) {
            $g = $this->govde();
            foreach (['liste_id', 'bolum_id', 'sira'] as $alan) {
                $this->tamSayiAlani($g, $alan);
            }
            return Not::tasi($this->id($p), $this->kullaniciId(), $this->saatDilimi(), $g) ?? throw $this->bulunamadi('Görev');
        });
    }

    /** POST /api/notlar/{id}/ertele {tarih: 'Y-m-d'}: ana tarihi bu güne kaydırır, saat ve süre korunur. Yanıt not nesnesi. */
    public function ertele(array $p): void
    {
        $this->yap(function () use ($p) {
            $id = $this->id($p);
            $gun = $this->gunAlani($this->govde(), 'tarih');
            NotEklentisi::anaTarihiTasi($id, $this->kullaniciId(), $this->saatDilimi(), $gun);
            return Not::nesne($id, $this->kullaniciId(), $this->saatDilimi()) ?? throw $this->bulunamadi('Görev');
        });
    }

    /** POST /api/notlar/{id}/tekrarla {siklik?: gun|hafta|iki_hafta|ay, son_tarih: 'Y-m-d'}: görevi bu güne kadar kopyalar; siklik yoksa var olan seriyi uzatır. Yanıt {adet, not}. */
    public function tekrarla(array $p): void
    {
        $this->yap(function () use ($p) {
            $id = $this->id($p);
            $g = $this->govde();
            $adet = Tekrar::olustur($id, $this->kullaniciId(), $this->saatDilimi(), $this->metinAlani($g, 'siklik', null), $this->gunAlani($g, 'son_tarih'));
            return ['adet' => $adet, 'not' => Not::nesne($id, $this->kullaniciId(), $this->saatDilimi())];
        }, 201);
    }

    private function gunAlani(array $govde, string $ad): string
    {
        $gun = $this->metinAlani($govde, $ad, null);
        if ($gun === null || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $gun, $e) || !checkdate((int) $e[2], (int) $e[3], (int) $e[1])
            || $e[1] < 1970 || $e[1] > 2100) {
            throw new DogrulamaHatasi('Geçerli bir gün girin (GGGG-AA-GG).', [$ad => 'Geçersiz tarih.'], 422);
        }
        return $gun;
    }

    /** POST /api/notlar/{id}/hatirlaticilar {once_dk: [0, 15, 1440]}: notun hatırlatıcılarını eşitler (en çok 3). Yanıt not nesnesi. */
    public function hatirlaticilar(array $p): void
    {
        $this->yap(function () use ($p) {
            $id = $this->id($p);
            $g = $this->govde();
            Hatirlatici::kaydet($id, $this->kullaniciId(), $g['once_dk'] ?? null);
            return Not::nesne($id, $this->kullaniciId(), $this->saatDilimi()) ?? throw $this->bulunamadi('Görev');
        });
    }

    /** POST /api/notlar/{id}/sablon-taslagi: notun eklentilerinden asistan şablonu taslağı üretir (kaydetmez). */
    public function sablonTaslagi(array $p): void
    {
        $this->yap(fn() => AsistanNotu::taslak($this->id($p), $this->kullaniciId(), $this->saatDilimi()) ?? throw $this->bulunamadi('Görev'));
    }

    public function kaliciSil(array $p): void
    {
        $this->yap(function () use ($p) {
            if (!Not::kaliciSil($this->id($p), $this->kullaniciId())) {
                throw $this->bulunamadi('Görev');
            }
            return null;
        });
    }
}
