<?php
// Yardım: şimdilik şablon. Dosya sınırları Yukleme modeliyle (ve eklentiler.js DOSYA_YARDIM ile) aynı tutulur.
?>
<div class="metin">
    <h1 class="sayfa-baslik">Yardım</h1>
    <p>Günlük Ajanda'yı kullanırken işine yarayacak kısa bilgiler burada toplanır.</p>
    <?php foreach (['Görevler', 'Eklentiler', 'Takvim', 'Asistan'] as $bolum): ?>
        <h2><?= e($bolum) ?></h2>
        <p class="soluk">Yakında.</p>
    <?php endforeach; ?>
    <h2>Dosya eklentisi</h2>
    <p>İzin verilen dosyalar: pdf, txt, md, png, jpg, jpeg, webp, docx · en çok <?= (int) (Yukleme::EN_COK_BAYT / 1024 / 1024) ?> MB.</p>
</div>
