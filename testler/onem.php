<?php
// Önem kademeleri (Aşama 19 Faz 4): yalnızca 0-3 kabul edilir; özet satırı adı yazar.
require __DIR__ . '/ortak.php';

geciciKullanici(function (int $kid): void {
    $n = Not::olustur($kid, 'UTC', ['baslik' => 'önem']);
    esit('varsayılan önem yok', 0, $n['onem']);
    foreach ([[0, 0], [1, 1], ['2', 2], [3, 3], [null, 0]] as [$girdi, $sonuc]) {
        esit('geçerli ' . json_encode($girdi), $sonuc, Not::guncelle($n['id'], $kid, 'UTC', ['onem' => $girdi])['onem']);
    }
    foreach ([4, 5, -1, '4', '03', 1.5, true, 'yüksek', []] as $girdi) {
        try {
            Not::guncelle($n['id'], $kid, 'UTC', ['onem' => $girdi]);
            esit('geçersiz ' . json_encode($girdi), 'hata', 'kabul edildi');
        } catch (DogrulamaHatasi $h) {
            esit('geçersiz ' . json_encode($girdi), true, isset($h->alanlar['onem']));
        }
    }
    foreach ([1 => 'düşük', 2 => 'orta', 3 => 'yüksek'] as $i => $ad) {
        Not::guncelle($n['id'], $kid, 'UTC', ['onem' => $i]);
        esit("istatistik: $ad", 1, Istatistik::hesapla($kid, 'UTC', 'hafta')['dagilim']['onem'][$i]);
        $satir = OzetEpostasi::satir(['aralik' => null, 'saat_etiketi' => 'Gün boyu', 'baslik' => 'x', 'liste_ad' => 'y', 'onem' => $i]);
        esit("özet: $ad", "Gün boyu · x (y) · $ad önem", $satir);
    }
});
echo "Hepsi geçti.\n";
