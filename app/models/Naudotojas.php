<?php
// «entity» Naudotojas (lentelės Naudotojas, Naudotojas-naudotojas)
class Naudotojas {
    /** Stulpeliai su raktais, kuriuos naudoja sąsaja. */
    private const LAUKAI = 'n.id_Naudotojas AS id_naudotojas, n.Slapyvardis AS slapyvardis, n.Administratorius AS administratorius,
        n.Paskyros_slaptazodis AS paskyros_slaptazodis, n.`El. pastas` AS el_pastas, n.Prisiregistravimo_data AS prisiregistravimo_data,
        n.Paskutinio_prisijungimo_data AS paskutinio_prisijungimo_data';

    public static function visi(): array {
        return db()->query('SELECT ' . self::LAUKAI . ' FROM `Naudotojas` n ORDER BY n.Slapyvardis')->fetchAll();
    }
    public static function rasti(int $id): ?array {
        $st = db()->prepare('SELECT ' . self::LAUKAI . ', ps.Profilio_nuotrauka AS profilio_nuotrauka FROM `Naudotojas` n
            LEFT JOIN `Profilio_suasmeninimai` ps ON ps.fk_Naudotojasid_Naudotojas = n.id_Naudotojas
            WHERE n.id_Naudotojas = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }
    public static function rastiPagalSlapyvardiArElPasta(string $login): ?array {
        $st = db()->prepare('SELECT ' . self::LAUKAI . ' FROM `Naudotojas` n WHERE n.Slapyvardis = ? OR n.`El. pastas` = ? LIMIT 1');
        $st->execute([$login, $login]);
        return $st->fetch() ?: null;
    }
    public static function slapyvardisUzimtas(string $slapyvardis): bool {
        $st = db()->prepare('SELECT 1 FROM `Naudotojas` WHERE Slapyvardis = ?');
        $st->execute([$slapyvardis]);
        return (bool)$st->fetchColumn();
    }
    public static function elPastasUzimtas(string $elPastas): bool {
        $st = db()->prepare('SELECT 1 FROM `Naudotojas` WHERE `El. pastas` = ?');
        $st->execute([$elPastas]);
        return (bool)$st->fetchColumn();
    }
    public static function sukurti(string $slapyvardis, string $elPastas, string $slaptazodis): int {
        $st = db()->prepare('INSERT INTO `Naudotojas` (Slapyvardis, Administratorius, Paskyros_slaptazodis, `El. pastas`, Prisiregistravimo_data, Paskutinio_prisijungimo_data) VALUES (?, FALSE, ?, ?, ?, ?)');
        $st->execute([$slapyvardis, password_hash($slaptazodis, PASSWORD_DEFAULT), $elPastas, today(), today()]);
        return (int)db()->lastInsertId();
    }
    public static function pazymetiPrisijungima(int $id): void {
        db()->prepare('UPDATE `Naudotojas` SET Paskutinio_prisijungimo_data = ? WHERE id_Naudotojas = ?')->execute([today(), $id]);
    }
    public static function draugai(int $id): array {
        $st = db()->prepare('SELECT ' . self::LAUKAI . ', ps.Profilio_nuotrauka AS profilio_nuotrauka FROM `Naudotojas-naudotojas` d
            JOIN `Naudotojas` n ON n.id_Naudotojas = d.fk_Naudotojasid_Naudotojas1
            LEFT JOIN `Profilio_suasmeninimai` ps ON ps.fk_Naudotojasid_Naudotojas = n.id_Naudotojas
            WHERE d.fk_Naudotojasid_Naudotojas = ? ORDER BY n.Slapyvardis');
        $st->execute([$id]);
        return $st->fetchAll();
    }
    public static function arDraugai(int $a, int $b): bool {
        $st = db()->prepare('SELECT 1 FROM `Naudotojas-naudotojas` WHERE fk_Naudotojasid_Naudotojas = ? AND fk_Naudotojasid_Naudotojas1 = ?');
        $st->execute([$a, $b]);
        return (bool)$st->fetchColumn();
    }
    public static function slapyvardisUzimtasKitu(string $slapyvardis, int $id): bool {
        $st = db()->prepare('SELECT 1 FROM `Naudotojas` WHERE Slapyvardis = ? AND id_Naudotojas <> ?');
        $st->execute([$slapyvardis, $id]);
        return (bool)$st->fetchColumn();
    }
    public static function atnaujinti(int $id, string $slapyvardis, ?string $naujasSlaptazodis): void {
        if ($naujasSlaptazodis !== null) {
            db()->prepare('UPDATE `Naudotojas` SET Slapyvardis = ?, Paskyros_slaptazodis = ? WHERE id_Naudotojas = ?')
                ->execute([$slapyvardis, password_hash($naujasSlaptazodis, PASSWORD_DEFAULT), $id]);
        } else {
            db()->prepare('UPDATE `Naudotojas` SET Slapyvardis = ? WHERE id_Naudotojas = ?')->execute([$slapyvardis, $id]);
        }
    }
    /** Draugystės ryšys saugomas abiem kryptimis. */
    public static function pridetiDrauga(int $a, int $b): void {
        db()->prepare('INSERT IGNORE INTO `Naudotojas-naudotojas` (fk_Naudotojasid_Naudotojas, fk_Naudotojasid_Naudotojas1) VALUES (?, ?), (?, ?)')->execute([$a, $b, $b, $a]);
    }
    public static function salintiDrauga(int $a, int $b): void {
        db()->prepare('DELETE FROM `Naudotojas-naudotojas` WHERE (fk_Naudotojasid_Naudotojas = ? AND fk_Naudotojasid_Naudotojas1 = ?) OR (fk_Naudotojasid_Naudotojas = ? AND fk_Naudotojasid_Naudotojas1 = ?)')->execute([$a, $b, $b, $a]);
    }
}
