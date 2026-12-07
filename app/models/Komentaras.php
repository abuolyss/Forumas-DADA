<?php
// «entity» Komentaras
class Komentaras {
    public static function irasoKomentarai(int $irasasId): array {
        $st = db()->prepare('SELECT c.*, n.id_naudotojas, n.slapyvardis AS autorius, ps.profilio_nuotrauka
            FROM komentaras c JOIN naudotojas n ON n.id_naudotojas = c.fk_naudotojas
            LEFT JOIN profilio_suasmeninimai ps ON ps.fk_naudotojas = n.id_naudotojas
            WHERE c.fk_irasas = ? ORDER BY c.ikelimo_data, c.id_komentaras');
        $st->execute([$irasasId]);
        return $st->fetchAll();
    }
    public static function sukurti(int $irasasId, int $naudotojasId, string $turinys): int {
        db()->prepare('INSERT INTO komentaras (komentaro_turinys, ikelimo_data, patiktuku_skaicius, fk_irasas, fk_naudotojas) VALUES (?, ?, 0, ?, ?)')
            ->execute([$turinys, today(), $irasasId, $naudotojasId]);
        return (int)db()->lastInsertId();
    }
    public static function salintiIrasoKomentarus(int $irasasId): void {
        db()->prepare('DELETE FROM komentaras WHERE fk_irasas = ?')->execute([$irasasId]);
    }
    public static function rasti(int $id): ?array {
        $st = db()->prepare('SELECT * FROM komentaras WHERE id_komentaras = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }
    public static function atnaujinti(int $id, string $turinys): void {
        db()->prepare('UPDATE komentaras SET komentaro_turinys = ? WHERE id_komentaras = ?')->execute([$turinys, $id]);
    }
    public static function salinti(int $id): void {
        db()->prepare('DELETE FROM komentaras WHERE id_komentaras = ?')->execute([$id]);
    }
    public static function keistiPatiktukuSkaiciu(int $id, int $pokytis): void {
        db()->prepare('UPDATE komentaras SET patiktuku_skaicius = GREATEST(0, patiktuku_skaicius + ?) WHERE id_komentaras = ?')->execute([$pokytis, $id]);
    }
}
