<?php // Herkese açık sayfalar için sade yerleşim. Beklenen: $baslik, $icerik ?>
<!doctype html>
<html lang="tr">
<head>
<?= Gorunum::parca('kafa', ['baslik' => $baslik]) ?>
</head>
<body class="acik">
<a class="atla" href="#icerik">İçeriğe geç</a>
<header class="acik__ust">
    <a class="marka" href="/">Günlük Ajanda</a>
    <a class="dugme dugme--ikincil" href="/giris">Giriş yap</a>
</header>
<main id="icerik" class="acik__icerik" tabindex="-1">
    <?= Gorunum::parca('flash') ?>
    <?= $icerik ?>
</main>
</body>
</html>
