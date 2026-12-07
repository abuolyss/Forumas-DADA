<?php
// «entity» Įrašas
class Irasas {
    private const SU_AUTORIUMI = 'SELECT i.*, n.id_naudotojas, n.slapyvardis AS autorius, ps.profilio_nuotrauka,
        (SELECT COUNT(*) FROM komentaras c WHERE c.fk_irasas = i.id_irasas) AS komentaru_skaicius
        FROM irasas i JOIN naudotojas n ON n.id_naudotojas = i.fk_naudotojas
        LEFT JOIN profilio_suasmeninimai ps ON ps.fk_naudotojas = n.id_naudotojas';

    public static function rasti(int $id): ?array {
        $st = db()->prepare(self::SU_AUTORIUMI . ' WHERE i.id_irasas = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }
    public static function kategorijos(int $kategorijaId, string $rikiavimas): array {
        $order = match ($rikiavimas) {
            'likes' => 'i.patiktuku_skaicius DESC',
            'comments' => 'komentaru_skaicius DESC',
            default => 'i.paskelbimo_data DESC',
        };
        $st = db()->prepare(self::SU_AUTORIUMI . " WHERE i.fk_kategorija = ? ORDER BY $order, i.id_irasas DESC");
        $st->execute([$kategorijaId]);
        return $st->fetchAll();
    }
    public static function sukurti(int $kategorijaId, int $naudotojasId, string $pavadinimas, string $turinys): int {
        $st = db()->prepare('INSERT INTO irasas (pavadinimas, iraso_turinys, ikelimo_data, paskelbimo_data, patiktuku_skaicius, fk_kategorija, fk_naudotojas) VALUES (?, ?, ?, ?, 0, ?, ?)');
        $st->execute([$pavadinimas, $turinys, today(), today(), $kategorijaId, $naudotojasId]);
        return (int)db()->lastInsertId();
    }
    public static function atnaujinti(int $id, string $pavadinimas, string $turinys): void {
        db()->prepare('UPDATE irasas SET pavadinimas = ?, iraso_turinys = ?, redagavimo_data = ? WHERE id_irasas = ?')
            ->execute([$pavadinimas, $turinys, today(), $id]);
    }
    public static function pazymetiPerskaityta(int $id): void {
        db()->prepare('UPDATE irasas SET paskutini_karta_skaitytas = ? WHERE id_irasas = ?')->execute([today(), $id]);
    }
    public static function salinti(int $id): void {
        db()->prepare('DELETE FROM irasas WHERE id_irasas = ?')->execute([$id]);
    }
    public static function keistiPatiktukuSkaiciu(int $id, int $pokytis): void {
        db()->prepare('UPDATE irasas SET patiktuku_skaicius = GREATEST(0, patiktuku_skaicius + ?) WHERE id_irasas = ?')->execute([$pokytis, $id]);
    }
}
