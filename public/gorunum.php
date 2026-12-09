<?php
// Görünüm hatırlama ucu: dosya sayfası görünümü sayfayı yenilemeden değiştirince buraya POST eder
// (navigator.sendBeacon). Dosya son seçilen görünümü hatırlar; şimdilik PHP oturumunda, veritabanı gelince
// dosya kaydında tutulacak. Yanıt gövdesiz 204'tür.
declare(strict_types=1);

require_once __DIR__ . '/../includes/dosya-gorunum.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

$dosyaVeri = require __DIR__ . '/../includes/veri/dosyalar.php';
$dosyalar  = array_column($dosyaVeri['dosyalar'], null, 'id');
$id        = $_POST['id'] ?? null;
$gorunum   = $_POST['gorunum'] ?? null;

// Yalnızca bilinen dosya ve bitmiş görünüm kaydedilir
if (is_string($id) && isset($dosyalar[$id]) && is_string($gorunum) && in_array($gorunum, dosyaHazirGorunumler(), true)) {
    session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
    $_SESSION['gorunum'][$id] = $gorunum;
    session_write_close();
    http_response_code(204);
} else {
    http_response_code(400);
}
