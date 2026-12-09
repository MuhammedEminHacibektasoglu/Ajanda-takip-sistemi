<?php
// Sahte örnek etiketler. Düz (iç içe yok): id, ad, renk.
// Renk tek başına anlam taşımaz; etiketin adı her zaman yazılır.
// renk anahtarı = tokens.css'teki --klasor-<anahtar> (dosya renkleriyle aynı palet).
// Bir notun birden çok etiketi olabilir (notlar.php içindeki 'etiketler' = id dizisi).

return [
    ['id' => 'ders',     'ad' => 'Ders',     'renk' => 'mavi'],
    ['id' => 'toplanti', 'ad' => 'Toplantı', 'renk' => 'gul'],
    ['id' => 'yemek',    'ad' => 'Yemek',    'renk' => 'hardal'],
    ['id' => 'oyun',     'ad' => 'Oyun',     'renk' => 'zeytin'],
    ['id' => 'saglik',   'ad' => 'Sağlık',   'renk' => 'adacayi'],
    ['id' => 'seyahat',  'ad' => 'Seyahat',  'renk' => 'kraft'],
];
