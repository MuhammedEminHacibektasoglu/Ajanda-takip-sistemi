<?php
/**
 * Sayfanın açılışı: <head>, ortak stiller ve yan menü.
 * Çağıran sayfa önce $sayfa dizisini tanımlar:
 *   baslik  → sekme başlığı
 *   kimlik  → menüde hangi öğenin seçili görüneceği
 *   css     → assets/css/pages/ altındaki sayfa stilleri (uzantısız)
 *   js      → assets/js/ altındaki sayfa betikleri (uzantısız)
 */
/** @var array $sayfa */
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($sayfa['baslik']) ?> · Ajanda</title>
    <link rel="stylesheet" href="/assets/css/tokens.css">
    <link rel="stylesheet" href="/assets/css/base.css">
    <link rel="stylesheet" href="/assets/css/components.css">
    <?php foreach ($sayfa['css'] ?? [] as $css): ?>
    <link rel="stylesheet" href="/assets/css/pages/<?= e($css) ?>.css">
    <?php endforeach; ?>
</head>
<body>
<a class="atlama-baglantisi" href="#icerik">İçeriğe geç</a>
<div class="uygulama">
<?php require __DIR__ . '/menu.php'; ?>
