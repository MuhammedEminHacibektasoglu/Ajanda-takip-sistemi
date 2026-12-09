<?php
// Dosya görünümleri için ortak kural: hangi görünümler bitti ve oturumda hatırlanabilir.
// Kullananlar: includes/dosya-sayfasi.php, public/gorunum.php.
declare(strict_types=1);

/**
 * Bitmiş görünümler. Yalnızca bunlar hatırlanır ve varsayılan olabilir; yeni bir görünüm yazılırken
 * bitene kadar buraya eklenmez (henüz bitmemiş görünüm yalnızca ?gorunum ile açıkça istenirse yer tutucu gösterir).
 */
function dosyaHazirGorunumler(): array
{
    return ['liste', 'kanban', 'zaman'];
}
