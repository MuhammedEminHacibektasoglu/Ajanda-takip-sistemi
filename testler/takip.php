<?php
// Takip kayıtları (Aşama 19 Faz 1): periyodik cevap tamamlanmış doğar, gecikmez, istatistikte yalnızca toplamlara girer.
require __DIR__ . '/ortak.php';

const TZ = 'Europe/Istanbul';

function hazirSablon(string $ad): int
{
    $s = Veritabani::baglan()->prepare('SELECT id FROM asistan_sablonlari WHERE kullanici_id IS NULL AND ad = ?');
    $s->execute([$ad]);
    return (int) $s->fetchColumn();
}

geciciKullanici(function (int $kid): void {
    $simdi = new DateTimeImmutable('now', new DateTimeZone(TZ));
    $bugun = $simdi->format('Y-m-d');
    $dun = $simdi->modify('-1 day')->format('Y-m-d');
    $yarin = $simdi->modify('+1 day')->format('Y-m-d');
    $geciken = fn() => array_column(GelenKutusu::veri($kid, TZ, 'gun', $yarin, $yarin, 7)['gecikenler'], 'baslik');
    $gece = ['tarih' => $dun, 'saat' => '23:30', 'bitis_tarih' => $bugun, 'bitis_saat' => '07:00', 'guvence' => true];
    $zamanTuru = (int) Veritabani::baglan()->query("SELECT id FROM eklenti_turleri WHERE kullanici_id IS NULL AND tip = 'tarih'")->fetchColumn();

    // Güvenceli, aynı saatlerde sıradan bir görev: takip kaydı çakışma hatası vermemeli
    Not::olustur($kid, TZ, ['baslik' => 'Sıradan', 'takip' => true, 'eklentiler' => [['tur_id' => $zamanTuru, 'deger' => $gece]]]);

    $uyku = AsistanSablonu::etkinlestir(hazirSablon('Uyku düzeni'), $kid, TZ);
    Veritabani::baglan()->prepare("INSERT INTO asistan_bekleyenler (kullanici_id, sablon_id) VALUES (?, ?)")->execute([$kid, $uyku['id']]);
    $bekleyen = (int) Veritabani::baglan()->lastInsertId();
    $kayit = AsistanNotu::olustur($kid, TZ, $uyku['id'], [['soru_id' => $uyku['sorular'][0]['id'], 'deger' => $gece]], null, $bekleyen);
    esit('uyku cevabı tamamlanmış doğar', true, $kayit['tamamlandi']);
    NotEklentisi::guncelle($kayit['eklentiler'][0]['id'], $kid, TZ, ['bitis_saat' => '08:00'] + $gece);
    echo "tamam  takip kaydının saati çakışma sormadan düzeltilir\n";
    esit('bekleyen soru kapanır', 'cevaplandi', AsistanBekleyen::bul($bekleyen, $kid)['durum']);

    $harcama = AsistanSablonu::etkinlestir(hazirSablon('Haftalık harcama'), $kid, TZ);
    AsistanNotu::olustur($kid, TZ, $harcama['id'], [['soru_id' => $harcama['sorular'][0]['id'], 'deger' => '250']], null, null);

    $odev = AsistanSablonu::bul(hazirSablon('Ödev'), $kid);
    $gorev = AsistanNotu::olustur($kid, TZ, $odev['id'], [['soru_id' => $odev['sorular'][0]['id'], 'deger' => ['tarih' => $bugun]]], 'Ödev', null);
    esit('görev şablonu açık görev üretir', false, $gorev['tamamlandi']);

    $g = $geciken();
    sort($g);
    esit('ertesi gün yalnızca gerçek görevler gecikir (istemci takip gönderemez)', ['Sıradan', 'Ödev'], $g);

    $i = Istatistik::hesapla($kid, TZ, 'hafta');
    esit('takip kaydı tamamlanan sayılmaz', 0, array_sum($i['tamamlanan']));
    esit('takip kaydı zamanında sayılmaz', 0, array_sum($i['zamaninda']['zamaninda']));
    esit('harcama toplama girer', 250.0, (float) array_sum($i['harcama']['toplam']));

    Not::guncelle($gorev['id'], $kid, TZ, ['tamamlandi' => true]);
    esit('gerçek görev tamamlanan sayılır', 1, array_sum(Istatistik::hesapla($kid, TZ, 'hafta')['tamamlanan']));
});
echo "Hepsi geçti.\n";
