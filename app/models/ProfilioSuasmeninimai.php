<?php
// «entity» Profilio suasmeninimai
class ProfilioSuasmeninimai {
    public static function naudotojo(int $naudotojasId): array {
        $st = db()->prepare('SELECT * FROM profilio_suasmeninimai WHERE fk_naudotojas = ?');
        $st->execute([$naudotojasId]);
        return $st->fetch() ?: ['fono_spalva' => '#273858', 'vardo_spalva' => '#111827', 'fono_nuotrauka' => null, 'privatumas' => 0, 'asmeninis_aprasymas' => '', 'profilio_nuotrauka' => null];
    }
    public static function issaugoti(int $naudotojasId, array $d): void {
        db()->prepare('INSERT INTO profilio_suasmeninimai (fono_spalva, vardo_spalva, fono_nuotrauka, privatumas, asmeninis_aprasymas, profilio_nuotrauka, fk_naudotojas)
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE fono_spalva = VALUES(fono_spalva), vardo_spalva = VALUES(vardo_spalva), fono_nuotrauka = VALUES(fono_nuotrauka),
                privatumas = VALUES(privatumas), asmeninis_aprasymas = VALUES(asmeninis_aprasymas), profilio_nuotrauka = VALUES(profilio_nuotrauka)')
            ->execute([$d['fono_spalva'], $d['vardo_spalva'], $d['fono_nuotrauka'], $d['privatumas'] ? 1 : 0, $d['asmeninis_aprasymas'], $d['profilio_nuotrauka'], $naudotojasId]);
    }
}
