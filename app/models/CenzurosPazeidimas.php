<?php
// «entity» Cenzūros pažeidimas
class CenzurosPazeidimas {
    public static function sukurti(int $komentarasId, int $zodisId, string $rastasZodis): void {
        db()->prepare('INSERT INTO cenzuros_pazeidimas (rastas_zodis, pazeidimo_data, fk_komentaras, fk_necenzurinis_zodis) VALUES (?, ?, ?, ?)')
            ->execute([mb_substr($rastasZodis, 0, 100), today(), $komentarasId, $zodisId]);
    }
    public static function salintiIrasoKomentaruPazeidimus(int $irasasId): void {
        db()->prepare('DELETE p FROM cenzuros_pazeidimas p JOIN komentaras c ON c.id_komentaras = p.fk_komentaras WHERE c.fk_irasas = ?')->execute([$irasasId]);
    }
    public static function salintiKomentaroPazeidimus(int $komentarasId): void {
        db()->prepare('DELETE FROM cenzuros_pazeidimas WHERE fk_komentaras = ?')->execute([$komentarasId]);
    }
}
