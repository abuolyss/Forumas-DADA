<?php
// «entity» Cenzūros pažeidimas
class CenzurosPazeidimas {
    public static function sukurti(int $komentarasId, int $zodisId, string $rastaForma, int $pozicija): void {
        db()->prepare('INSERT INTO `Cenzuros_pazeidimas` (Aptikimo_data, Rasta_forma, Pozicija_tekste, fk_Komentarasid_Komentaras, fk_Necenzurinis_zodisid_Necenzurinis_zodis) VALUES (?, ?, ?, ?, ?)')
            ->execute([today(), mb_substr($rastaForma, 0, 255), $pozicija, $komentarasId, $zodisId]);
    }
    public static function salintiIrasoKomentaruPazeidimus(int $irasasId): void {
        db()->prepare('DELETE p FROM `Cenzuros_pazeidimas` p JOIN `Komentaras` c ON c.id_Komentaras = p.fk_Komentarasid_Komentaras WHERE c.`fk_Įrašasid_Įrašas` = ?')->execute([$irasasId]);
    }
    public static function salintiKomentaroPazeidimus(int $komentarasId): void {
        db()->prepare('DELETE FROM `Cenzuros_pazeidimas` WHERE fk_Komentarasid_Komentaras = ?')->execute([$komentarasId]);
    }
}
