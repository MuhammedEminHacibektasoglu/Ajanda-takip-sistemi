<?php
// Notların eklentileri: ekle, değer güncelle, sil.
// Her işlem {"eklenti": …|null, "not": <güncel not nesnesi>} döndürür; istemci ana tarih işaretlerini buradan eşler.

class EklentiApiDenetleyici extends ApiDenetleyici
{
    public function ekle(array $p): void
    {
        $this->yap(function () use ($p) {
            $notId = $this->id($p);
            $girdi = $this->govde();
            $this->tamSayiAlani($girdi, 'tur_id');
            $id = NotEklentisi::ekle($notId, $this->kullaniciId(), $this->saatDilimi(), $girdi);
            return $this->yanit($notId, $id);
        }, 201);
    }

    public function guncelle(array $p): void
    {
        $this->yap(function () use ($p) {
            $id = $this->id($p);
            $girdi = $this->govde();
            $notId = NotEklentisi::guncelle($id, $this->kullaniciId(), $this->saatDilimi(), $girdi['deger'] ?? null);
            return $this->yanit($notId, $id);
        });
    }

    public function sil(array $p): void
    {
        $this->yap(function () use ($p) {
            $notId = NotEklentisi::sil($this->id($p), $this->kullaniciId());
            return $this->yanit($notId, null);
        });
    }

    private function yanit(int $notId, ?int $eklentiId): array
    {
        $not = Not::nesne($notId, $this->kullaniciId(), $this->saatDilimi()) ?? throw $this->bulunamadi('Görev');
        $eklenti = null;
        foreach ($not['eklentiler'] as $e) {
            if ($e['id'] === $eklentiId) {
                $eklenti = $e;
            }
        }
        return ['eklenti' => $eklenti, 'not' => $not];
    }
}
