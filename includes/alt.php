<?php
// Sayfanın kapanışı: bildirim kutusu ve betikler.
/** @var array $sayfa */
?>
</div>

<!-- Kısa geri bildirimler ("Not eklendi" gibi) burada gösterilir -->
<div class="bildirim" id="bildirim" role="status" aria-live="polite"></div>

<script src="/assets/js/app.js" defer></script>
<?php foreach ($sayfa['js'] ?? [] as $js): ?>
<script src="/assets/js/<?= e($js) ?>.js" defer></script>
<?php endforeach; ?>
</body>
</html>
