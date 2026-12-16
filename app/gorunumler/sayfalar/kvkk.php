<?php // Beklenen: $sorumlu, $iletisim, $guncelleme ?>
<article class="metin">
    <h1 class="sayfa-baslik">KVKK aydınlatma metni</h1>
    <p class="uyari">Bu metin bir ders projesi için hazırlanmış örnektir; hukuki danışmanlık değildir.</p>
    <p class="soluk">Son güncelleme: <?= e($guncelleme) ?></p>

    <p>Bu metin, 6698 sayılı Kişisel Verilerin Korunması Kanunu'nun ("KVKK") 10. maddesi uyarınca, Günlük Ajanda uygulaması kapsamında kişisel verilerinizin nasıl işlendiği hakkında sizi bilgilendirmek için hazırlanmıştır.</p>

    <h2>1. Veri sorumlusu</h2>
    <p>Veri sorumlusu, Hizmeti ders projesi kapsamında işleten <?= e($sorumlu) ?>'dır. İletişim: <?= e($iletisim) ?></p>
    <p>Hizmet bir üniversite ders projesidir; gerçek ya da ticari bir hizmet değildir. Verilerinizi korumak için makul teknik ve idari önlemler alınmaya çalışılır; ancak verilerinizin gizliliği ve güvenliği garanti edilmez. Bu nedenle Hizmete hassas, kişisel ya da önemli bilgi girmemenizi rica ederiz. Ayrıntılar için <a href="/kullanim-sartlari">kullanım şartlarına</a> bakınız.</p>

    <h2>2. İşlenen kişisel veriler</h2>
    <table>
        <thead><tr><th>Veri</th><th>Açıklama</th></tr></thead>
        <tbody>
            <tr><td>Kimlik ve iletişim</td><td>E-posta adresi, (isteğe bağlı) ad</td></tr>
            <tr><td>Hesap güvenliği</td><td>Şifrenin tek yönlü özeti (şifrenin kendisi saklanmaz), e-posta doğrulama ve şifre sıfırlama jetonlarının özetleri</td></tr>
            <tr><td>İçerik</td><td>Oluşturduğunuz görevler, listeler, eklentiler (tarih, konum, açıklama, tutar vb.), hatırlatıcılar ve yüklediğiniz dosyalar</td></tr>
            <tr><td>İşlem güvenliği</td><td>IP adresi, giriş denemeleri ve zamanları, son giriş zamanı, hata ve e-posta günlükleri</td></tr>
            <tr><td>Tercihler</td><td>Bildirim ve saat dilimi ayarları</td></tr>
        </tbody>
    </table>
    <p>Görevlerinize özel nitelikli kişisel veri (ör. sağlık bilgisi) yazmamanızı öneririz; böyle bir içeriği yazmanız sizin tercihinizdir.</p>

    <h2>3. İşleme amaçları</h2>
    <ul>
        <li>Hesabınızı oluşturmak, kimliğinizi doğrulamak ve Hizmeti sunmak;</li>
        <li>Görevlerinizi saklamak, listelemek, takvimde ve gelen kutusunda göstermek;</li>
        <li>Hatırlatıcı, bildirim ve e-posta özetleri göndermek;</li>
        <li>Hesap ve bilgi güvenliğini sağlamak, kötüye kullanımı ve yetkisiz erişimi önlemek;</li>
        <li>Hukuki yükümlülükleri yerine getirmek.</li>
    </ul>

    <h2>4. Hukuki sebepler</h2>
    <ul>
        <li>KVKK m.5/2-c: Hizmet sözleşmesinin (kullanım şartları) kurulması ve ifası için gerekli olması;</li>
        <li>KVKK m.5/2-f: Hesap ve sistem güvenliğinin sağlanması yönünde veri sorumlusunun meşru menfaati;</li>
        <li>KVKK m.5/2-ç: Hukuki yükümlülüğün yerine getirilmesi;</li>
        <li>KVKK m.5/1: Tarayıcı bildirimi gibi isteğe bağlı özelliklerde açık rızanız.</li>
    </ul>

    <h2>5. Toplama yöntemi</h2>
    <p>Verileriniz, kayıt ve kullanım sırasında formlar aracılığıyla sizden, IP adresi ve giriş kayıtları gibi teknik veriler ise Hizmetin çalışması sırasında otomatik yollarla toplanır.</p>

    <h2>6. Aktarım</h2>
    <p>Verileriniz satılmaz ve reklam amacıyla paylaşılmaz. Hizmetin çalışması için; barındırma (hosting) hizmeti sağlayıcısına ve e-posta gönderim (SMTP) hizmeti sağlayıcısına, bu hizmetlerin gerektirdiği ölçüde aktarılabilir. Bu sağlayıcıların sunucuları yurt dışında olabilir; bu durumda aktarım KVKK m.9 hükümlerine uygun yapılır. Yetkili kamu kurumlarının yasal talepleri saklıdır.</p>
    <p>Kayıt ve şifre sıfırlama formlarında robotları ayırt etmek için (yapılandırılmışsa) Google LLC'nin (ABD) reCAPTCHA hizmeti kullanılır. Bu hizmet; IP adresinizi, tarayıcı ve cihaz bilgilerinizi ve çerezleri botları tespit etmek amacıyla işler. Bu, verilerinizin yurt dışına (ABD) aktarılması anlamına gelir; veriler Google tarafından kendi <a href="https://policies.google.com/privacy" target="_blank" rel="noopener">Gizlilik Politikası</a> ve <a href="https://policies.google.com/terms" target="_blank" rel="noopener">Hizmet Şartları</a> uyarınca işlenir ve bu işleme üzerinde İşletmecinin denetimi yoktur. Bunu istemiyorsanız bu formları kullanmayabilirsiniz.</p>

    <h2>7. Saklama süresi</h2>
    <ul>
        <li>Hesap ve içerik verileri, hesabınız silinene kadar saklanır; hesabı sildiğinizde bu veriler de silinir.</li>
        <li>Giriş denemesi kayıtları kısa süre (hız sınırı için) saklanır ve düzenli temizlenir.</li>
        <li>Yönetici işlemlerine ait denetim kayıtları, silinen hesabın e-posta adresiyle birlikte 1 yıl saklanır.</li>
        <li>Güvenlik ve hata günlükleri makul bir süre saklanır, ardından silinir.</li>
        <li>E-posta adresi 7 gün içinde doğrulanmayan hesaplar, içeriğiyle birlikte otomatik olarak silinir.</li>
        <li>E-posta doğrulama ve şifre sıfırlama jetonları süresi dolunca geçersiz olur ve temizlenir.</li>
    </ul>

    <h2>8. Çerezler</h2>
    <p>Hizmet yalnızca oturumunuzu yürütmek ve güvenliği sağlamak için gerekli bir oturum çerezi kullanır. Reklam veya izleme çerezi kullanılmaz. Kayıt ve şifre sıfırlama formlarında reCAPTCHA etkinse Google, bu formlarda kendi çerezlerini ve tarayıcı verilerini işleyebilir (6. bölüme bakınız).</p>

    <h2>9. Haklarınız (KVKK m.11)</h2>
    <p>Veri sorumlusuna başvurarak şunları talep edebilirsiniz:</p>
    <ul>
        <li>Kişisel verilerinizin işlenip işlenmediğini öğrenme;</li>
        <li>İşlenmişse buna ilişkin bilgi talep etme;</li>
        <li>İşlenme amacını ve amacına uygun kullanılıp kullanılmadığını öğrenme;</li>
        <li>Yurt içinde veya yurt dışında aktarıldığı üçüncü kişileri bilme;</li>
        <li>Eksik veya yanlış işlenmişse düzeltilmesini isteme;</li>
        <li>KVKK'da öngörülen şartlar çerçevesinde silinmesini veya yok edilmesini isteme ve bunun aktarıldığı üçüncü kişilere bildirilmesini isteme;</li>
        <li>İşlenen verilerin münhasıran otomatik sistemlerle analiz edilmesi suretiyle aleyhinize bir sonucun ortaya çıkmasına itiraz etme;</li>
        <li>Kanuna aykırı işleme nedeniyle zarara uğramanız hâlinde zararın giderilmesini talep etme.</li>
    </ul>

    <h2>10. Başvuru yöntemi</h2>
    <p>Taleplerinizi yazılı olarak ya da kayıtlı e-posta adresinizle <?= e($iletisim) ?> adresine iletebilirsiniz. Başvurular, talebin niteliğine göre en geç otuz gün içinde ücretsiz olarak sonuçlandırılır. Başvurunuzun yanıtından memnun kalmazsanız Kişisel Verileri Koruma Kurulu'na şikâyette bulunma hakkınız saklıdır.</p>
</article>
