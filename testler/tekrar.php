<?php
// Tekrar (Aşama 19 Faz 5, Aşama 20): sıklık, uzatma, kopyalar, yerel saat, ya hep ya hiç, tek çakışma listesi, "bu ve sonrakiler".
require __DIR__ . '/ortak.php';

geciciKullanici(function (int $kid): void {
    $pdo = Veritabani::baglan();
    $tur = fn(string $tip) => (int) $pdo->query("SELECT id FROM eklenti_turleri WHERE kullanici_id IS NULL AND tip = '$tip' ORDER BY id LIMIT 1")->fetchColumn();
    $zaman = $tur('tarih');
    $sayi = fn() => (int) $pdo->query("SELECT COUNT(*) FROM notlar WHERE kullanici_id = $kid")->fetchColumn();
    $seri = function (int $id, string $tz) use ($kid): array {
        $h = array_filter(Not::listele($kid, $tz), fn(array $n) => $n['seri_id'] === $id);
        usort($h, fn($a, $b) => $a['id'] <=> $b['id']);
        return $h;
    };
    $z = fn(array $n) => array_values(array_filter($n['eklentiler'], fn(array $e) => $e['tip'] === 'tarih'))[0]['deger'];
    $hata = function (callable $is): string {
        try {
            $is();
        } catch (DogrulamaHatasi $h) {
            return $h->http . ' ' . $h->getMessage();
        }
        return 'hata yok';
    };

    // Yaz saatine geçiş (Berlin, 28 Mart 2027) serinin ortasında: yerel saat aynı kalır, UTC kayar
    $tz = 'Europe/Berlin';
    $ders = Not::olustur($kid, $tz, ['baslik' => 'Ders', 'onem' => 2, 'etiketler' => ['okul', 'mat'], 'eklentiler' => [
        ['tur_id' => $zaman, 'deger' => ['tarih' => '2027-03-01', 'saat' => '10:00', 'bitis_tarih' => '2027-03-01', 'bitis_saat' => '12:00', 'guvence' => true]],
        ['tur_id' => $tur('uzun_metin'), 'deger' => 'B-204'], ['tur_id' => $tur('para'), 'deger' => 25.5]]]);
    Hatirlatici::kaydet($ders['id'], $kid, [15, 1440]);
    $pdo->prepare("INSERT INTO not_eklentileri (kullanici_id, not_id, tur_id, sira) VALUES (?, ?, ?, 9)")->execute([$kid, $ders['id'], $tur('dosya')]);
    esit('14 hafta: 13 kopya', 13, Tekrar::olustur($ders['id'], $kid, $tz, 'hafta', '2027-06-01'));
    $h = $seri($ders['id'], $tz);
    esit('ilk görev de seride', 14, count($h));
    esit('günler birer hafta arayla', ['2027-03-01', '2027-03-08', '2027-05-31'], [$z($h[0])['tarih'], $z($h[1])['tarih'], $z($h[13])['tarih']]);
    esit('yerel saat ve etkinlik her kopyada aynı', ['10:00-12:00-1'], array_values(array_unique(array_map(fn($n) => $z($n)['saat'] . '-' . $z($n)['bitis_saat'] . '-' . (int) $z($n)['guvence'], $h))));
    $utc = $pdo->query("SELECT DISTINCT TIME(deger_tarih) FROM not_eklentileri WHERE kullanici_id = $kid AND ana_tarih = 1 ORDER BY 1")->fetchAll(PDO::FETCH_COLUMN);
    esit('UTC yaz saatinde kayar', ['08:00:00', '09:00:00'], $utc);
    $ozet = fn(array $n) => [$n['baslik'], $n['onem'], $n['liste_id'], $n['bolum_id'], array_column($n['etiketler'], 'ad'), $n['hatirlaticilar'], array_column(array_filter($n['eklentiler'], fn($e) => $e['tip'] !== 'dosya' && $e['tip'] !== 'tarih'), 'deger'), $n['tamamlandi']];
    esit('içerik aynı kopyalanır', $ozet($h[0]), $ozet($h[13]));
    esit('dosya kopyalanmaz', [4, 3], [count($h[0]['eklentiler']), count($h[13]['eklentiler'])]);
    $tetik = $pdo->query("SELECT tetik_utc FROM hatirlaticilar WHERE not_id = {$h[13]['id']} AND once_dakika = 15 AND gonderildi = 0")->fetchColumn();
    esit('kopyanın hatırlatıcısı kendi gününe kurulur', '2027-05-31 07:45:00', $tetik);
    esit('sıra çakışmaz', 14, count(array_unique(array_column($h, 'sira'))));
    esit('seri yeniden tekrarlanamaz', '422 Bu görev zaten tekrarlanıyor.', $hata(fn() => Tekrar::olustur($h[3]['id'], $kid, $tz, 'hafta', '2027-12-01')));

    // Bu ve sonrakiler: öncekiler ve tamamlananlar kalır
    Not::guncelle($h[12]['id'], $kid, $tz, ['tamamlandi' => true]);
    esit('tekrar bilgisi', ['siklik' => 'hafta', 'baslangic' => '2027-03-01', 'son' => '2027-05-31', 'toplam' => 14, 'acik' => 13, 'sonraki' => 3], Not::nesne($h[9]['id'], $kid, $tz)['seri']);
    esit('bu ve sonrakiler', 4, Tekrar::sonrakileriCopeAt($h[9]['id'], $kid));
    esit('öncekiler ve tamamlanan kalır', [...array_column(array_slice($h, 0, 9), 'id'), $h[12]['id']], array_column($seri($ders['id'], $tz), 'id'));
    Not::copeAt($h[0]['id'], $kid);
    esit('yalnızca bu', 9, count($seri($ders['id'], $tz)));

    // Çakışma: bütün kopyalarınki tek listede, hiçbir şey yazılmaz; onayla geçer
    $tz = 'Europe/Istanbul';
    $yeni = fn(string $ad, string $gun, ?string $s, bool $e = false, ?string $bs = null) => Not::olustur($kid, $tz, ['baslik' => $ad, 'eklentiler' => [
        ['tur_id' => $zaman, 'deger' => ['tarih' => $gun, 'saat' => $s, 'bitis_tarih' => $e ? $gun : null, 'bitis_saat' => $bs, 'guvence' => $e]]]]);
    $lab = $yeni('Lab', '2028-01-03', '14:00', true, '16:00');
    $yeni('Diş', '2028-01-10', '15:00');
    $yeni('Sunum', '2028-01-24', '14:30');
    $once = $sayi();
    try {
        Tekrar::olustur($lab['id'], $kid, $tz, 'hafta', '2028-02-01');
        esit('çakışma', 'hata', 'yok');
    } catch (CakismaHatasi $c) {
        esit('çakışmalar tek listede', ['Diş', 'Sunum'], array_column($c->cakismalar, 'baslik'));
    }
    esit('çakışmada hiçbir şey oluşmaz', [$once, null], [$sayi(), Not::bul($lab['id'], $kid)['seri_id']]);
    NotEklentisi::$cakismaOnayli = true;
    esit('onayla oluşur', 4, Tekrar::olustur($lab['id'], $kid, $tz, 'hafta', '2028-02-01'));
    NotEklentisi::$cakismaOnayli = false;

    // Sınırlar
    $gun = $yeni('Çöp günü', '2028-02-07', null);
    esit('bir haftadan yakın', 1, preg_match('/^422 Son tarih/', $hata(fn() => Tekrar::olustur($gun['id'], $kid, $tz, 'hafta', '2028-02-13'))));
    esit('53. görev reddedilir', 1, preg_match('/^422 Bir tekrarda en çok 52/', $hata(fn() => Tekrar::olustur($gun['id'], $kid, $tz, 'hafta', '2029-02-05'))));
    esit('52 görev olur', 51, Tekrar::olustur($gun['id'], $kid, $tz, 'hafta', '2029-02-04'));
    $son = $seri($gun['id'], $tz)[51];
    esit('saatsiz kopya saatsiz kalır', ['2029-01-29', null], [$z($son)['tarih'], $z($son)['saat']]);
    $zamansiz = Not::olustur($kid, $tz, ['baslik' => 'zamansız']);
    esit('zamansız görev', '422 Tekrar için önce göreve zaman ekleyin.', $hata(fn() => Tekrar::olustur($zamansiz['id'], $kid, $tz, 'hafta', '2028-06-01')));
    // Sıklıklar
    $gunleri = fn(int $id) => array_map(fn($n) => $z($n)['tarih'], $seri($id, $tz));
    foreach (['gun' => ['2027-12-30', ['2027-12-30', '2027-12-31', '2028-01-01']], 'iki_hafta' => ['2027-12-30', ['2027-12-30', '2028-01-13']],
        'ay' => ['2028-01-31', ['2028-01-31', '2028-02-29', '2028-03-31', '2028-04-30', '2028-05-31']]] as $siklik => [$bas, $beklenen]) {
        $n = $yeni("S $siklik", $bas, '09:00');
        Tekrar::olustur($n['id'], $kid, $tz, $siklik, end($beklenen));
        esit("sıklık: $siklik", $beklenen, $gunleri($n['id']));
    }
    esit('ay: uzatınca 31\'ine döner', [2, '2028-07-31'], [Tekrar::olustur($n['id'], $kid, $tz, null, '2028-07-31'), $gunleri($n['id'])[6]]);
    esit('geçersiz sıklık', '422 Tekrar sıklığını seçin.', $hata(fn() => Tekrar::olustur($zamansiz['id'], $kid, $tz, 'yil', '2028-06-01')));
    esit('çok günlü saatsiz görev süresini korur', ['2028-06-01', '2028-06-03'], (function () use ($kid, $tz, $zaman, $seri, $z): array {
        $n = Not::olustur($kid, $tz, ['baslik' => 'Kamp', 'eklentiler' => [['tur_id' => $zaman, 'deger' => ['tarih' => '2028-05-01', 'saat' => null, 'bitis_tarih' => '2028-05-03', 'bitis_saat' => null, 'guvence' => false]]]]);
        Tekrar::olustur($n['id'], $kid, $tz, 'ay', '2028-06-01');
        $s = $z($seri($n['id'], $tz)[1]);
        return [$s['tarih'], $s['bitis_tarih']];
    })());

    // Görevle birlikte (Yeni Görev, takvim): tek işlem, görevin kendi çakışması da aynı listede
    $birlikte = fn(string $ad, string $gun, string $son, string $siklik = 'hafta') => Not::olustur($kid, $tz, ['baslik' => $ad, 'etiketler' => ['okul'], 'eklentiler' => [
        ['tur_id' => $zaman, 'deger' => ['tarih' => $gun, 'saat' => '08:00', 'bitis_tarih' => $gun, 'bitis_saat' => '09:00', 'guvence' => true]]]], false, ['siklik' => $siklik, 'son_tarih' => $son]);
    $yeni('Engel 1', '2029-05-07', '08:30');
    $yeni('Engel 2', '2029-05-21', '08:30');
    $once = $sayi();
    try {
        $birlikte('Seminer', '2029-05-07', '2029-05-28');
        esit('çakışma', 'hata', 'yok');
    } catch (CakismaHatasi $c) {
        esit('birlikte: ilk görevin çakışması da listede', ['Engel 1', 'Engel 2'], array_column($c->cakismalar, 'baslik'));
    }
    esit('birlikte: geçersiz son tarih', '422 Son tarih, sıradaki tekrardan (08.01.2029) önce olamaz.', $hata(fn() => $birlikte('Seminer', '2029-01-01', '2029-01-05')));
    esit('birlikte: hatada görev de oluşmaz', $once, $sayi());
    $s = $birlikte('Seminer', '2029-01-01', '2029-01-22');
    esit('birlikte: oluşur', [4, 'hafta', ['2029-01-01', '2029-01-08', '2029-01-15', '2029-01-22']], [$s['seri']['toplam'], $s['seri']['siklik'], $gunleri($s['id'])]);
    esit('birlikte: zamansız', '422 Tekrar için önce göreve zaman ekleyin.', $hata(fn() => Not::olustur($kid, $tz, ['baslik' => 'x'], false, ['siklik' => 'gun', 'son_tarih' => '2029-01-05'])));

    // Uzatma: eskiler değişmez; öne alınan son görev aynı haftayı ikinci kez üretmez; bu görevin son hâli kopyalanır
    $u = $yeni('Uzat', '2027-04-05', '10:00');
    Tekrar::olustur($u['id'], $kid, $tz, 'hafta', '2027-04-19');
    $sonuncu = $seri($u['id'], $tz)[2]['id'];
    NotEklentisi::anaTarihiTasi($sonuncu, $kid, $tz, '2027-04-17');
    Not::guncelle($sonuncu, $kid, $tz, ['baslik' => 'Uzat 2']);
    esit('zaten tekrarlanıyor', '422 Bu görev zaten tekrarlanıyor.', $hata(fn() => Tekrar::olustur($sonuncu, $kid, $tz, 'gun', '2027-05-03')));
    esit('sıradakinden önce uzatılmaz', '422 Son tarih, sıradaki tekrardan (26.04.2027) önce olamaz.', $hata(fn() => Tekrar::olustur($sonuncu, $kid, $tz, null, '2027-04-25')));
    esit('uzatma', 2, Tekrar::olustur($sonuncu, $kid, $tz, null, '2027-05-03'));
    esit('uzatılan günler', ['2027-04-05', '2027-04-12', '2027-04-17', '2027-04-26', '2027-05-03'], $gunleri($u['id']));
    esit('uzatılan başlıklar', ['Uzat', 'Uzat', 'Uzat 2', 'Uzat 2', 'Uzat 2'], array_column($seri($u['id'], $tz), 'baslik'));
    NotEklentisi::anaTarihiTasi($u['id'], $kid, $tz, '2027-09-01');
    esit('ileri alınan görev planı kaydırmaz', '2027-05-03', Not::nesne($u['id'], $kid, $tz)['seri']['son']);
    NotEklentisi::anaTarihiTasi($u['id'], $kid, $tz, '2027-04-03');   // pazartesi serisinde cumartesiye alınmış ilk görev
    $pdo->exec("DELETE FROM seriler WHERE id = {$u['id']}");
    $pdo->exec("UPDATE notlar SET seri_gun = NULL WHERE seri_id = {$u['id']}");   // göç 015 öncesi seri
    esit('eski seri de uzar', [1, '2027-05-10'], [Tekrar::olustur($u['id'], $kid, $tz, null, '2027-05-10'), $gunleri($u['id'])[5]]);
    esit('uzatma sınırı', 1, preg_match('/^422 Bir tekrarda en çok 52/', $hata(fn() => Tekrar::olustur($u['id'], $kid, $tz, null, '2029-01-01'))));
    esit('serisiz görev uzatılmaz', '422 Bu görev tekrarlanmıyor.', $hata(fn() => Tekrar::olustur($zamansiz['id'], $kid, $tz, null, '2028-06-01')));

    $dolu = $yeni('Dolu', '2028-03-01', null);
    $kalan = Not::LISTE_SINIRI - $sayi() - 2;   // listede 2 boş yer kalır, 3 kopya istenir
    $pdo->exec("INSERT INTO notlar (kullanici_id, baslik, liste_id, bolum_id) SELECT $kid, 'x', {$dolu['liste_id']}, {$dolu['bolum_id']} FROM seq_1_to_$kalan");
    $once = $sayi();
    esit('liste sınırı aşılırsa hiçbiri oluşmaz', [1, $once], [preg_match('/^422 Bu liste dolu/', $hata(fn() => Tekrar::olustur($dolu['id'], $kid, $tz, 'hafta', '2028-03-22'))), $sayi()]);

    geciciKullanici(function (int $baska) use ($gun, $tz, $hata): void {
        esit('başkasının görevi', ['404 Görev bulunamadı.', null], [$hata(fn() => Tekrar::olustur($gun['id'], $baska, $tz, 'hafta', '2028-06-01')), Tekrar::sonrakileriCopeAt($gun['id'], $baska)]);
    });
});
echo "Hepsi geçti.\n";
