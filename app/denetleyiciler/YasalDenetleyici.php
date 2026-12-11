<?php
// Yasal metinler: kullanım şartları ve KVKK aydınlatma metni (ders projesi için örnek metinler).

class YasalDenetleyici
{
    public function kullanimSartlari(): void
    {
        $this->goster('kullanim-sartlari', 'Kullanım şartları');
    }

    public function kvkk(): void
    {
        $this->goster('kvkk', 'KVKK aydınlatma metni');
    }

    private function goster(string $sayfa, string $baslik): void
    {
        Yanit::html(Gorunum::cizdir($sayfa, [
            'baslik'     => $baslik,
            'sorumlu'    => (string) Yapilandirma::al('yasal.sorumlu_ad', '[Ad Soyad]'),
            'iletisim'   => (string) Yapilandirma::al('yasal.iletisim_eposta', '[iletişim e-posta adresi]'),
            'guncelleme' => (string) Yapilandirma::al('yasal.guncelleme', '12 Aralık 2026'),
        ], 'acik'));
    }
}
