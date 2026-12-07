<?php
// «entity» Kategorija
class Kategorija {
    private const SU_SKAICIAIS = 'SELECT k.*,
        (SELECT COUNT(*) FROM irasas i WHERE i.fk_kategorija = k.id_kategorija) AS irasu_skaicius,
        (SELECT COUNT(*) FROM kategorijos_prenumerata p WHERE p.fk_kategorija = k.id_kategorija) AS sekeju_skaicius
        FROM kategorija k';

    public static function visos(): array {
        return db()->query(self::SU_SKAICIAIS . ' ORDER BY k.pavadinimas')->fetchAll();
    }
    public static function atidarytos(): array {
        return db()->query('SELECT * FROM kategorija WHERE uzrakinta = FALSE ORDER BY pavadinimas')->fetchAll();
    }
    public static function rasti(int $id): ?array {
        $st = db()->prepare(self::SU_SKAICIAIS . ' WHERE k.id_kategorija = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }
    public static function aplankytos(int $naudotojasId, int $limit = 5): array {
        $st = db()->prepare('SELECT k.id_kategorija, k.pavadinimas, MAX(a.apsilankymo_data) AS paskutinis FROM aplankytos_kategorijos a JOIN kategorija k ON k.id_kategorija = a.fk_kategorija WHERE a.fk_naudotojas = ? GROUP BY k.id_kategorija, k.pavadinimas ORDER BY paskutinis DESC LIMIT ' . (int)$limit);
        $st->execute([$naudotojasId]);
        return $st->fetchAll();
    }
    public static function pavadinimasUzimtas(string $pavadinimas, int $isskyrusId = 0): bool {
        $st = db()->prepare('SELECT 1 FROM kategorija WHERE pavadinimas = ? AND id_kategorija <> ?');
        $st->execute([$pavadinimas, $isskyrusId]);
        return (bool)$st->fetchColumn();
    }
    public static function sukurti(string $pavadinimas, string $aprasymas): int {
        db()->prepare('INSERT INTO kategorija (pavadinimas, aprasymas, uzrakinta, sukurimo_data, isitraukimo_balas, augimo_rodiklis) VALUES (?, ?, FALSE, ?, 0, 0)')
            ->execute([$pavadinimas, $aprasymas, today()]);
        return (int)db()->lastInsertId();
    }
    public static function atnaujinti(int $id, string $pavadinimas, string $aprasymas): void {
        db()->prepare('UPDATE kategorija SET pavadinimas = ?, aprasymas = ?, redagavimo_data = ? WHERE id_kategorija = ?')
            ->execute([$pavadinimas, $aprasymas, today(), $id]);
    }
    public static function uzdaryti(int $id): void {
        db()->prepare('UPDATE kategorija SET uzrakinta = TRUE, redagavimo_data = ? WHERE id_kategorija = ?')->execute([today(), $id]);
    }
    /** Šalina kategoriją ir visus susijusius duomenis (analizės diagrama „Šalinti kategoriją“). Grąžina ištrintų nuotraukų failus. */
    public static function salintiSuSusijusiais(int $id): array {
        $pdo = db();
        $st = $pdo->prepare('SELECT n.failas FROM nuotrauka n JOIN irasas i ON i.id_irasas = n.fk_irasas WHERE i.fk_kategorija = ?');
        $st->execute([$id]);
        $failai = $st->fetchAll(PDO::FETCH_COLUMN);
        $pdo->prepare('DELETE FROM aplankytos_kategorijos WHERE fk_kategorija = ?')->execute([$id]);
        $pdo->prepare('DELETE p FROM cenzuros_pazeidimas p JOIN komentaras c ON c.id_komentaras = p.fk_komentaras JOIN irasas i ON i.id_irasas = c.fk_irasas WHERE i.fk_kategorija = ?')->execute([$id]);
        $pdo->prepare('DELETE p FROM patiktukas p JOIN komentaras c ON c.id_komentaras = p.fk_komentaras JOIN irasas i ON i.id_irasas = c.fk_irasas WHERE i.fk_kategorija = ?')->execute([$id]);
        $pdo->prepare('DELETE c FROM komentaras c JOIN irasas i ON i.id_irasas = c.fk_irasas WHERE i.fk_kategorija = ?')->execute([$id]);
        $pdo->prepare('DELETE p FROM patiktukas p JOIN irasas i ON i.id_irasas = p.fk_irasas WHERE i.fk_kategorija = ?')->execute([$id]);
        $pdo->prepare('DELETE n FROM nuotrauka n JOIN irasas i ON i.id_irasas = n.fk_irasas WHERE i.fk_kategorija = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM irasas WHERE fk_kategorija = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM kategorijos_prenumerata WHERE fk_kategorija = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM kategorija WHERE id_kategorija = ?')->execute([$id]);
        return $failai;
    }
}
