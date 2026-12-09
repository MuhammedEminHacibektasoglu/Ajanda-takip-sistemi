<?php
// Alana bağlanmayan, formun geneline ait hata. Beklenen: $formHatasi (boşsa hiçbir şey basılmaz)
if (!empty($formHatasi)): ?>
    <p class="bildirim bildirim--hata" id="form-hata" role="alert" tabindex="-1" data-form-hata><?= e($formHatasi) ?></p>
<?php endif;
