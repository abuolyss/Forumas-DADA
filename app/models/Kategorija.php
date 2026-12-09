<?php
// «entity» Kategorija (+ Kategorijos_prenumerata, Aplankytos_kategorijos)
class Kategorija
{
    private const SU_SKAICIAIS = 'SELECT k.id_Kategorija AS id_kategorija, k.Pavadinimas AS pavadinimas, k.Aprasymas AS aprasymas, k.Uzrakinta AS uzrakinta,
        k.Sukurimo_data AS sukurimo_data, k.Redagavimo_data AS redagavimo_data, k.Isitraukimo_balas AS isitraukimo_balas, k.Augimo_rodiklis AS augimo_rodiklis,
        (SELECT COUNT(*) FROM `Kategorija-irasas` ki WHERE ki.fk_Kategorijaid_Kategorija = k.id_Kategorija) AS irasu_skaicius,
        (SELECT COUNT(*) FROM `Kategorijos_prenumerata` p WHERE p.fk_Kategorijaid_Kategorija = k.id_Kategorija) AS sekeju_skaicius
        FROM `Kategorija` k';

    public static function visos(): array
    {
        return db()->query(self::SU_SKAICIAIS . ' ORDER BY k.Pavadinimas')->fetchAll();
    }

    public static function atidarytos(): array
    {
        return db()->query('SELECT id_Kategorija AS id_kategorija, Pavadinimas AS pavadinimas FROM `Kategorija` WHERE Uzrakinta = FALSE ORDER BY Pavadinimas')->fetchAll();
    }

    public static function rasti(int $id): ?array
    {
        $st = db()->prepare(self::SU_SKAICIAIS . ' WHERE k.id_Kategorija = ?');
        $st->execute([$id]);
        return $st->fetch() ?: null;
    }

    public static function aplankytos(int $naudotojasId, int $limit = 5): array
    {
        $st = db()->prepare('SELECT k.id_Kategorija AS id_kategorija, k.Pavadinimas AS pavadinimas, a.Apsilankymo_data AS paskutinis, a.Apsilankymu_skaicius AS apsilankymu_skaicius
            FROM `Aplankytos_kategorijos` a JOIN `Kategorija` k ON k.id_Kategorija = a.fk_Kategorijaid_Kategorija
            WHERE a.fk_Naudotojasid_Naudotojas = ? ORDER BY a.Apsilankymo_data DESC, a.id_Aplankytos_kategorijos DESC LIMIT ' . (int)$limit);
        $st->execute([$naudotojasId]);
        return $st->fetchAll();
    }

    /** Užfiksuoja naudotojo apsilankymą kategorijoje (data + apsilankymų skaičius). */
    public static function pazymetiApsilankyma(int $naudotojasId, int $kategorijaId): void
    {
        db()->prepare('INSERT INTO `Aplankytos_kategorijos` (Apsilankymo_data, Apsilankymu_skaicius, fk_Naudotojasid_Naudotojas, fk_Kategorijaid_Kategorija) VALUES (?, 1, ?, ?)
            ON DUPLICATE KEY UPDATE Apsilankymo_data = VALUES(Apsilankymo_data), Apsilankymu_skaicius = Apsilankymu_skaicius + 1')
            ->execute([today(), $naudotojasId, $kategorijaId]);
    }

    public static function pavadinimasUzimtas(string $pavadinimas, int $isskyrusId = 0): bool
    {
        $st = db()->prepare('SELECT 1 FROM `Kategorija` WHERE Pavadinimas = ? AND id_Kategorija <> ?');
        $st->execute([$pavadinimas, $isskyrusId]);
        return (bool)$st->fetchColumn();
    }

    public static function sukurti(string $pavadinimas, string $aprasymas): int
    {
        db()->prepare('INSERT INTO `Kategorija` (Pavadinimas, Aprasymas, Uzrakinta, Sukurimo_data, Isitraukimo_balas, Augimo_rodiklis) VALUES (?, ?, FALSE, ?, 0, 0)')->execute([$pavadinimas, $aprasymas, today()]);
        return (int)db()->lastInsertId();
    }

    public static function atnaujinti(int $id, string $pavadinimas, string $aprasymas): void
    {
        db()->prepare('UPDATE `Kategorija` SET Pavadinimas = ?, Aprasymas = ?, Redagavimo_data = ? WHERE id_Kategorija = ?')->execute([$pavadinimas, $aprasymas, today(), $id]);
    }

    /** Išsaugo paskutinį kartą apskaičiuotus statistikos rodiklius. */
    public static function issaugotiRodiklius(int $id, ?float $isitraukimoBalas, ?float $augimoRodiklis): void
    {
        db()->prepare('UPDATE `Kategorija` SET Isitraukimo_balas = ?, Augimo_rodiklis = ? WHERE id_Kategorija = ?')->execute([$isitraukimoBalas ?? 0, $augimoRodiklis ?? 0, $id]);
    }

    public static function sekama(int $naudotojasId, int $kategorijaId): bool
    {
        $st = db()->prepare('SELECT 1 FROM `Kategorijos_prenumerata` WHERE fk_Naudotojasid_Naudotojas = ? AND fk_Kategorijaid_Kategorija = ?');
        $st->execute([$naudotojasId, $kategorijaId]);
        return (bool)$st->fetchColumn();
    }

    public static function sekti(int $naudotojasId, int $kategorijaId): bool
    {
        $st = db()->prepare('INSERT IGNORE INTO `Kategorijos_prenumerata` (Prenumeravimo_data, Pranesimai_el_pastu, fk_Naudotojasid_Naudotojas, fk_Kategorijaid_Kategorija) VALUES (?, TRUE, ?, ?)');
        $st->execute([today(), $naudotojasId, $kategorijaId]);
        return $st->rowCount() > 0;
    }

    public static function nebesekti(int $naudotojasId, int $kategorijaId): void
    {
        db()->prepare('DELETE FROM `Kategorijos_prenumerata` WHERE fk_Naudotojasid_Naudotojas = ? AND fk_Kategorijaid_Kategorija = ?')->execute([$naudotojasId, $kategorijaId]);
    }

    /** Prenumeratoriai, norintys gauti pranešimus el. paštu. */
    public static function prenumeratoriai(int $kategorijaId): array
    {
        $st = db()->prepare('SELECT n.id_Naudotojas AS id_naudotojas, n.Slapyvardis AS slapyvardis, n.`El. pastas` AS el_pastas
            FROM `Kategorijos_prenumerata` p JOIN `Naudotojas` n ON n.id_Naudotojas = p.fk_Naudotojasid_Naudotojas
            WHERE p.fk_Kategorijaid_Kategorija = ? AND p.Pranesimai_el_pastu = TRUE');
        $st->execute([$kategorijaId]);
        return $st->fetchAll();
    }

    public static function uzdaryti(int $id): void
    {
        db()->prepare('UPDATE `Kategorija` SET Uzrakinta = TRUE, Redagavimo_data = ? WHERE id_Kategorija = ?')->execute([today(), $id]);
    }

    /** Šalina kategoriją ir visus susijusius duomenis. Grąžina ištrintų nuotraukų failus. */
    public static function salintiSuSusijusiais(int $id): array
    {
        $pdo = db();
        $irasai = 'SELECT `fk_Įrašasid_Įrašas` FROM `Kategorija-irasas` WHERE fk_Kategorijaid_Kategorija = ?';
        $st = $pdo->prepare("SELECT Failas FROM `Nuotrauka` WHERE fk_Irasasid_Irasas IN ($irasai)");
        $st->execute([$id]);
        $failai = $st->fetchAll(PDO::FETCH_COLUMN);
        $pdo->prepare('DELETE FROM `Aplankytos_kategorijos` WHERE fk_Kategorijaid_Kategorija = ?')->execute([$id]);
        $pdo->prepare("DELETE p FROM `Cenzuros_pazeidimas` p JOIN `Komentaras` c ON c.id_Komentaras = p.fk_Komentarasid_Komentaras WHERE c.`fk_Įrašasid_Įrašas` IN ($irasai)")->execute([$id]);
        $pdo->prepare("DELETE FROM `Patiktukas` WHERE `fk_Įrašasid_Įrašas` IN ($irasai)")->execute([$id]);
        $pdo->prepare("DELETE FROM `Komentaras` WHERE `fk_Įrašasid_Įrašas` IN ($irasai)")->execute([$id]);
        $pdo->prepare("DELETE FROM `Nuotrauka` WHERE fk_Irasasid_Irasas IN ($irasai)")->execute([$id]);
        $st = $pdo->prepare($irasai);
        $st->execute([$id]);
        $irasuId = $st->fetchAll(PDO::FETCH_COLUMN);
        $pdo->prepare('DELETE FROM `Kategorija-irasas` WHERE fk_Kategorijaid_Kategorija = ?')->execute([$id]);
        if ($irasuId) {
            $in = implode(',', array_fill(0, count($irasuId), '?'));
            $pdo->prepare("DELETE FROM `Irasas` WHERE id_Irasas IN ($in)")->execute(array_map('intval', $irasuId));
        }
        $pdo->prepare('DELETE FROM `Kategorijos_prenumerata` WHERE fk_Kategorijaid_Kategorija = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM `Kategorija` WHERE id_Kategorija = ?')->execute([$id]);
        return $failai;
    }

    // ---------- Statistikos duomenys ----------
    public static function augimoBaloDuomenis(int $id, string $nuo, string $iki): int
    {
        $st = db()->prepare('SELECT COUNT(*) FROM `Irasas` i JOIN `Kategorija-irasas` ki ON ki.`fk_Įrašasid_Įrašas` = i.id_Irasas
            WHERE ki.fk_Kategorijaid_Kategorija = ? AND i.Paskelbimo_data >= ? AND i.Paskelbimo_data < ?');
        $st->execute([$id, $nuo, $iki]);
        return (int)$st->fetchColumn();
    }

    public static function isitraukimoDuomenys(int $id, string $nuo, string $iki): array
    {
        $sql = 'SELECT
            (SELECT COUNT(*) FROM `Kategorija-irasas` ki WHERE ki.fk_Kategorijaid_Kategorija = ?) AS irasu_skaicius,
            (SELECT COUNT(*) FROM `Komentaras` c JOIN `Kategorija-irasas` ki ON ki.`fk_Įrašasid_Įrašas` = c.`fk_Įrašasid_Įrašas`
                WHERE ki.fk_Kategorijaid_Kategorija = ? AND c.Ikelimo_data >= ? AND c.Ikelimo_data < ?) AS komentaru_skaicius,
            (SELECT COUNT(*) FROM `Patiktukas` p JOIN `Kategorija-irasas` ki ON ki.`fk_Įrašasid_Įrašas` = p.`fk_Įrašasid_Įrašas`
                WHERE ki.fk_Kategorijaid_Kategorija = ? AND p.fk_Komentarasid_Komentaras IS NULL AND p.Patiktuko_data >= ? AND p.Patiktuko_data < ?) AS irasu_patiktukai';
        $st = db()->prepare($sql);
        $st->execute([$id, $id, $nuo, $iki, $id, $nuo, $iki]);
        return $st->fetch() ?: [];
    }

    /** Dienos statistika: įrašai, komentarai ir tik įrašų patiktukai. */
    public static function statistikosGrafikoDuomenys(int $id, string $nuo, string $iki): array
    {
        $sql = 'SELECT diena, SUM(irasai) AS irasai, SUM(komentarai) AS komentarai, SUM(patiktukai) AS patiktukai
            FROM (
                SELECT i.Paskelbimo_data AS diena, COUNT(*) AS irasai, 0 AS komentarai, 0 AS patiktukai
                FROM `Irasas` i JOIN `Kategorija-irasas` ki ON ki.`fk_Įrašasid_Įrašas` = i.id_Irasas
                WHERE ki.fk_Kategorijaid_Kategorija = ? AND i.Paskelbimo_data >= ? AND i.Paskelbimo_data < ?
                GROUP BY i.Paskelbimo_data

                UNION ALL

                SELECT c.Ikelimo_data AS diena, 0 AS irasai, COUNT(*) AS komentarai, 0 AS patiktukai
                FROM `Komentaras` c JOIN `Kategorija-irasas` ki ON ki.`fk_Įrašasid_Įrašas` = c.`fk_Įrašasid_Įrašas`
                WHERE ki.fk_Kategorijaid_Kategorija = ? AND c.Ikelimo_data >= ? AND c.Ikelimo_data < ?
                GROUP BY c.Ikelimo_data

                UNION ALL

                SELECT p.Patiktuko_data AS diena, 0 AS irasai, 0 AS komentarai, COUNT(*) AS patiktukai
                FROM `Patiktukas` p JOIN `Kategorija-irasas` ki ON ki.`fk_Įrašasid_Įrašas` = p.`fk_Įrašasid_Įrašas`
                WHERE ki.fk_Kategorijaid_Kategorija = ? AND p.fk_Komentarasid_Komentaras IS NULL AND p.Patiktuko_data >= ? AND p.Patiktuko_data < ?
                GROUP BY p.Patiktuko_data
            ) AS veiklos
            GROUP BY diena
            ORDER BY diena';

        $st = db()->prepare($sql);
        $st->execute([$id, $nuo, $iki, $id, $nuo, $iki, $id, $nuo, $iki]);
        return $st->fetchAll();
    }
}
