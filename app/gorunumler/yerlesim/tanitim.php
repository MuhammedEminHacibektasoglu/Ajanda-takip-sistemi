<?php
// Tanıtım sayfası yerleşimi (yalnızca "/"). Beklenen: $baslik, $markaAd, $depo (null olabilir), $icerik
?>
<!doctype html>
<html lang="tr">
<head>
<?= Gorunum::parca('kafa', [
    'baslik' => $baslik, 'css' => ['tanitim'],
    'aciklama' => 'Görevin yalnızca başlığı olur; tarih, açıklama, para, dosya gibi ayrıntılar eklenti olarak eklenir. Şablonlar soru sorarak görev oluşturur, Gelen Kutusu bugünü ve yaklaşanları hatırlatır.',
]) ?>
</head>
<body class="tanitim">
<a class="atla" id="atla-baglanti" href="#icerik">İçeriğe geç</a>
<header class="t-ust">
    <div class="t-kap t-ust__ic">
        <a class="marka" href="/"><?= e($markaAd) ?></a>
        <nav class="t-ust__baglantilar" aria-label="Sayfa bölümleri">
            <a href="#ozellikler">Özellikler</a>
            <a href="#nasil">Nasıl çalışır</a>
            <?php if ($depo): ?><a href="<?= e($depo['adres']) ?>" rel="noopener">GitHub</a><?php endif; ?>
        </nav>
        <div class="t-ust__eylem">
            <a class="dugme dugme--ikincil" href="/giris">Giriş yap</a>
            <a class="dugme dugme--birincil" href="/kayit">Hesap aç</a>
        </div>
    </div>
</header>
<main id="icerik" tabindex="-1">
    <?php $flash = Gorunum::parca('flash'); if (trim($flash) !== ''): ?>
        <div class="t-kap t-flash"><?= $flash ?></div>
    <?php endif; ?>
    <?= $icerik ?>
</main>
<footer class="t-alt">
    <div class="t-kap t-alt__ic">
        <nav aria-label="Yasal metinler ve bağlantılar">
            <a href="/kullanim-sartlari">Kullanım şartları</a>
            <a href="/kvkk">KVKK</a>
            <?php if ($depo): ?><a href="<?= e($depo['adres']) ?>" rel="noopener">GitHub</a><?php endif; ?>
        </nav>
        <p class="soluk">Bir üniversite ders projesidir; gerçek bir hizmet değildir, veri güvenliği garanti edilmez. © <?= e(date('Y')) ?></p>
    </div>
</footer>
</body>
</html>
