<?php
// Dosya sayfası: dosya.php?id=<dosya>&gorunum=liste|kanban|zaman. Asıl iş includes/dosya-sayfasi.php'dedir.
// dosya.php?yeni=1: dosya oluşturma (YER TUTUCU, sonraki adımlarda).
require_once __DIR__ . '/../includes/yardimcilar.php';

if (($_GET['yeni'] ?? '') === '1') {
    $baslik    = 'Dosya ekle';
    $altBaslik = 'Yeni dosya: ad, renk ve ikon seçilecek.';
    $mesaj     = 'Dosya oluşturma sonraki adımlarda gelecek. Yeni dosya tek bir "Genel" bölümüyle başlayacak.';
    $sayfa     = ['baslik' => $baslik, 'kimlik' => 'dosya', 'dosya' => '', 'css' => [], 'js' => []];
    require __DIR__ . '/../includes/head.php';
    require __DIR__ . '/../includes/bilesenler/yakinda.php';
    require __DIR__ . '/../includes/alt.php';
    return;
}

$dosyaId = is_string($_GET['id'] ?? null) ? $_GET['id'] : 'notlar';
require __DIR__ . '/../includes/dosya-sayfasi.php';
