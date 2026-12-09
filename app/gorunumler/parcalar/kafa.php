<?php
// <head> içeriği: iki yerleşim de kullanır. Beklenen: $baslik
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php // CSRF meta etiketi yalnızca giriş yapmış kullanıcıda (JS API çağrıları için); aksi hâlde oturum gereksiz açılmaz ?>
<?php if (Oturum::girisliMi()): ?>
<meta name="csrf-token" content="<?= e(Csrf::jeton()) ?>">
<?php endif; ?>
<title><?= e($baslik) ?> · Günlük Ajanda</title>
<link rel="stylesheet" href="/assets/css/tokens.css">
<link rel="stylesheet" href="/assets/css/temel.css">
<link rel="stylesheet" href="/assets/css/bilesenler.css">
<script src="/assets/js/uygulama.js" defer></script>
