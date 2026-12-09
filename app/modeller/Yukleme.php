<?php
// Yüklenen dosyalar (dosya tipi eklentiler). Dosya depo/yuklemeler/<rastgele ad> altındadır, web kökünün dışında;
// yalnızca /dosya/{id} yoluyla, sahibine sunulur.

class Yukleme
{
    public const EN_COK_BAYT = 5 * 1024 * 1024;
    // uzantı => [kaydedilecek MIME, finfo'nun verebileceği MIME'lar]. İçerik uzantıyla uyuşmalı (sahte uzantı reddedilir).
    private const IZINLI = [
        'pdf'  => ['application/pdf', ['application/pdf']],
        'png'  => ['image/png', ['image/png']],
        'jpg'  => ['image/jpeg', ['image/jpeg']],
        'jpeg' => ['image/jpeg', ['image/jpeg']],
        'webp' => ['image/webp', ['image/webp']],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                   ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip']],
        'txt'  => ['text/plain', ['text/plain']],
    ];

    /** Depo dizini (yoksa açılır). */
    public static function dizin(): string
    {
        $dizin = __DIR__ . '/../../depo/yuklemeler';
        if (!is_dir($dizin)) {
            @mkdir($dizin, 0750, true);
        }
        return $dizin;
    }

    /**
     * $_FILES girdisini doğrulayıp depoya kaydeder; henüz hiçbir eklentiye bağlı değildir.
     * @param array|null $dosya $_FILES['dosya']
     * @return array API nesnesi {id, ad, boyut, mime, adres}
     */
    public static function kaydet(int $kullaniciId, ?array $dosya): array
    {
        $hata = $dosya['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($hata === UPLOAD_ERR_INI_SIZE || $hata === UPLOAD_ERR_FORM_SIZE) {
            throw new DogrulamaHatasi('Dosya en çok 5 MB olabilir.', [], 413);
        }
        if ($dosya === null || $hata !== UPLOAD_ERR_OK || !is_string($dosya['tmp_name'] ?? null)
            || !is_uploaded_file($dosya['tmp_name'])) {
            throw new DogrulamaHatasi('Dosya alınamadı. Lütfen tekrar deneyin.');
        }
        $boyut = (int) filesize($dosya['tmp_name']);
        if ($boyut === 0) {
            throw new DogrulamaHatasi('Dosya boş.');
        }
        if ($boyut > self::EN_COK_BAYT) {
            throw new DogrulamaHatasi('Dosya en çok 5 MB olabilir.', [], 413);
        }

        // Görünen ad: yol ve denetim karakterleri atılır, en çok 200 karakter
        $ad = basename(str_replace('\\', '/', (string) $dosya['name']));
        $ad = trim((string) preg_replace('/\p{C}+/u', '', $ad));
        $uzanti = strtolower(pathinfo($ad, PATHINFO_EXTENSION));
        if ($ad === '' || !isset(self::IZINLI[$uzanti])) {
            throw new DogrulamaHatasi('Bu dosya türü kabul edilmiyor. İzin verilenler: pdf, png, jpg, webp, docx, txt.');
        }
        if (mb_strlen($ad) > 200) {
            $ad = mb_substr(pathinfo($ad, PATHINFO_FILENAME), 0, 190) . '.' . $uzanti;
        }

        // İçerik gerçekten uzantıdaki türde mi? İstemcinin bildirdiği tür dikkate alınmaz.
        [$kayitliMime, $gecerliMimeler] = self::IZINLI[$uzanti];
        $gercek = (new finfo(FILEINFO_MIME_TYPE))->file($dosya['tmp_name']);
        if (!in_array($gercek, $gecerliMimeler, true)) {
            throw new DogrulamaHatasi('Dosyanın içeriği uzantısıyla uyuşmuyor.');
        }
        // docx bir zip dosyasıdır (eski finfo sürümleri "application/zip" der): Word belgesi olduğuna içindeki ana parçadan bakılır
        if ($uzanti === 'docx' && $gercek === 'application/zip'
            && !str_contains((string) file_get_contents($dosya['tmp_name']), 'word/document.xml')) {
            throw new DogrulamaHatasi('Dosyanın içeriği uzantısıyla uyuşmuyor.');
        }

        $depoAdi = bin2hex(random_bytes(16)); // uzantısız: depoda hiçbir dosya çalıştırılamaz
        if (!move_uploaded_file($dosya['tmp_name'], self::dizin() . '/' . $depoAdi)) {
            throw new RuntimeException('Yüklenen dosya depoya taşınamadı.');
        }
        $pdo = Veritabani::baglan();
        $pdo->prepare('INSERT INTO yuklemeler (kullanici_id, orijinal_ad, depo_adi, mime, boyut) VALUES (?, ?, ?, ?, ?)')
            ->execute([$kullaniciId, $ad, $depoAdi, $kayitliMime, $boyut]);
        return self::nesne(['yukleme_id' => (int) $pdo->lastInsertId(), 'orijinal_ad' => $ad, 'boyut' => $boyut, 'mime' => $kayitliMime]);
    }

    public static function nesne(array $satir): array
    {
        return [
            'id' => (int) $satir['yukleme_id'], 'ad' => $satir['orijinal_ad'], 'boyut' => (int) $satir['boyut'],
            'mime' => $satir['mime'], 'adres' => '/dosya/' . (int) $satir['yukleme_id'],
        ];
    }

    /** Dosyanın kendisi kullanıcıya aitse satırı verir. */
    public static function bul(int $id, int $kullaniciId): ?array
    {
        $s = Veritabani::baglan()->prepare('SELECT * FROM yuklemeler WHERE id = ? AND kullanici_id = ?');
        $s->execute([$id, $kullaniciId]);
        return $s->fetch() ?: null;
    }

    /** Henüz hiçbir eklentiye bağlanmamış yüklemeyi (vazgeçilen dosya) siler. Bağlıysa dokunmaz. */
    public static function baglanmamisiSil(int $id, int $kullaniciId): bool
    {
        $s = Veritabani::baglan()->prepare(
            'SELECT depo_adi FROM yuklemeler WHERE id = ? AND kullanici_id = ? AND not_eklentisi_id IS NULL'
        );
        $s->execute([$id, $kullaniciId]);
        $depoAdi = $s->fetchColumn();
        if ($depoAdi === false) {
            return false;
        }
        Veritabani::baglan()->prepare('DELETE FROM yuklemeler WHERE id = ?')->execute([$id]);
        self::dosyalariSil([$depoAdi]);
        return true;
    }

    /**
     * Eklentilere bağlı yükleme satırlarını siler ve depo adlarını verir. Eklentiyi silmeden ÖNCE çağrılır
     * (eklenti silinince bağ NULL'a döner ve dosya sahipsiz kalırdı). Dosyalar transaction BİTİNCE
     * dosyalariSil() ile kaldırılır: geri alınırsa satır ile dosya birbirini tutmaya devam eder.
     * @param int[] $eklentiIdleri
     * @return string[]
     */
    public static function eklentilerinSatirlariniSil(array $eklentiIdleri): array
    {
        if (!$eklentiIdleri) {
            return [];
        }
        $pdo = Veritabani::baglan();
        $yer = implode(',', array_fill(0, count($eklentiIdleri), '?')); // yalnızca '?' sayısı üretilir
        $s = $pdo->prepare("SELECT depo_adi FROM yuklemeler WHERE not_eklentisi_id IN ($yer)");
        $s->execute(array_values($eklentiIdleri));
        $adlar = $s->fetchAll(PDO::FETCH_COLUMN);
        $pdo->prepare("DELETE FROM yuklemeler WHERE not_eklentisi_id IN ($yer)")->execute(array_values($eklentiIdleri));
        return $adlar;
    }

    /** @param string[] $depoAdlari */
    public static function dosyalariSil(array $depoAdlari): void
    {
        foreach ($depoAdlari as $ad) {
            // Depo adı 32 onaltılık karakterdir; yol parçası taşıyamaz
            if (preg_match('/^[0-9a-f]{32}$/', (string) $ad)) {
                @unlink(self::dizin() . '/' . $ad);
            }
        }
    }
}
