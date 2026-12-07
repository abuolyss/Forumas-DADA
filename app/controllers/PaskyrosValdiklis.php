<?php
// «control» Paskyros valdiklis – PA „Peržiūrėti naudotojo paskyrą“, „Redaguoti naudotojo paskyrą“, „Pakviesti naudotoją į draugus“, „Išmesti naudotoją iš draugų“
class PaskyrosValdiklis {
    private const SPALVA = '/^#[0-9a-fA-F]{6}$/';

    // ---------- Peržiūrėti naudotojo paskyrą ----------
    /** Grąžina paskyros duomenis, ['privati' => true], jei paskyra privati ir ne savo, arba null. */
    public function perziureti(int $naudotojasId, array $ziuretojas): ?array {
        $naudotojas = Naudotojas::rasti($naudotojasId);
        if (!$naudotojas) return null;
        $suasmeninimai = ProfilioSuasmeninimai::naudotojo($naudotojasId);
        $savo = $naudotojasId === (int)$ziuretojas['id_naudotojas'];
        if ($suasmeninimai['privatumas'] && !$savo) return ['privati' => true, 'naudotojas' => $naudotojas];
        return [
            'privati' => false,
            'naudotojas' => $naudotojas,
            'suasmeninimai' => $suasmeninimai,
            'draugai' => Naudotojas::draugai($naudotojasId),
            'aplankytos' => Kategorija::aplankytos($naudotojasId),
            'savo' => $savo,
            'draugas' => !$savo && Naudotojas::arDraugai((int)$ziuretojas['id_naudotojas'], $naudotojasId),
        ];
    }

    // ---------- Redaguoti naudotojo paskyrą ----------
    /** @return array{ok: bool, errors: array<string,string>} */
    public function redaguoti(array $naudotojas, array $duomenys, array $failai): array {
        $id = (int)$naudotojas['id_naudotojas'];
        $esami = ProfilioSuasmeninimai::naudotojo($id);
        $slapyvardis = trim((string)($duomenys['slapyvardis'] ?? ''));
        $slaptazodis = (string)($duomenys['slaptazodis'] ?? '');
        $aprasymas = trim((string)($duomenys['asmeninis_aprasymas'] ?? ''));
        $fono = (string)($duomenys['fono_spalva'] ?? '');
        $vardo = (string)($duomenys['vardo_spalva'] ?? '');

        $errors = [];
        if ($slapyvardis === '' || mb_strlen($slapyvardis) > 50) $errors['slapyvardis'] = 'Slapyvardis privalomas (iki 50 simbolių).';
        elseif (Naudotojas::slapyvardisUzimtasKitu($slapyvardis, $id)) $errors['slapyvardis'] = 'Toks slapyvardis jau užimtas.';
        if ($slaptazodis !== '' && mb_strlen($slaptazodis) < 8) $errors['slaptazodis'] = 'Slaptažodis turi būti bent 8 simbolių.';
        if (mb_strlen($aprasymas) > 500) $errors['asmeninis_aprasymas'] = 'Aprašymas per ilgas (iki 500 simbolių).';
        if (!preg_match(self::SPALVA, $fono)) $errors['fono_spalva'] = 'Neteisinga spalva.';
        if (!preg_match(self::SPALVA, $vardo)) $errors['vardo_spalva'] = 'Neteisinga spalva.';
        $profilio = NuotraukuSaugykla::tikrintiViena($failai, 'profilio_nuotrauka');
        $fonoNuotr = NuotraukuSaugykla::tikrintiViena($failai, 'fono_nuotrauka');
        if (is_string($profilio)) $errors['profilio_nuotrauka'] = $profilio;
        if (is_string($fonoNuotr)) $errors['fono_nuotrauka'] = $fonoNuotr;
        if ($errors) return ['ok' => false, 'errors' => $errors];

        $nauji = []; $seni = [];
        db()->beginTransaction();
        try {
            $profilioKelias = $esami['profilio_nuotrauka'];
            if (is_array($profilio)) { $nauji[] = $profilioKelias = NuotraukuSaugykla::issaugoti($profilio, 'profiliai'); $seni[] = $esami['profilio_nuotrauka']; }
            elseif (!empty($duomenys['salinti_profilio_nuotrauka'])) { $seni[] = $profilioKelias; $profilioKelias = null; }
            $fonoKelias = $esami['fono_nuotrauka'];
            if (is_array($fonoNuotr)) { $nauji[] = $fonoKelias = NuotraukuSaugykla::issaugoti($fonoNuotr, 'profiliai'); $seni[] = $esami['fono_nuotrauka']; }
            elseif (!empty($duomenys['salinti_fono_nuotrauka'])) { $seni[] = $fonoKelias; $fonoKelias = null; }

            Naudotojas::atnaujinti($id, $slapyvardis, $slaptazodis !== '' ? $slaptazodis : null);
            ProfilioSuasmeninimai::issaugoti($id, [
                'fono_spalva' => $fono, 'vardo_spalva' => $vardo, 'fono_nuotrauka' => $fonoKelias,
                'privatumas' => !empty($duomenys['privatumas']), 'asmeninis_aprasymas' => $aprasymas, 'profilio_nuotrauka' => $profilioKelias,
            ]);
            db()->commit();
        } catch (Throwable $ex) {
            db()->rollBack();
            NuotraukuSaugykla::trinti($nauji);
            throw $ex;
        }
        NuotraukuSaugykla::trinti(array_filter($seni));
        return ['ok' => true, 'errors' => []];
    }

    // ---------- Pakviesti naudotoją į draugus ----------
    public function pakviestiIDraugus(array $naudotojas, int $kitoId): array {
        $id = (int)$naudotojas['id_naudotojas'];
        if ($kitoId === $id || !Naudotojas::rasti($kitoId)) return ['ok' => false, 'error' => 'Šio naudotojo pakviesti negalima.'];
        if (Naudotojas::arDraugai($id, $kitoId)) return ['ok' => false, 'error' => 'Jūs jau esate draugai.'];
        Naudotojas::pridetiDrauga($id, $kitoId);
        return ['ok' => true];
    }

    // ---------- Išmesti naudotoją iš draugų ----------
    public function ismestiIsDraugu(array $naudotojas, int $kitoId): array {
        $id = (int)$naudotojas['id_naudotojas'];
        if (!Naudotojas::arDraugai($id, $kitoId)) return ['ok' => false, 'error' => 'Šis naudotojas nėra jūsų draugas.'];
        Naudotojas::salintiDrauga($id, $kitoId);
        return ['ok' => true];
    }
}
