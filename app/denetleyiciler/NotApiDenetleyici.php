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

    /** POST /api/notlar: baslik, liste_id?, bolum_id?, onem?, eklentiler?, etiketler?, tekrar?: {siklik, son_tarih: 'Y-m-d' | null (süresiz)}. */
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
                $t === null ? null : ['siklik' => $this->metinAlani($t, 'siklik'), 'son_tarih' => $this->sonTarihAlani($t)]);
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

    /** POST /api/notlar/{id}/cope-at {sonrakiler?: true}: tekrarda daha ileri tarihli açık görevler de gider, süresiz tekrar biter. Yoksa süresiz tekrarın sıradakini oluşturur (yanıtta olusan / olusmadi). */
    public function copeAt(array $p): void
    {
        $this->yap(function () use ($p) {
            $id = $this->id($p);
            if (($this->govde()['sonrakiler'] ?? false) === true) {
                $atilan = Tekrar::sonrakileriCopeAt($id, $this->kullaniciId());
                $ek = $atilan === null ? null : ['atilan' => $atilan];
            } else {
                $ek = Tekrar::yalnizBunuCopeAt($id, $this->kullaniciId(), $this->saatDilimi());
            }
            if ($ek === null) {
                throw $this->bulunamadi('Görev');
            }
            return Not::nesne($id, $this->kullaniciId(), $this->saatDilimi()) + $ek + ['atilan' => 1];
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

    /** POST /api/notlar/{id}/tekrarla {siklik?: gun|hafta|iki_hafta|ay, son_tarih: 'Y-m-d' | null}: görevi bu güne kadar kopyalar; siklik yoksa var olan seriyi uzatır, son_tarih yoksa tekrar süresizdir. Yanıt {adet, not}. */
    public function tekrarla(array $p): void
    {
        $this->yap(function () use ($p) {
            $id = $this->id($p);
            $g = $this->govde();
            $adet = Tekrar::olustur($id, $this->kullaniciId(), $this->saatDilimi(), $this->metinAlani($g, 'siklik', null), $this->sonTarihAlani($g));
            return ['adet' => $adet, 'not' => Not::nesne($id, $this->kullaniciId(), $this->saatDilimi())];
        }, 201);
    }

    /** POST /api/notlar/{id}/tekrari-bitir: süresiz tekrarı bitirir, görev kalır. Yanıt not nesnesi. */
    public function tekrariBitir(array $p): void
    {
        $this->yap(function () use ($p) {
            $id = $this->id($p);
            if (!Tekrar::bitir($id, $this->kullaniciId())) {
                throw $this->bulunamadi('Görev');
            }
            return Not::nesne($id, $this->kullaniciId(), $this->saatDilimi());
        });
    }

    /** Tekrarın son tarihi; gönderilmemiş, null ya da boşsa null (süresiz). */
    private function sonTarihAlani(array $govde): ?string
    {
        return in_array($govde['son_tarih'] ?? null, [null, ''], true) ? null : $this->gunAlani($govde, 'son_tarih');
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
