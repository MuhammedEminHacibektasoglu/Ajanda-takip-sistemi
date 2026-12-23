<?php
// Gelen Kutusu (Aşama 19 Faz 2): eski gecikenler ve tarihsizler kaybolmaz; 30 gün sınırında görev ne iki kez sayılır ne düşer.
require __DIR__ . '/ortak.php';

geciciKullanici(function (int $kid): void {
    $bugun = '2026-12-24';
    $turId = (int) Veritabani::baglan()->query("SELECT id FROM eklenti_turleri WHERE kullanici_id IS NULL AND tip = 'tarih'")->fetchColumn();
    foreach (['Europe/Istanbul', 'Pacific/Auckland', 'America/Los_Angeles'] as $tz) {
        Veritabani::baglan()->prepare('DELETE FROM notlar WHERE kullanici_id = ?')->execute([$kid]);
        $ekle = fn(string $ad, ?array $zaman, int $onem = 0) => Not::olustur($kid, $tz, ['baslik' => $ad, 'onem' => $onem,
            'eklentiler' => $zaman ? [['tur_id' => $turId, 'deger' => $zaman]] : []])['id'];
        $veri = fn(string $ref = '2026-12-24', string $g = 'gun') => GelenKutusu::veri($kid, $tz, $g, $ref, '2026-12-24', 7);
        $adlar = fn(array $o) => array_column($o, 'baslik');

        $ekle('30 gün', ['tarih' => '2026-11-24']);
        $ekle('30 gün gece', ['tarih' => '2026-11-24', 'saat' => '23:59']);
        $ekle('31 gün', ['tarih' => '2026-11-23']);
        $ekle('31 gün sabah', ['tarih' => '2026-11-23', 'saat' => '00:01']);
        $ekle('gece yarısı biten', ['tarih' => '2026-11-23', 'saat' => '20:00', 'bitis_tarih' => '2026-11-24', 'bitis_saat' => '00:00']);
        $ekle('eskide başlayıp yeni biten', ['tarih' => '2026-10-01', 'bitis_tarih' => '2026-12-20']);
        $ekle('eski önemli', ['tarih' => '2025-01-01'], 3);
        $ekle('tarihsiz', null);
        $ekle('tarihsiz önemli', null, 2);
        $ekle('düşük önemli', ['tarih' => '2099-01-01'], 1); // Önemli grubuna girmez
        $bitti = $ekle('bitmiş tarihsiz', null);
        Not::guncelle($bitti, $kid, $tz, ['tamamlandi' => true]);
        Not::copeAt($ekle('çöpteki eski', ['tarih' => '2026-01-01']), $kid);

        $v = $veri();
        $yeni = $adlar($v['gecikenler']);
        $eski = $adlar($v['eski_gecikenler']['notlar']);
        sort($yeni);
        sort($eski);
        esit("$tz: 30 güne kadar gecikenler", ['30 gün', '30 gün gece', 'eskide başlayıp yeni biten'], $yeni);
        esit("$tz: 30 günden eskiler", ['31 gün', '31 gün sabah', 'eski önemli', 'gece yarısı biten'], $eski);
        esit("$tz: eski toplam", 4, $v['eski_gecikenler']['toplam']);
        esit("$tz: tarihsiz, önemlide görünen hariç", ['tarihsiz'], $adlar($v['tarihsiz']['notlar']));
        esit("$tz: önemli", ['eski önemli', 'tarihsiz önemli'], $adlar($v['onemli']));
        esit("$tz: haftada ve başka günde bu gruplar boş", [0, 0, 0, 0], [
            $veri('2026-12-24', 'hafta')['tarihsiz']['toplam'], $veri('2026-12-24', 'hafta')['eski_gecikenler']['toplam'],
            $veri('2026-12-25')['tarihsiz']['toplam'], $veri('2026-12-25')['eski_gecikenler']['toplam']]);
    }

    for ($i = 0; $i < 105; $i++) {
        Not::olustur($kid, 'UTC', ['baslik' => "t$i"]);
    }
    $t = GelenKutusu::veri($kid, 'UTC', 'gun', $bugun, $bugun, 7)['tarihsiz'];
    esit('100 gösterilir, toplam gerçektir', [100, 106], [count($t['notlar']), $t['toplam']]);

    $o = OzetEpostasi::icerik($kid, $tz, $bugun, 7, new DateTimeImmutable("$bugun 06:00", new DateTimeZone('UTC')));
    esit('özette eskiler yalnızca sayı', [3, 4], [count($o['gecikenler']), $o['eski_geciken']]);
    $ortak = ['ad' => '', 'tarih_metni' => '', 'haftalik' => false, 'gelen_kutusu' => '', 'ayar_baglantisi' => ''];
    foreach (Gorunum::eposta('ozet', $o + $ortak) as $govde) {
        esit('e-posta gövdesi eski sayısını yazar', true, str_contains($govde, 'geciken 4 görev daha var.'));
    }
});
echo "Hepsi geçti.\n";
