<?php
// «entity» Įrašas (lentelės Irasas, Kategorija-irasas)
class Irasas {
    private const SU_AUTORIUMI = 'SELECT i.id_Irasas AS id_irasas, i.Pavadinimas AS pavadinimas, i.Iraso_turinys AS iraso_turinys,
        i.Paskelbimo_data AS paskelbimo_data, i.Redagavimo_data AS redagavimo_data, i.Patiktuku_skaicius AS patiktuku_skaicius,
        COALESCE(i.Komentaru_skaicius, 0) AS komentaru_skaicius, i.Perziuru_skaicius AS perziuru_skaicius,
        i.fk_Naudotojasid_Naudotojas AS fk_naudotojas, ki.fk_Kategorijaid_Kategorija AS fk_kategorija,
        n.id_Naudotojas AS id_naudotojas, n.Slapyvardis AS autorius, ps.Profilio_nuotrauka AS profilio_nuotrauka
        FROM `Irasas` i
        JOIN `Kategorija-irasas` ki ON ki.`fk_Įrašasid_Įrašas` = i.id_Irasas
        JOIN `Naudotojas` n ON n.id_Naudotojas = i.fk_Naudotojasid_Naudotojas
        LEFT JOIN `Profilio_suasmeninimai` ps ON ps.fk_Naudotojasid_Naudotojas = n.id_Naudotojas';

    public static function rasti(int $id): ?array {
        $st = db()->prepare(self::SU_AUTORIUMI . ' WHERE i.id_Irasas = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }
    public static function kategorijos(int $kategorijaId, string $rikiavimas): array {
        $order = match ($rikiavimas) {
            'likes' => 'i.Patiktuku_skaicius DESC',
            'comments' => 'komentaru_skaicius DESC',
            default => 'i.Paskelbimo_data DESC',
        };
        $st = db()->prepare(self::SU_AUTORIUMI . " WHERE ki.fk_Kategorijaid_Kategorija = ? ORDER BY $order, i.id_Irasas DESC");
        $st->execute([$kategorijaId]);
        return $st->fetchAll();
    }
    public static function sukurti(int $kategorijaId, int $naudotojasId, string $pavadinimas, string $turinys): int {
        db()->prepare('INSERT INTO `Irasas` (Pavadinimas, Iraso_turinys, Paskelbimo_data, Patiktuku_skaicius, Komentaru_skaicius, Perziuru_skaicius, fk_Naudotojasid_Naudotojas) VALUES (?, ?, ?, 0, 0, 0, ?)')
            ->execute([$pavadinimas, $turinys, today(), $naudotojasId]);
        $id = (int)db()->lastInsertId();
        db()->prepare('INSERT INTO `Kategorija-irasas` (`fk_Įrašasid_Įrašas`, fk_Kategorijaid_Kategorija) VALUES (?, ?)')->execute([$id, $kategorijaId]);
        return $id;
    }
    public static function atnaujinti(int $id, string $pavadinimas, string $turinys): void {
        db()->prepare('UPDATE `Irasas` SET Pavadinimas = ?, Iraso_turinys = ?, Redagavimo_data = ? WHERE id_Irasas = ?')
            ->execute([$pavadinimas, $turinys, today(), $id]);
    }
    /** Peržiūrėti įrašą: padidinamas peržiūrų skaičius. */
    public static function pazymetiPerskaityta(int $id): void {
        db()->prepare('UPDATE `Irasas` SET Perziuru_skaicius = Perziuru_skaicius + 1 WHERE id_Irasas = ?')->execute([$id]);
    }
    public static function perskaiciuotiKomentarus(int $id): void {
        db()->prepare('UPDATE `Irasas` SET Komentaru_skaicius = (SELECT COUNT(*) FROM `Komentaras` WHERE `fk_Įrašasid_Įrašas` = ?) WHERE id_Irasas = ?')->execute([$id, $id]);
    }
    public static function salinti(int $id): void {
        db()->prepare('DELETE FROM `Kategorija-irasas` WHERE `fk_Įrašasid_Įrašas` = ?')->execute([$id]);
        db()->prepare('DELETE FROM `Irasas` WHERE id_Irasas = ?')->execute([$id]);
    }
    public static function keistiPatiktukuSkaiciu(int $id, int $pokytis): void {
        db()->prepare('UPDATE `Irasas` SET Patiktuku_skaicius = GREATEST(0, Patiktuku_skaicius + ?) WHERE id_Irasas = ?')->execute([$pokytis, $id]);
    }
}
