<?php
// Etiket sayfası: o etiketli notlar (tüm dosyalardan), dosyaya göre gruplu Liste görünümünde.
// URL: etiket.php?id=<etiket> (geçersiz id → ilk etiket). Asıl iş includes/koleksiyon-sayfasi.php'dedir.
$tur = 'etiket';
$etiketId = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
require __DIR__ . '/../includes/koleksiyon-sayfasi.php';
