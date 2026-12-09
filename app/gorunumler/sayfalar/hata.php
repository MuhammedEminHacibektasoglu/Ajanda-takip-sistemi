<?php // Hata sayfası. Beklenen: $baslik, $mesaj, $kod ?>
<h1 class="sayfa-baslik"><?= e($baslik) ?></h1>
<p><?= e($mesaj) ?></p>
<p class="soluk">Hata kodu: <?= (int) $kod ?></p>
<p><a class="dugme dugme--birincil" href="/">Ana sayfaya dön</a></p>
