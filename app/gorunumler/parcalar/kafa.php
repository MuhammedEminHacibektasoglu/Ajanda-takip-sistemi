<?php
// <head> içeriği: iki yerleşim de kullanır. Beklenen: $baslik. İsteğe bağlı: $css, $js (sayfaya özel dosya adları, uzantısız),
// $aciklama (verilirse meta description ve temel Open Graph etiketleri eklenir; görsel yok)
$css ??= [];
$js ??= [];
$aciklama ??= '';
$uygulamaAd = trim((string) Yapilandirma::al('uygulama.ad', '')) ?: 'Günlük Ajanda';
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php // CSRF meta etiketi yalnızca giriş yapmış kullanıcıda (JS API çağrıları için); aksi hâlde oturum gereksiz açılmaz ?>
<?php if (Oturum::girisliMi()): ?>
<meta name="csrf-token" content="<?= e(Csrf::jeton()) ?>">
<?php endif; ?>
<title><?= e($baslik) ?> · <?= e($uygulamaAd) ?></title>
<?php if ($aciklama !== ''): ?>
<meta name="description" content="<?= e($aciklama) ?>">
<meta property="og:title" content="<?= e($baslik) ?> · <?= e($uygulamaAd) ?>">
<meta property="og:description" content="<?= e($aciklama) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e($uygulamaAd) ?>">
<?php endif; ?>
<?php // Yazı tipi sürümsüz: tokens.css'teki @font-face adresiyle aynı olmalı ?>
<link rel="preload" href="/assets/yazi/hanken-grotesk.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= varlik('/assets/css/tokens.css') ?>">
<link rel="stylesheet" href="<?= varlik('/assets/css/temel.css') ?>">
<link rel="stylesheet" href="<?= varlik('/assets/css/bilesenler.css') ?>">
<?php foreach ($css as $cssAdi): ?>
<link rel="stylesheet" href="<?= varlik('/assets/css/' . $cssAdi . '.css') ?>">
<?php endforeach; ?>
<script src="<?= varlik('/assets/js/uygulama.js') ?>" defer></script>
<?php foreach ($js as $jsAdi): ?>
<script src="<?= varlik('/assets/js/' . $jsAdi . '.js') ?>" defer></script>
<?php endforeach; ?>
