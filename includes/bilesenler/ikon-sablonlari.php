<?php
// JavaScript'in ekrana sonradan çizdiği öğeler için ikon şablonları.
// JS, <template id="ikon-..."> içeriğini kopyalayarak aynı SVG'leri kullanır.

foreach (['sure', 'para', 'metin', 'sayi', 'soru', 'kapat', 'onay', 'saat', 'zil'] as $ikonAdi): ?>
<template id="ikon-<?= $ikonAdi ?>"><?= ikon($ikonAdi, in_array($ikonAdi, ['soru'], true) ? 18 : 14) ?></template>
<?php endforeach;
