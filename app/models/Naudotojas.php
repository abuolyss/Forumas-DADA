<?php
// «entity» Naudotojas
class Naudotojas {
    public static function visi(): array {
        return db()->query('SELECT id_naudotojas, slapyvardis, el_pastas FROM naudotojas ORDER BY slapyvardis')->fetchAll();
    }

    public static function rasti(int $id): ?array {
        $st = db()->prepare('SELECT n.*, ps.profilio_nuotrauka FROM naudotojas n
            LEFT JOIN profilio_suasmeninimai ps ON ps.fk_naudotojas = n.id_naudotojas
            WHERE n.id_naudotojas = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }
    public static function rastiPagalSlapyvardiArElPasta(string $login): ?array {
        $st = db()->prepare('SELECT * FROM naudotojas WHERE slapyvardis = ? OR el_pastas = ? LIMIT 1');
        $st->execute([$login, $login]);
        return $st->fetch() ?: null;
    }
    public static function slapyvardisUzimtas(string $slapyvardis): bool {
        $st = db()->prepare('SELECT 1 FROM naudotojas WHERE slapyvardis = ?');
        $st->execute([$slapyvardis]);
        return (bool)$st->fetchColumn();
    }
    public static function elPastasUzimtas(string $elPastas): bool {
        $st = db()->prepare('SELECT 1 FROM naudotojas WHERE el_pastas = ?');
        $st->execute([$elPastas]);
        return (bool)$st->fetchColumn();
    }
    public static function sukurti(string $slapyvardis, string $elPastas, string $slaptazodis): int {
        $st = db()->prepare('INSERT INTO naudotojas (slapyvardis, administratorius, paskyros_slaptazodis, el_pastas, prisiregistravimo_data) VALUES (?, FALSE, ?, ?, ?)');
        $st->execute([$slapyvardis, password_hash($slaptazodis, PASSWORD_DEFAULT), $elPastas, today()]);
        return (int)db()->lastInsertId();
    }
    public static function draugai(int $id): array {
        $st = db()->prepare('SELECT n.*, ps.profilio_nuotrauka FROM draugauja d
            JOIN naudotojas n ON n.id_naudotojas = d.fk_draugas
            LEFT JOIN profilio_suasmeninimai ps ON ps.fk_naudotojas = n.id_naudotojas
            WHERE d.fk_naudotojas = ? ORDER BY n.slapyvardis');
        $st->execute([$id]);
        return $st->fetchAll();
    }
    public static function arDraugai(int $a, int $b): bool {
        $st = db()->prepare('SELECT 1 FROM draugauja WHERE fk_naudotojas = ? AND fk_draugas = ?');
        $st->execute([$a, $b]);
        return (bool)$st->fetchColumn();
    }
    public static function slapyvardisUzimtasKitu(string $slapyvardis, int $id): bool {
        $st = db()->prepare('SELECT 1 FROM naudotojas WHERE slapyvardis = ? AND id_naudotojas <> ?');
        $st->execute([$slapyvardis, $id]);
        return (bool)$st->fetchColumn();
    }
    public static function atnaujinti(int $id, string $slapyvardis, ?string $naujasSlaptazodis): void {
        if ($naujasSlaptazodis !== null) {
            db()->prepare('UPDATE naudotojas SET slapyvardis = ?, paskyros_slaptazodis = ? WHERE id_naudotojas = ?')
                ->execute([$slapyvardis, password_hash($naujasSlaptazodis, PASSWORD_DEFAULT), $id]);
        } else {
            db()->prepare('UPDATE naudotojas SET slapyvardis = ? WHERE id_naudotojas = ?')->execute([$slapyvardis, $id]);
        }
    }
    /** Draugystės ryšys saugomas abiem kryptimis. */
    public static function pridetiDrauga(int $a, int $b): void {
        db()->prepare('INSERT IGNORE INTO draugauja (fk_naudotojas, fk_draugas) VALUES (?, ?), (?, ?)')->execute([$a, $b, $b, $a]);
    }
    public static function salintiDrauga(int $a, int $b): void {
        db()->prepare('DELETE FROM draugauja WHERE (fk_naudotojas = ? AND fk_draugas = ?) OR (fk_naudotojas = ? AND fk_draugas = ?)')->execute([$a, $b, $b, $a]);
    }
}
