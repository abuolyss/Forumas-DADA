<?php
// «entity» Nuotrauka
class Nuotrauka {
    public static function irasoNuotraukos(int $irasasId): array {
        $st = db()->prepare('SELECT id_Nuotrauka AS id_nuotrauka, Failas AS failas, `Ikelimo data` AS ikelimo_data, Dydis AS dydis FROM `Nuotrauka` WHERE fk_Irasasid_Irasas = ? ORDER BY id_Nuotrauka');
        $st->execute([$irasasId]);
        return $st->fetchAll();
    }
    public static function sukurti(string $failas, int $dydis, int $irasasId, int $naudotojasId): void {
        db()->prepare('INSERT INTO `Nuotrauka` (Failas, `Ikelimo data`, Dydis, fk_Naudotojasid_Naudotojas, fk_Irasasid_Irasas) VALUES (?, ?, ?, ?, ?)')
            ->execute([$failas, today(), $dydis, $naudotojasId, $irasasId]);
    }
    public static function salinti(int $id, int $irasasId): ?string {
        $st = db()->prepare('SELECT Failas FROM `Nuotrauka` WHERE id_Nuotrauka = ? AND fk_Irasasid_Irasas = ?');
        $st->execute([$id, $irasasId]);
        $failas = $st->fetchColumn();
        if ($failas === false) return null;
        db()->prepare('DELETE FROM `Nuotrauka` WHERE id_Nuotrauka = ?')->execute([$id]);
        return $failas;
    }
    public static function salintiIrasoNuotraukas(int $irasasId): array {
        $failai = array_column(self::irasoNuotraukos($irasasId), 'failas');
        db()->prepare('DELETE FROM `Nuotrauka` WHERE fk_Irasasid_Irasas = ?')->execute([$irasasId]);
        return $failai;
    }
}
