<?php
// «entity» Kategorija
class Kategorija
{
    private const SU_SKAICIAIS = 'SELECT k.*,
        (SELECT COUNT(*) FROM irasas i WHERE i.fk_kategorija = k.id_kategorija) AS irasu_skaicius,
        (SELECT COUNT(*) FROM kategorijos_prenumerata p WHERE p.fk_kategorija = k.id_kategorija) AS sekeju_skaicius
        FROM kategorija k';

    public static function visos(): array
    {
        return db()->query(self::SU_SKAICIAIS . ' ORDER BY k.pavadinimas')->fetchAll();
    }

    public static function atidarytos(): array
    {
        return db()->query('SELECT * FROM kategorija WHERE uzrakinta = FALSE ORDER BY pavadinimas')->fetchAll();
    }

    public static function rasti(int $id): ?array
    {
        $st = db()->prepare(self::SU_SKAICIAIS . ' WHERE k.id_kategorija = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function aplankytos(int $naudotojasId, int $limit = 5): array
    {
        $st = db()->prepare('SELECT k.id_kategorija, k.pavadinimas, MAX(a.apsilankymo_data) AS paskutinis FROM aplankytos_kategorijos a JOIN kategorija k ON k.id_kategorija = a.fk_kategorija WHERE a.fk_naudotojas = ? GROUP BY k.id_kategorija, k.pavadinimas ORDER BY paskutinis DESC LIMIT ' . (int)$limit);
        $st->execute([$naudotojasId]);
        return $st->fetchAll();
    }

    public static function pavadinimasUzimtas(string $pavadinimas, int $isskyrusId = 0): bool
    {
        $st = db()->prepare('SELECT 1 FROM kategorija WHERE pavadinimas = ? AND id_kategorija <> ?');
        $st->execute([$pavadinimas, $isskyrusId]);
        return (bool)$st->fetchColumn();
    }

    public static function sukurti(string $pavadinimas, string $aprasymas): int
    {
        db()->prepare('INSERT INTO kategorija (pavadinimas, aprasymas, uzrakinta, sukurimo_data, isitraukimo_balas, augimo_rodiklis) VALUES (?, ?, FALSE, ?, 0, 0)')->execute([$pavadinimas, $aprasymas, today()]);
        return (int)db()->lastInsertId();
    }

    public static function atnaujinti(int $id, string $pavadinimas, string $aprasymas): void
    {
        db()->prepare('UPDATE kategorija SET pavadinimas = ?, aprasymas = ?, redagavimo_data = ? WHERE id_kategorija = ?')->execute([$pavadinimas, $aprasymas, today(), $id]);
    }

    public static function sekama(int $naudotojasId, int $kategorijaId): bool
    {
        $st = db()->prepare('SELECT 1 FROM kategorijos_prenumerata WHERE fk_naudotojas = ? AND fk_kategorija = ?');
        $st->execute([$naudotojasId, $kategorijaId]);
        return (bool)$st->fetchColumn();
    }

    public static function sekti(int $naudotojasId, int $kategorijaId): bool
    {
        $st = db()->prepare('INSERT IGNORE INTO kategorijos_prenumerata (prenumeravimo_data, fk_naudotojas, fk_kategorija) VALUES (?, ?, ?)');
        $st->execute([today(), $naudotojasId, $kategorijaId]);
        return $st->rowCount() > 0;
    }

    public static function nebesekti(int $naudotojasId, int $kategorijaId): void
    {
        db()->prepare('DELETE FROM kategorijos_prenumerata WHERE fk_naudotojas = ? AND fk_kategorija = ?')->execute([$naudotojasId, $kategorijaId]);
    }

    public static function prenumeratoriai(int $kategorijaId): array
    {
        $st = db()->prepare('SELECT n.id_naudotojas, n.slapyvardis, n.el_pastas FROM kategorijos_prenumerata p JOIN naudotojas n ON n.id_naudotojas = p.fk_naudotojas WHERE p.fk_kategorija = ?');
        $st->execute([$kategorijaId]);
        return $st->fetchAll();
    }

    public static function uzdaryti(int $id): void
    {
        db()->prepare('UPDATE kategorija SET uzrakinta = TRUE, redagavimo_data = ? WHERE id_kategorija = ?')->execute([today(), $id]);
    }

    /** Šalina kategoriją ir visus susijusius duomenis. Grąžina ištrintų nuotraukų failus. */
    public static function salintiSuSusijusiais(int $id): array
    {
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

    public static function augimoBaloDuomenis(int $id, string $nuo, string $iki): int
    {
        $st = db()->prepare('SELECT COUNT(*) FROM irasas i WHERE i.fk_kategorija = ? AND i.paskelbimo_data >= ? AND i.paskelbimo_data < ?');
        $st->execute([$id, $nuo, $iki]);
        return (int)$st->fetchColumn();
    }

    public static function isitraukimoDuomenys(int $id, string $nuo, string $iki): array
    {
        $sql = 'SELECT
            (SELECT COUNT(*) FROM irasas i WHERE i.fk_kategorija = ?) AS irasu_skaicius,
            (SELECT COUNT(*) FROM komentaras c JOIN irasas i ON i.id_irasas = c.fk_irasas WHERE i.fk_kategorija = ? AND c.ikelimo_data >= ? AND c.ikelimo_data < ?) AS komentaru_skaicius,
            (SELECT COUNT(*) FROM patiktukas p JOIN irasas i ON i.id_irasas = p.fk_irasas WHERE i.fk_kategorija = ? AND p.patiktuko_data >= ? AND p.patiktuko_data < ?) AS irasu_patiktukai';
        $st = db()->prepare($sql);
        $st->execute([$id, $id, $nuo, $iki, $id, $nuo, $iki]);
        return $st->fetch() ?: [];
    }

    /** Dienos statistika: įrašai, komentarai ir tik įrašų patiktukai. */
    public static function statistikosGrafikoDuomenys(int $id, string $nuo, string $iki): array
    {
        $sql = 'SELECT diena, SUM(irasai) AS irasai, SUM(komentarai) AS komentarai, SUM(patiktukai) AS patiktukai
            FROM (
                SELECT i.paskelbimo_data AS diena, COUNT(*) AS irasai, 0 AS komentarai, 0 AS patiktukai
                FROM irasas i
                WHERE i.fk_kategorija = ? AND i.paskelbimo_data >= ? AND i.paskelbimo_data < ?
                GROUP BY i.paskelbimo_data

                UNION ALL

                SELECT c.ikelimo_data AS diena, 0 AS irasai, COUNT(*) AS komentarai, 0 AS patiktukai
                FROM komentaras c JOIN irasas i ON i.id_irasas = c.fk_irasas
                WHERE i.fk_kategorija = ? AND c.ikelimo_data >= ? AND c.ikelimo_data < ?
                GROUP BY c.ikelimo_data

                UNION ALL

                SELECT p.patiktuko_data AS diena, 0 AS irasai, 0 AS komentarai, COUNT(*) AS patiktukai
                FROM patiktukas p JOIN irasas i ON i.id_irasas = p.fk_irasas
                WHERE i.fk_kategorija = ? AND p.patiktuko_data >= ? AND p.patiktuko_data < ?
                GROUP BY p.patiktuko_data
            ) AS veiklos
            GROUP BY diena
            ORDER BY diena';

        $st = db()->prepare($sql);
        $st->execute([$id, $nuo, $iki, $id, $nuo, $iki, $id, $nuo, $iki]);
        return $st->fetchAll();
    }
}
