<?php
// Herkese açık tanıtım sayfası. Beklenen: $markaAd, $depo (['sahip','ad','adres'] ya da null), $yildiz (int ya da null)
$ozellikler = [
    ['ek',             'Kısa görevler, eklentiler', 'Görev yalnızca bir başlıktır. Tarih, ders, para, belge, bağlantı gibi her ayrıntı istediğin zaman eklenti olarak eklenir.'],
    ['asistan',        'Asistan',                  'Ödev gibi tekrar eden görevler için şablon seç; asistan soruları sorsun, görev kendiliğinden oluşsun.'],
    ['gelen-kutusu',   'Gelen Kutusu',             'Bugünün ve yaklaşan günlerin görevleri tek ekranda, gün gün ajanda düzeninde.'],
    ['gorunum-kanban', 'Liste, Kanban, Zaman çizelgesi', 'Görevleri bölümlere ayır, sütunlar arasında taşı; tarihli olanları Zaman çizelgesi sekmesinde günlere yayılan çubuklar olarak gör.'],
    ['takvim',         'Takvim',                   'Gün, hafta, ay ve yıl görünümleri. Güne ya da saate tıklayıp görevi doğrudan o tarihe ekle.'],
    ['zil',            'Hatırlatma ve e-posta özeti', 'Görevin zamanından önce bildirim al; istersen günlük ya da haftalık özet e-postası gelsin.'],
];
$adimlar = [
    ['Görevi yaz',                       'Aklına geleni başlık olarak kaydet. "Mat101 ödevi" yeter.'],
    ['Eklenti ekle ya da asistana sor',   'Teslim tarihi, ders, belge gibi ayrıntıları ekle; ya da asistan soruları sorsun.'],
    ['Gelen Kutusu hatırlatsın',          'Tarihi gelen görevler Gelen Kutusu\'nda, zili çalan bildirimlerde ve e-postanda olur.'],
];
?>
<section class="t-kahraman" aria-labelledby="t-baslik">
    <div class="t-kap t-kahraman__ic">
        <div class="t-kahraman__metin">
            <h1 id="t-baslik">Görevini kısaca yaz. Gerisini eklentiler hatırlasın.</h1>
            <p class="t-kahraman__aciklama">Görevin yalnızca başlığı olur; tarih, ders, para, belge gibi ayrıntılar eklenti olarak eklenir. Asistan soru sorarak görev oluşturur, Gelen Kutusu bugünü ve yaklaşanları hatırlatır.</p>
            <div class="t-eylemler">
                <a class="dugme dugme--birincil t-dugme-buyuk" href="/kayit">Ücretsiz hesap aç</a>
                <?php if ($depo): ?>
                    <a class="dugme dugme--ikincil t-dugme-buyuk" href="<?= e($depo['adres']) ?>" rel="noopener"><?= ikon('github') ?>GitHub'da incele</a>
                <?php endif; ?>
            </div>
        </div>
        <div class="t-taslak" role="img" aria-label="Örnek görev: Mat101 ödevi. Eklentiler: Ders Mat101, Teslim tarihi 12 Ara (ana tarih), Döküman odev.pdf.">
            <div class="t-taslak__kart" aria-hidden="true">
                <p class="t-taslak__liste">Görevlerim</p>
                <p class="t-taslak__baslik">Mat101 ödevi</p>
                <ul class="t-taslak__eklentiler">
                    <li><span class="t-taslak__ad">Ders</span><span class="t-taslak__deger">Mat101</span></li>
                    <li><span class="t-taslak__ad">Teslim tarihi</span><span class="t-taslak__deger"><?= ikon('takvim', 16) ?>12 Ara <span class="rozet">Ana tarih</span></span></li>
                    <li><span class="t-taslak__ad">Döküman</span><span class="t-taslak__deger"><?= ikon('ek', 16) ?>odev.pdf</span></li>
                </ul>
                <p class="t-taslak__ek"><?= ikon('arti', 16) ?>Eklenti ekle</p>
            </div>
        </div>
    </div>
</section>

<section class="t-bolum" id="ozellikler" aria-labelledby="t-ozellikler-baslik">
    <div class="t-kap">
        <h2 id="t-ozellikler-baslik" class="t-bolum__baslik">Görevi sade tut, ayrıntıyı sonra ekle</h2>
        <ul class="t-izgara">
            <?php foreach ($ozellikler as [$ozIkon, $ozBaslik, $ozMetin]): ?>
                <li class="t-ozellik">
                    <span class="t-ozellik__ikon"><?= ikon($ozIkon, 22) ?></span>
                    <h3><?= e($ozBaslik) ?></h3>
                    <p><?= e($ozMetin) ?></p>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>

<section class="t-bolum t-bolum--zemin" id="nasil" aria-labelledby="t-nasil-baslik">
    <div class="t-kap">
        <h2 id="t-nasil-baslik" class="t-bolum__baslik">Nasıl çalışır</h2>
        <ol class="t-adimlar">
            <?php foreach ($adimlar as [$adimBaslik, $adimMetin]): ?>
                <li class="t-adim">
                    <h3><?= e($adimBaslik) ?></h3>
                    <p><?= e($adimMetin) ?></p>
                </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>

<?php if ($depo): ?>
<section class="t-bolum" aria-labelledby="t-github-baslik">
    <div class="t-kap">
        <div class="kart t-github">
            <span class="t-ozellik__ikon"><?= ikon('github', 22) ?></span>
            <div class="t-github__metin">
                <h2 id="t-github-baslik">Kaynak kodu herkese açık</h2>
                <p class="soluk"><a href="<?= e($depo['adres']) ?>" rel="noopener"><?= e($depo['sahip'] . '/' . $depo['ad']) ?></a> deposunda inceleyebilir, hata bildirebilirsin.</p>
            </div>
            <?php if ($yildiz !== null): ?>
                <p class="t-github__yildiz" aria-label="<?= e(number_format($yildiz, 0, ',', '.')) ?> yıldız"><?= ikon('yildiz', 18) ?><span aria-hidden="true"><?= e(GitHub::kisalt($yildiz)) ?></span></p>
            <?php endif; ?>
            <a class="dugme dugme--ikincil" href="<?= e($depo['adres']) ?>" rel="noopener">GitHub'da aç</a>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="t-bolum t-son" aria-labelledby="t-son-baslik">
    <div class="t-kap t-son__ic">
        <h2 id="t-son-baslik" class="t-bolum__baslik">Görevlerini toplamaya başla</h2>
        <a class="dugme dugme--birincil t-dugme-buyuk" href="/kayit">Hesap aç</a>
        <p class="soluk">Görevlerin yalnızca sana görünür; yine de hassas bilgi girme. <a href="/kvkk">KVKK aydınlatma metni</a></p>
    </div>
</section>
