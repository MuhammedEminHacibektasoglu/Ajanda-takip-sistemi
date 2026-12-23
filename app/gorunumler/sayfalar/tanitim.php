<?php
// Herkese açık tanıtım sayfası. Beklenen: $markaAd, $depo (['sahip','ad','adres'] ya da null), $yildiz (int ya da null)
$goruntuler = [
    ['takvim', 'Takvim',          'Gün, hafta, ay ve yıl görünümleri. Güne ya da saate tıklayıp görevi doğrudan o tarihe ekle.', 'Hafta görünümünde takvim: saatli görevler ve birkaç güne yayılan bir proje.'],
    ['kanban', 'Liste ve Kanban', 'Görevleri bölümlere ayır, ilerledikçe sütundan sütuna taşı. Aynı liste iki görünümde de açılır.', 'Okul listesinin Kanban görünümü: Genel, Sürüyor ve Teslim edildi sütunları.'],
];
$ozellikler = [
    ['asistan',       'Asistan',         'Ödev gibi tekrar eden görevler için şablon seç; asistan soruları sorsun, görev kendiliğinden oluşsun.'],
    ['gelen-kutusu',  'Gelen Kutusu',    'Geciken, bugünkü ve yaklaşan görevler tek ekranda, gün gün.'],
    ['gorunum-zaman', 'Zaman çizelgesi', 'Tarihli görevleri günlere yayılan çubuklar olarak gör.'],
    ['zil',           'Hatırlatma',      'Görevin zamanından önce bildirim al; istersen günlük ya da haftalık özet e-postası gelsin.'],
];
$adimlar = [
    ['Görevi yaz',                       'Aklına geleni başlık olarak kaydet. "Mat101 ödevi" yeter.'],
    ['Eklenti ekle ya da asistana sor',   'Tarih, açıklama, dosya gibi ayrıntıları ekle; ya da asistan soruları sorsun.'],
    ['Gelen Kutusu hatırlatsın',          'Tarihi gelen görevler Gelen Kutusu\'nda, bildirimlerinde ve e-postanda olur.'],
];
?>
<section class="t-kahraman" aria-labelledby="t-baslik">
    <div class="t-kap">
        <h1 id="t-baslik"><span>Görevini kısaca yaz.</span> <span>Gerisini eklentiler hatırlasın.</span></h1>
        <div class="t-kahraman__alt">
            <p class="t-kahraman__aciklama">Görev yalnızca bir başlıktır. Tarih, açıklama, para ya da dosya gerektiğinde eklenti olarak gelir.</p>
            <div class="t-eylemler">
                <a class="dugme dugme--birincil t-dugme-buyuk" href="/kayit">Ücretsiz hesap aç</a>
                <?php if ($depo): ?>
                    <a class="dugme dugme--ikincil t-dugme-buyuk" href="<?= e($depo['adres']) ?>" rel="noopener"><?= ikon('github') ?>GitHub'da incele</a>
                <?php endif; ?>
            </div>
        </div>
        <picture class="t-sahne">
            <source media="(max-width: 720px)" srcset="<?= varlik('/assets/gorsel/gelen-kutusu-dar.webp') ?>" width="840" height="1280">
            <img src="<?= varlik('/assets/gorsel/gorevler.webp') ?>" width="2400" height="1480" fetchpriority="high"
                 alt="Uygulamadan bir ekran: görevler alt alta, yanlarında tarihleri, önemleri ve listeleri.">
        </picture>
    </div>
</section>

<section class="t-bolum" id="ozellikler" aria-labelledby="t-ozellikler-baslik">
    <div class="t-kap">
        <h2 id="t-ozellikler-baslik" class="t-bolum__baslik">Görevi sade tut, ayrıntıyı sonra ekle</h2>
        <div class="t-goruntuler">
            <?php foreach ($goruntuler as [$gDosya, $gBaslik, $gMetin, $gAlt]): ?>
                <article>
                    <img class="t-goruntu" src="<?= varlik('/assets/gorsel/' . $gDosya . '.webp') ?>" width="1600" height="897" loading="lazy" alt="<?= e($gAlt) ?>">
                    <h3><?= e($gBaslik) ?></h3>
                    <p><?= e($gMetin) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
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
