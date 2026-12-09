<?php
// «entity» Profilio suasmeninimai
class ProfilioSuasmeninimai {
    public static function naudotojo(int $naudotojasId): array {
        $st = db()->prepare('SELECT Fono_spalva AS fono_spalva, Vardo_spalva AS vardo_spalva, Fono_nuotrauka AS fono_nuotrauka, Privatumas AS privatumas,
            Asmeninis_aprasymas AS asmeninis_aprasymas, Profilio_nuotrauka AS profilio_nuotrauka FROM `Profilio_suasmeninimai` WHERE fk_Naudotojasid_Naudotojas = ?');
        $st->execute([$naudotojasId]);
        return $st->fetch() ?: ['fono_spalva' => '#273858', 'vardo_spalva' => '#111827', 'fono_nuotrauka' => null, 'privatumas' => 0, 'asmeninis_aprasymas' => '', 'profilio_nuotrauka' => null];
    }
    public static function issaugoti(int $naudotojasId, array $d): void {
        db()->prepare('INSERT INTO `Profilio_suasmeninimai` (Fono_spalva, Vardo_spalva, Fono_nuotrauka, Privatumas, Asmeninis_aprasymas, Profilio_nuotrauka, fk_Naudotojasid_Naudotojas)
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE Fono_spalva = VALUES(Fono_spalva), Vardo_spalva = VALUES(Vardo_spalva), Fono_nuotrauka = VALUES(Fono_nuotrauka),
                Privatumas = VALUES(Privatumas), Asmeninis_aprasymas = VALUES(Asmeninis_aprasymas), Profilio_nuotrauka = VALUES(Profilio_nuotrauka)')
            ->execute([$d['fono_spalva'], $d['vardo_spalva'], $d['fono_nuotrauka'], $d['privatumas'] ? 1 : 0, $d['asmeninis_aprasymas'], $d['profilio_nuotrauka'], $naudotojasId]);
    }
}
