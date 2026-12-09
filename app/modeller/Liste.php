<?php
// Liste modeli. Şimdilik yalnızca kayıtta gereken kısım (Aşama 4'te genişler).

class Liste
{
    /**
     * Yeni kullanıcının silinemez "Notlar" listesini ve tek "Genel" bölümünü açar.
     * Çağıran, kendi transaction'ının içinde kullanır.
     */
    public static function sistemListesiKur(int $kullaniciId): int
    {
        $pdo = Veritabani::baglan();
        $pdo->prepare('INSERT INTO listeler (kullanici_id, ad, renk, ikon, sistem, sira) VALUES (?, ?, ?, ?, 1, 0)')
            ->execute([$kullaniciId, 'Notlar', 'adacayi', 'notlar']);
        $listeId = (int) $pdo->lastInsertId();
        $pdo->prepare('INSERT INTO bolumler (kullanici_id, liste_id, ad, sira) VALUES (?, ?, ?, 0)')
            ->execute([$kullaniciId, $listeId, 'Genel']);
        return $listeId;
    }
}
