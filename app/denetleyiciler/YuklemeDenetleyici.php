<?php
// Dosya yükleme (API) ve yetki kontrollü indirme. Dosyalar web kökünün dışındaki depo/yuklemeler/ altındadır.

class YuklemeDenetleyici extends ApiDenetleyici
{
    /** POST /api/yuklemeler (multipart, alan adı "dosya"). Dosya henüz hiçbir eklentiye bağlı değildir. */
    public function yukle(): void
    {
        $this->yap(fn() => Yukleme::kaydet($this->kullaniciId(), $_FILES['dosya'] ?? null), 201);
    }

    /** POST /api/yuklemeler/{id}/sil: yalnızca eklentiye bağlanmamış (vazgeçilen) yüklemeyi siler. */
    public function bagsizSil(array $p): void
    {
        $this->yap(function () use ($p) {
            if (!Yukleme::baglanmamisiSil($this->id($p), $this->kullaniciId())) {
                throw $this->bulunamadi('Dosya');
            }
            return null;
        });
    }

    /** GET /dosya/{id}: yalnızca sahibine. Başkasının dosyası da "yok" gibi 404 verir. */
    public function indir(array $p): void
    {
        $id = ctype_digit($p['id'] ?? '') ? (int) $p['id'] : 0;
        $y = $id > 0 ? Yukleme::bul($id, $this->kullaniciId()) : null;
        $yol = $y !== null ? Yukleme::dizin() . '/' . $y['depo_adi'] : '';
        if ($y === null || !preg_match('/^[0-9a-f]{32}$/', $y['depo_adi']) || !is_file($yol)) {
            Yanit::hata(404);
            return;
        }
        // Akış sürerken oturum dosyası kilitli kalmasın
        session_write_close();
        $satirIci = str_starts_with($y['mime'], 'image/'); // resimler tarayıcıda açılır, diğerleri iner
        $ad = (string) preg_replace('/[^\x20-\x7e]|["\\\\%]/', '_', $y['orijinal_ad']); // ASCII yedek ad
        header('Content-Type: ' . $y['mime'] . (str_starts_with($y['mime'], 'text/') ? '; charset=utf-8' : ''));
        header('Content-Length: ' . filesize($yol));
        header('Content-Disposition: ' . ($satirIci ? 'inline' : 'attachment') . '; filename="' . $ad . '"; filename*=UTF-8\'\'' . rawurlencode($y['orijinal_ad']));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        header("Content-Security-Policy: default-src 'none'; sandbox");
        readfile($yol);
    }
}
