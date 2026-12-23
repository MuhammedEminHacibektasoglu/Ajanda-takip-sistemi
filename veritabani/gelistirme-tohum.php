<?php
// Geliştirme tohumu: örnek kullanıcılar, listeler, bölümler ve notlar. YALNIZCA komut satırından ve
// geliştirme ortamında çalışır (üretimde çalışmaz). Önce sema.sql ve ornek-veri.sql kurulmuş olmalı.
//
//   php veritabani/gelistirme-tohum.php            → kullanıcıyı ve verisini yeniden kurar (var olanı siler)
//
// Kullanıcılar (şifre hepsinde "tohum-sifre-1"): ornek@ornek.com (asıl veri), baska@ornek.com (yetki sınaması için),
// yonetici@ornek.com + yonetici2@ornek.com (yönetim paneli), kullanici01..40@ornek.com, dosyali@ornek.com.
// Tarihler bugüne göre hesaplanır; sonraki aşamalar da bu betiği kullanır (yeni örnek veri buraya eklenir).

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$kok = dirname(__DIR__);
require $kok . '/app/core/yardimcilar.php';
spl_autoload_register(function (string $sinif) use ($kok): void {
    foreach (['core', 'denetleyiciler', 'modeller'] as $dizin) {
        $yol = "$kok/app/$dizin/$sinif.php";
        if (is_file($yol)) {
            require $yol;
            return;
        }
    }
});

if (Yapilandirma::uretimMi()) {
    fwrite(STDERR, "Üretim ortamında çalışmaz (config: uygulama.ortam = 'gelistirme' olmalı).\n");
    exit(1);
}

const SIFRE = 'tohum-sifre-1';
const TZ = 'Europe/Istanbul';
$pdo = Veritabani::baglan();

/** Hazır eklenti türünün id'si (ad ile). */
function tur(string $ad): int
{
    $s = Veritabani::baglan()->prepare('SELECT id FROM eklenti_turleri WHERE kullanici_id IS NULL AND ad = ?');
    $s->execute([$ad]);
    $id = $s->fetchColumn();
    if ($id === false) {
        throw new RuntimeException("Hazır tür yok: $ad (ornek-veri.sql kurulu mu?)");
    }
    return (int) $id;
}

function kullaniciKur(string $eposta, string $ad): int
{
    $eski = Kullanici::epostayaGore($eposta);
    if ($eski) {
        Veritabani::baglan()->prepare('DELETE FROM kullanicilar WHERE id = ?')->execute([$eski['id']]);
    }
    $id = Kullanici::kayitOlustur($eposta, SIFRE, $ad);
    Kullanici::epostayiDogrulandiYap($id);
    return $id;
}

/** Bugünden $fark gün sonrası, Y-m-d. */
function gun(int $fark): string
{
    return (new DateTimeImmutable('today', new DateTimeZone(TZ)))->modify(($fark >= 0 ? '+' : '') . "$fark days")->format('Y-m-d');
}

/** Not ekler. $tarih: null | [gunFarki, saat|null, bitisGunFarki|null, bitisSaat|null]. $ek: ek eklentiler [tur_id, deger]. */
function notEkle(int $kid, array $liste, string $bolum, string $baslik, ?array $tarih = null, array $secenek = []): array
{
    $eklentiler = [];
    if ($tarih !== null) {
        [$f, $saat, $bf, $bsaat] = array_pad($tarih, 4, null);
        $eklentiler[] = ['tur_id' => tur('Zaman'), 'deger' => [
            'tarih' => gun($f), 'saat' => $saat, 'bitis_tarih' => $bf === null ? null : gun($bf), 'bitis_saat' => $bsaat,
        ]];
    }
    foreach ($secenek['eklentiler'] ?? [] as [$turAdi, $deger]) {
        $eklentiler[] = ['tur_id' => tur($turAdi), 'deger' => $deger];
    }
    $not = Not::olustur($kid, TZ, [
        'baslik' => $baslik, 'bolum_id' => $liste['bolumler'][$bolum], 'onem' => $secenek['onem'] ?? 0, 'eklentiler' => $eklentiler, 'etiketler' => $secenek['etiketler'] ?? [],
    ]);
    if (!empty($secenek['bitti'])) {
        Not::guncelle($not['id'], $kid, TZ, ['tamamlandi' => true]);
    }
    if (!empty($secenek['cop'])) {
        Not::copeAt($not['id'], $kid);
    }
    return $not;
}

/** Liste kurar (sistem listesi için mevcut olan kullanılır); bölüm adı => id eşlemesini verir. */
function listeKur(int $kid, ?string $ad, string $renk, string $ikon, array $bolumler): array
{
    if ($ad === null) {
        $id = Liste::sistemListesiId($kid);
        foreach (Liste::nesne($id, $kid)['bolumler'] as $b) {
            $harita[$b['ad']] = $b['id'];
        }
        foreach ($bolumler as $b) {
            if (!isset($harita[$b])) {
                $harita[$b] = Liste::bolumEkle($id, $kid, $b)['id'];
            }
        }
        return ['id' => $id, 'bolumler' => $harita];
    }
    $liste = Liste::olustur($kid, ['ad' => $ad, 'renk' => $renk, 'ikon' => $ikon]);
    $harita = [];
    foreach ($liste['bolumler'] as $b) {
        $harita[$b['ad']] = $b['id'];
    }
    foreach ($bolumler as $b) {
        if (!isset($harita[$b])) {
            $harita[$b] = Liste::bolumEkle($liste['id'], $kid, $b)['id'];
        }
    }
    return ['id' => $liste['id'], 'bolumler' => $harita];
}

$kid = kullaniciKur('ornek@ornek.com', 'Örnek Kullanıcı');

// --- Notlar (sistem listesi): Genel + Fikirler
$notlar = listeKur($kid, null, 'adacayi', 'notlar', ['Fikirler']);
$market = notEkle($kid, $notlar, 'Genel', 'Market alışverişi', [0, null], ['onem' => 2, 'etiketler' => ['alışveriş']]);
Hatirlatici::kaydet($market['id'], $kid, [0, 1440]);   // saatsiz: tam zamanında = 09:00 yerel
notEkle($kid, $notlar, 'Genel', 'Kütüphane kitaplarını teslim et', [2, '10:00']);
notEkle($kid, $notlar, 'Genel', 'Yılbaşı Discord buluşması', [20, '21:00', 20, '23:30']);
notEkle($kid, $notlar, 'Genel', 'Diş hekimi randevusu', [-3, '14:30'], ['bitti' => true]);
notEkle($kid, $notlar, 'Fikirler', 'Podcast için konu listesi');
notEkle($kid, $notlar, 'Fikirler', 'Balkon bahçesi planı', null, ['eklentiler' => [['Adres', 'Balkon']]]);
notEkle($kid, $notlar, 'Fikirler', 'Eski fotoğrafları düzenle', null, ['cop' => true]);
notEkle($kid, $notlar, 'Fikirler', 'Okunacak kitaplar listesi', null, ['onem' => 1]);

// --- Okul: Yapılacak / Sürüyor / Bitti
$okul = listeKur($kid, 'Okul', 'mavi', 'okul', ['Yapılacak', 'Sürüyor', 'Bitti']);
notEkle($kid, $okul, 'Genel', 'Mat101 ödev 4', [1, '23:59'], ['etiketler' => ['acil', 'ders'], 'eklentiler' => [['Açıklama', 'Mat101 dersi: 4. ödevin tüm sorularını çöz']]]);
notEkle($kid, $okul, 'Genel', 'Fizik laboratuvar raporu', [4], ['etiketler' => ['ders']]);
notEkle($kid, $okul, 'Yapılacak', 'Staj başvuru mektubu', [9, '17:00']);
$kulup = notEkle($kid, $okul, 'Yapılacak', 'Kulüp toplantısı', [0, '18:30', 0, '20:00'], ['onem' => 3]);
Hatirlatici::kaydet($kulup['id'], $kid, [15, 60]);
notEkle($kid, $okul, 'Sürüyor', 'Bitirme projesi önerisi', [-2, null, 12]);   // çok günlük, başlangıcı geçmiş
notEkle($kid, $okul, 'Sürüyor', 'Final haftası çalışma planı', [14, null, 18]);
notEkle($kid, $okul, 'Sürüyor', 'Ders notlarını tara');
notEkle($kid, $okul, 'Bitti', 'Vize haftası takvimi', [-10], ['bitti' => true]);
notEkle($kid, $okul, 'Bitti', 'Yurt başvurusu', null, ['bitti' => true]);
notEkle($kid, $okul, 'Yapılacak', 'Konferans kaydı', [30, null, 32]);

// --- Ev & Para
$ev = listeKur($kid, 'Ev & Para', 'hardal', 'ev', ['Ödenecek', 'Alınacak']);
notEkle($kid, $ev, 'Genel', 'Kira', [-1], ['eklentiler' => [['Para', 7500]]]);   // gecikmiş
notEkle($kid, $ev, 'Ödenecek', 'İnternet faturası', [6], ['eklentiler' => [['Para', 420.5]], 'onem' => 3, 'etiketler' => ['acil']]);
notEkle($kid, $ev, 'Ödenecek', 'Elektrik faturası', [12, '12:00'], ['eklentiler' => [['Para', 310]]]);
notEkle($kid, $ev, 'Alınacak', 'Çamaşır deterjanı');
notEkle($kid, $ev, 'Ödenecek', 'Spor salonu üyeliğini yenile', [5, '09:00']);
notEkle($kid, $ev, 'Alınacak', 'Yeni ampuller', null, ['bitti' => true]);
notEkle($kid, $ev, 'Alınacak', 'Eski koltuğu sat', null, ['cop' => true]);

// --- Takvim sınaması (Aşama 5): çakışan saatli, gece yarısını aşan, 24 saati aşan, ay/yıl sınırını aşan, kalabalık gün
$takvimNotlar = [
    // [liste, bölüm, başlık, tarih, seçenek]
    [$okul, 'Genel', 'Toplantı A', [1, '10:00', 1, '11:30']],
    [$okul, 'Genel', 'Toplantı B', [1, '10:30', 1, '12:00']],
    [$ev, 'Genel', 'Toplantı C', [1, '11:00', 1, '11:30']],
    [$notlar, 'Genel', 'Öğle yemeği', [1, '12:00', 1, '13:00']],
    [$notlar, 'Genel', 'Gece nöbeti', [2, '22:00', 3, '02:00']],               // gece yarısını aşar
    [$okul, 'Genel', 'Kamp (3 gün)', [4, '10:00', 6, '18:00']],                // 24 saati aşar: Gün boyu bandı
    [$ev, 'Genel', 'Yılbaşı tatili', [20, null, 26]],                          // ay ve yıl sınırını aşar
    [$notlar, 'Genel', 'Geç saat notu', [5, '23:00']],                         // bitişsiz
    [$notlar, 'Genel', 'Gece yarısında biten', [7, '23:00', 8, '00:00']],
    [$notlar, 'Genel', 'Dünkü toplantı', [-1, '09:00', -1, '10:00'], ['bitti' => true]],
    [$notlar, 'Genel', 'Saatsiz 18 Aralık', [9]],                              // saat dilimi sınaması: kaymamalı
    [$notlar, 'Genel', 'Sabaha karşı', [9, '02:00', 9, '03:00']],              // New York'ta önceki güne düşer
    [$notlar, 'Genel', 'Ay sonu raporu', [22, '15:00']],
];
foreach (['Ödev A', 'Ödev B', 'Ödev C', 'Ödev D', 'Ödev E'] as $b) {
    $takvimNotlar[] = [$ev, 'Genel', $b, [3]];                                 // kalabalık gün: "+N daha"
}
foreach ($takvimNotlar as $n) {
    notEkle($kid, $n[0], $n[1], $n[2], $n[3], $n[4] ?? []);
}

// --- Arama sınaması (Aşama 8): Türkçe harfler (ı/I/i/İ, ş, ö, ü, ç, ğ), joker karakterler, çok kelime, sayfalama
notEkle($kid, $notlar, 'Genel', 'Işık faturası', [3], ['eklentiler' => [['Açıklama', 'Koridor lambası için şehir şebekesi aboneliği']]]);
notEkle($kid, $notlar, 'Genel', 'Şube toplantısı', [4, '11:00'], ['eklentiler' => [['Adres', 'Kadıköy şubesi, 2. kat']]]);
notEkle($kid, $notlar, 'Genel', 'İstanbul gezisi', [40, null, 43], ['eklentiler' => [['Açıklama', 'Çifte Havuzlar ve Büyükada']]]);
notEkle($kid, $okul, 'Genel', 'ödev', [2, '09:00']);
notEkle($kid, $okul, 'Genel', 'Fizik ÖDEV teslimi', null, ['eklentiler' => [['Açıklama', 'Fizik102: ağırlık merkezi sorularını çöz, ışık kırılması dahil']]]);
notEkle($kid, $ev, 'Genel', 'İndirim %50 kampanyası');
notEkle($kid, $ev, 'Genel', 'dosya_adi_ornek');
notEkle($kid, $ev, 'Genel', 'dosyaXadiYok');
notEkle($kid, $ev, 'Genel', 'Tamamlanmış ışık ölçümü', null, ['bitti' => true]);
notEkle($kid, $ev, 'Genel', 'Çöpteki ışık lambası', null, ['cop' => true]);
notEkle($kid, $notlar, 'Fikirler', 'Dağ Yürüyüşü Bağlantısı', null, ['eklentiler' => [['Açıklama', 'https://ornek.com/yuruyus']]]);
for ($i = 1; $i <= 60; $i++) {
    notEkle($kid, $notlar, 'Fikirler', sprintf('Sayfalama notu %02d', $i));
}

// --- Boş liste (boş durum sınaması)
listeKur($kid, 'Boş liste', 'gul', 'kalp', []);

// --- Yetki sınaması için başka kullanıcı
$baska = kullaniciKur('baska@ornek.com', 'Başka Kullanıcı');
$bl = listeKur($baska, 'Gizli liste', 'zeytin', 'kitap', ['Bölüm']);
notEkle($baska, $bl, 'Genel', 'Başkasının notu');
notEkle($baska, $bl, 'Genel', 'Başkasının ışık faturası');

// --- Yönetim paneli (Aşama 10): 2 yönetici + 40 çeşitli kullanıcı
$yon1 = kullaniciKur('yonetici@ornek.com', 'Yönetici Bir');
$yon2 = kullaniciKur('yonetici2@ornek.com', 'Yönetici İki');
$pdo->prepare("UPDATE kullanicilar SET rol = 'yonetici' WHERE id IN (?, ?)")->execute([$yon1, $yon2]);
$adlar = ['Ayşe Kaya', 'Mehmet Demir', 'Elif Çelik', 'Can Yıldız', 'Zeynep Şahin', 'Burak Öztürk', 'Selin Arslan', 'Emre Doğan', 'Deniz Koç', 'İpek Aydın'];
$ornekler = [];
for ($i = 1; $i <= 40; $i++) {
    $eposta = sprintf('kullanici%02d@ornek.com', $i);
    $uid = kullaniciKur($eposta, $adlar[$i % 10] . ($i > 10 ? " $i" : ''));
    $kayitGun = 2 + ($i * 7) % 120;                     // kayıt: 2–121 gün önce (bazıları son 7 günde)
    if ($i % 9 === 0) { $kayitGun = $i % 4; }           // birkaçı çok yeni
    $girisGun = $i % 5 === 0 ? null : (($i * 11) % 90);
    $pdo->prepare("UPDATE kullanicilar SET olusturma = DATE_SUB(UTC_TIMESTAMP(), INTERVAL ? DAY), son_giris = " . ($girisGun === null ? 'NULL' : 'DATE_SUB(UTC_TIMESTAMP(), INTERVAL ? DAY)')
        . ", durum = ?, eposta_dogrulandi = ? WHERE id = ?")
        ->execute(array_merge([$kayitGun], $girisGun === null ? [] : [$girisGun], [$i % 8 === 0 ? 'askida' : 'aktif', $i % 6 === 0 ? 0 : 1, $uid]));
    if ($i % 3 === 0) {
        $l = listeKur($uid, null, 'adacayi', 'notlar', []);
        for ($n = 1; $n <= $i % 7 + 1; $n++) { notEkle($uid, $l, 'Genel', "Not $n ($i)"); }
    }
    GirisDenemesi::hataKaydet($eposta, '10.20.30.' . $i);
    if ($i % 2 === 0) { GirisDenemesi::basariKaydet($eposta, '192.168.1.' . $i); }
    $ornekler[$i] = $uid;
}
// "Dosyalı" kullanıcı: silme sınaması için gerçek bir yükleme dosyası
$dosyali = kullaniciKur('dosyali@ornek.com', 'Dosyalı Kullanıcı');
$dl = listeKur($dosyali, null, 'adacayi', 'notlar', []);
notEkle($dosyali, $dl, 'Genel', 'Dosyalı kullanıcının notu');
$depoAdi = bin2hex(random_bytes(16));
file_put_contents(Yukleme::dizin() . '/' . $depoAdi, "tohum dosyası\n");
$pdo->prepare('INSERT INTO yuklemeler (kullanici_id, orijinal_ad, depo_adi, mime, boyut) VALUES (?, ?, ?, ?, ?)')->execute([$dosyali, 'tohum.txt', $depoAdi, 'text/plain', 14]);
$pdo->prepare("INSERT INTO asistan_sablonlari (kullanici_id, ad, tur) VALUES (?, 'Dosyalının şablonu', 'not')")->execute([$dosyali]);
// Doğrulama e-postası sınaması: doğrulanmamış hesap
$pdo->prepare('UPDATE kullanicilar SET eposta_dogrulandi = 0 WHERE id = ?')->execute([$ornekler[6]]);
echo "Yönetim tohumu: yonetici@ornek.com (id $yon1), yonetici2@ornek.com (id $yon2), 40 kullanıcı, dosyali@ornek.com (id $dosyali).\n";

$sayi = (int) $pdo->query('SELECT COUNT(*) FROM notlar WHERE kullanici_id = ' . (int) $kid)->fetchColumn();
echo "Tohum tamam. ornek@ornek.com / " . SIFRE . " ($sayi not, kullanıcı id $kid); baska@ornek.com (id $baska).\n";
