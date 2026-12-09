# lib/

Tek dış kütüphane **PHPMailer**'dır (`lib/PHPMailer/`, sürüm `lib/PHPMailer/VERSION` dosyasında).

Yalnızca `src/` ve `LICENSE` depoya alınır (resmi GitHub sürümünden). Güncellemek için yeni sürümün `src/` dizinini
aynı yere kopyalayıp `VERSION` dosyasını değiştirin. Composer kullanılmaz; sınıflar `public/index.php` içindeki
otomatik yükleyiciyle (`PHPMailer\PHPMailer\` ad alanı) yüklenir. Hostinge FTP ile yüklenir.
