<?php
// Yardım. Dosya sınırları Yukleme modeliyle (ve eklentiler.js DOSYA_YARDIM ile) aynı tutulur.
$bolumler = [
    'Görevler' => [
        'Görev kısa bir başlıktır. Görevler sayfasındaki "Görev ekle" satırına yazıp Enter\'a bas ya da "Yeni görev" düğmesini kullan.',
        'Listeler konuları ayırır (Okul, Ev). Her liste bölümlere ayrılabilir; Kanban görünümünde her bölüm bir sütundur.',
        'Bir göreve tıklayınca ayrıntıları açılır. Değişiklikler kendiliğinden kaydedilir.',
        'Bayrak düğmesiyle göreve düşük, orta ya da yüksek önem ver. Orta ve yüksek önemliler, tarihleri uzak olsa da Gelen Kutusu\'nda görünür.',
        'Çöpe atılan görev Çöp kutusundan geri alınabilir. Oradan kalıcı silinen görev geri gelmez.',
    ],
    'Eklentiler' => [
        'Başlık dışındaki her şey eklentidir: zaman, açıklama, para, adres, dosya. Görevin içindeki "Eklenti ekle" ile eklenir.',
        'Zaman eklentisinde saati boş bırakırsan görev tüm gün sayılır. Bitiş eklersen takvimde o süreye yayılır.',
        'Ders, toplantı, randevu için Zaman içindeki "Bu bir etkinlik" kutusunu işaretle. Aynı saate başka bir görev koyarsan uyarılırsın; etkinlik bitince kendiliğinden tamamlanır.',
        'Sayı takip etmek istersen (okunan sayfa, km) Ayarlar › Eklentiler\'den kendi türünü oluştur. Toplamlarını İstatistik gösterir.',
    ],
    'Tekrarlanan görevler' => [
        'Göreve zaman ekleyince altında "Tekrar" seçimi çıkar: her gün, her hafta, iki haftada bir ya da her ay.',
        'Son tarih seçersen o güne kadarki görevlerin hepsi baştan oluşur (en çok ' . Tekrar::EN_COK . ' açık görev). Dönemi belli dersler için uygundur. Listede yalnızca en yakını görünür, ötekiler "+13 tekrar" gibi bir düğmenin altındadır. Görevi açıp Zaman\'dan tekrarı uzatabilirsin.',
        'Son tarihi boş bırakırsan tekrar süresizdir: görevi tamamlayınca sıradaki oluşur. Geç tamamlarsan kaçan günler birikmez. "Tekrarı değiştir" ve "Tekrarı bitir" düğmeleri görevin Zaman kutusundadır.',
        'Birini değiştirmek ya da ertelemek ötekilerin gününü değiştirmez. Dosyalar tekrarlara kopyalanmaz.',
        'Çöpe atarken yalnızca o görevi mi atacağın yoksa sonrakileri de atacağın ya da tekrarı bitireceğin sorulur.',
    ],
    'Gelen Kutusu ve bildirimler' => [
        'Gelen Kutusu geciken, bugünkü ve yaklaşan görevleri gün gün gösterir. Uzun süredir gecikenler ve tarihsizler, başlığına basınca açılan gruplardadır. Saat simgesiyle görevi ileri bir güne erteleyebilirsin.',
        'Hatırlatma için görevi aç ve zil düğmesinden ne kadar önce haber verileceğini seç. Görevin zamanı olmalıdır.',
        'E-posta özetinin sıklığı ve saati Ayarlar › Bildirimler\'dedir.',
    ],
    'Takvim ve Zaman çizelgesi' => [
        'Takvimde boş bir güne ya da saate tıklayınca görev o tarihe eklenir.',
        'Zaman çizelgesi, tarihi olan görevleri günlere yayılan çubuklar olarak gösterir. İki sayfada da listeleri işaretleyerek süzebilirsin.',
    ],
    'Şablonlar' => [
        'Görev şablonu soruları sırayla sorar, cevaplarından bir görev oluşturur. Hazır şablonu kopyalayıp değiştirebilir ya da kendin yapabilirsin.',
        'Takip sorusu, seçtiğin gün ve saatte Gelen Kutusu\'na düşer. Uyku ya da harcama gibi düzenli kayıtlar için uygundur. Cevabın tamamlanmış olarak kaydedilir.',
    ],
    'Arama' => [
        'Ara, görev başlıklarında ve metin eklentilerinde arar. Liste, etiket ve tarihle daraltabilirsin. Çöpteki görevler aranmaz.',
    ],
];
?>
<div class="metin">
    <h1 class="sayfa-baslik">Yardım</h1>
    <?php foreach ($bolumler as $baslik => $maddeler): ?>
        <h2><?= e($baslik) ?></h2>
        <ul>
            <?php foreach ($maddeler as $madde): ?><li><?= e($madde) ?></li><?php endforeach; ?>
        </ul>
    <?php endforeach; ?>
    <h2>Dosya eklentisi</h2>
    <p>İzin verilen dosyalar: pdf, txt, md, png, jpg, jpeg, webp, docx · en çok <?= (int) (Yukleme::EN_COK_BAYT / 1024 / 1024) ?> MB.</p>
</div>
