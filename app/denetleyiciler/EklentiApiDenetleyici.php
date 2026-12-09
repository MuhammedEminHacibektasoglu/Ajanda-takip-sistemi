<?php
// Notların eklentileri: ekle, değer güncelle, sil, ana tarih seç.
// Her işlem {"eklenti": …|null, "not": <güncel not nesnesi>} döndürür; istemci ana tarih işaretlerini buradan eşler.

class EklentiApiDenetleyici extends ApiDenetleyici
{
    public function ekle(array $p): void
    {
        $this->yap(function () use ($p) {
            $notId = $this->id($p);
            $girdi = $this->govde();
            $id = NotEklentisi::ekle($notId, $this->kullaniciId(), $this->saatDilimi(), $girdi) ?? throw $this->bulunamadi('Not');
            return $this->yanit($notId, $id);
        }, 201);
    }

    public function guncelle(array $p): void
    {
        $this->yap(function () use ($p) {
            $id = $this->id($p);
            $girdi = $this->govde();
            $notId = NotEklentisi::guncelle($id, $this->kullaniciId(), $this->saatDilimi(), $girdi['deger'] ?? null)
                ?? throw $this->bulunamadi('Eklenti');
            return $this->yanit($notId, $id);
        });
    }

    public function sil(array $p): void
    {
        $this->yap(function () use ($p) {
            $notId = NotEklentisi::sil($this->id($p), $this->kullaniciId()) ?? throw $this->bulunamadi('Eklenti');
            return $this->yanit($notId, null);
        });
    }

    public function anaTarih(array $p): void
    {
        $this->yap(function () use ($p) {
            $notId = $this->id($p);
            $eklentiId = $this->govde()['eklenti_id'] ?? null;
            if (!is_int($eklentiId) || !NotEklentisi::anaTarihSec($notId, $this->kullaniciId(), $eklentiId)) {
                throw new DogrulamaHatasi('Ana tarih olarak bu notun bir tarih eklentisi seçilmeli.', [], 422);
            }
            return $this->yanit($notId, $eklentiId);
        });
    }

    private function yanit(int $notId, ?int $eklentiId): array
    {
        $not = Not::nesne($notId, $this->kullaniciId(), $this->saatDilimi()) ?? throw $this->bulunamadi('Not');
        $eklenti = null;
        foreach ($not['eklentiler'] as $e) {
            if ($e['id'] === $eklentiId) {
                $eklenti = $e;
            }
        }
        return ['eklenti' => $eklenti, 'not' => $not];
    }
}
