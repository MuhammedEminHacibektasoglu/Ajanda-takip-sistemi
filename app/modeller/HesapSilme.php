<?php
// Hesabı ve kullanıcının her şeyini siler.
//
// Sıra (MySQL 5.7 FK sırası, CLAUDE.md 12b): kullanıcının asistan şablonları ÖNCE açıkça silinir (sorular/bekleyenler CASCADE ile gider),
// sonra kullanıcı satırı silinir; notlar, listeler, eklentiler, yüklemeler, bildirimler vb. kullanıcıya bağlı CASCADE ile gider.
// Disk dosyaları (depo/yuklemeler) transaction BİTİNCE silinir: geri alınırsa satır ile dosya birbirini tutmaya devam eder.

class HesapSilme
{
    /** Son yönetici mi? (Hesabı silemez.) */
    public static function sonYoneticiMi(int $kullaniciId): bool
    {
        $s = Veritabani::baglan()->prepare("SELECT rol FROM kullanicilar WHERE id = ?");
        $s->execute([$kullaniciId]);
        if ($s->fetchColumn() !== 'yonetici') {
            return false;
        }
        return (int) Veritabani::baglan()->query("SELECT COUNT(*) FROM kullanicilar WHERE rol = 'yonetici'")->fetchColumn() <= 1;
    }

    /**
     * @return bool true: silindi; false: kullanıcı yok
     * @throws DogrulamaHatasi son yönetici silinemez (409)
     */
    public static function sil(int $kullaniciId): bool
    {
        $depoAdlari = Veritabani::islem(function () use ($kullaniciId): ?array {
            $pdo = Veritabani::baglan();
            // Yöneticileri kilitle: iki yönetici aynı anda kendini silip sistemi yöneticisiz bırakmasın
            $pdo->query("SELECT id FROM kullanicilar WHERE rol = 'yonetici' FOR UPDATE")->fetchAll();
            $s = $pdo->prepare('SELECT rol FROM kullanicilar WHERE id = ? FOR UPDATE');
            $s->execute([$kullaniciId]);
            $rol = $s->fetchColumn();
            if ($rol === false) {
                return null;
            }
            if ($rol === 'yonetici' && (int) $pdo->query("SELECT COUNT(*) FROM kullanicilar WHERE rol = 'yonetici'")->fetchColumn() <= 1) {
                throw new DogrulamaHatasi('Sistemdeki son yönetici hesabı silinemez. Önce başka bir kullanıcıya yönetici yetkisi ver.', [], 409);
            }
            $y = $pdo->prepare('SELECT depo_adi FROM yuklemeler WHERE kullanici_id = ?');
            $y->execute([$kullaniciId]);
            $adlar = $y->fetchAll(PDO::FETCH_COLUMN);

            $pdo->prepare('DELETE FROM asistan_sablonlari WHERE kullanici_id = ? AND kaynak_sablon_id IS NOT NULL')->execute([$kullaniciId]);
            $pdo->prepare('DELETE FROM asistan_sablonlari WHERE kullanici_id = ?')->execute([$kullaniciId]);
            $pdo->prepare('DELETE FROM kullanicilar WHERE id = ?')->execute([$kullaniciId]);
            return $adlar;
        });
        if ($depoAdlari === null) {
            return false;
        }
        Yukleme::dosyalariSil($depoAdlari);
        return true;
    }
}
