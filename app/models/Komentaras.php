<?php
// «entity» Komentaras
class Komentaras {
    private const LAUKAI = 'c.id_Komentaras AS id_komentaras, c.Komentaro_turinys AS komentaro_turinys, c.Ikelimo_data AS ikelimo_data,
        c.Redagavimo_data AS redagavimo_data, c.Patiktuku_skaicius AS patiktuku_skaicius, c.Cenzuruotas AS cenzuruotas,
        c.`fk_Įrašasid_Įrašas` AS fk_irasas, c.fk_Naudotojasid_Naudotojas AS fk_naudotojas';

    public static function irasoKomentarai(int $irasasId): array {
        $st = db()->prepare('SELECT ' . self::LAUKAI . ', n.id_Naudotojas AS id_naudotojas, n.Slapyvardis AS autorius, ps.Profilio_nuotrauka AS profilio_nuotrauka
            FROM `Komentaras` c JOIN `Naudotojas` n ON n.id_Naudotojas = c.fk_Naudotojasid_Naudotojas
            LEFT JOIN `Profilio_suasmeninimai` ps ON ps.fk_Naudotojasid_Naudotojas = n.id_Naudotojas
            WHERE c.`fk_Įrašasid_Įrašas` = ? ORDER BY c.Ikelimo_data, c.id_Komentaras');
        $st->execute([$irasasId]);
        return $st->fetchAll();
    }
    public static function sukurti(int $irasasId, int $naudotojasId, string $turinys, bool $cenzuruotas): int {
        db()->prepare('INSERT INTO `Komentaras` (Komentaro_turinys, Ikelimo_data, Patiktuku_skaicius, Cenzuruotas, `fk_Įrašasid_Įrašas`, fk_Naudotojasid_Naudotojas) VALUES (?, ?, 0, ?, ?, ?)')
            ->execute([$turinys, today(), $cenzuruotas ? 1 : 0, $irasasId, $naudotojasId]);
        $id = (int)db()->lastInsertId();
        Irasas::perskaiciuotiKomentarus($irasasId);
        return $id;
    }
    public static function salintiIrasoKomentarus(int $irasasId): void {
        db()->prepare('DELETE FROM `Komentaras` WHERE `fk_Įrašasid_Įrašas` = ?')->execute([$irasasId]);
    }
    public static function rasti(int $id): ?array {
        $st = db()->prepare('SELECT ' . self::LAUKAI . ' FROM `Komentaras` c WHERE c.id_Komentaras = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }
    public static function atnaujinti(int $id, string $turinys, bool $cenzuruotas): void {
        db()->prepare('UPDATE `Komentaras` SET Komentaro_turinys = ?, Cenzuruotas = ?, Redagavimo_data = ? WHERE id_Komentaras = ?')->execute([$turinys, $cenzuruotas ? 1 : 0, today(), $id]);
    }
    public static function salinti(int $id): void {
        $komentaras = self::rasti($id);
        db()->prepare('DELETE FROM `Komentaras` WHERE id_Komentaras = ?')->execute([$id]);
        if ($komentaras) Irasas::perskaiciuotiKomentarus((int)$komentaras['fk_irasas']);
    }
    public static function keistiPatiktukuSkaiciu(int $id, int $pokytis): void {
        db()->prepare('UPDATE `Komentaras` SET Patiktuku_skaicius = GREATEST(0, Patiktuku_skaicius + ?) WHERE id_Komentaras = ?')->execute([$pokytis, $id]);
    }
}
