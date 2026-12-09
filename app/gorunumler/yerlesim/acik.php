<?php
// Herkese açık sayfalar için sade yerleşim. Beklenen: $baslik, $icerik
$girisliMi = Oturum::girisliMi();
$yolAdi = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
?>
<!doctype html>
<html lang="tr">
<head>
<?= Gorunum::parca('kafa', ['baslik' => $baslik]) ?>
</head>
<body class="acik">
<a class="atla" id="atla-baglanti" href="#icerik">İçeriğe geç</a>
<header class="acik__ust">
    <a class="marka" href="/">Günlük Ajanda</a>
    <?php if ($girisliMi): ?>
        <a class="dugme dugme--ikincil" href="/gelen-kutusu">Gelen Kutusu</a>
    <?php elseif ($yolAdi !== '/giris'): ?>
        <a class="dugme dugme--ikincil" href="/giris">Giriş yap</a>
    <?php endif; ?>
</header>
<main id="icerik" class="acik__icerik" tabindex="-1">
    <?= Gorunum::parca('flash') ?>
    <?= $icerik ?>
</main>
<footer class="acik__alt">
    <nav aria-label="Yasal metinler">
        <a href="/kullanim-sartlari">Kullanım şartları</a>
        <a href="/kvkk">KVKK aydınlatma metni</a>
    </nav>
</footer>
</body>
</html>
