<?php
// «control» Registracijos valdiklis – PA „Užsiregistruoti“
class RegistracijosValdiklis {
    /** @return array{ok: bool, errors: array<string,string>} */
    public function registruoti(array $duomenys): array {
        $slapyvardis = trim((string)($duomenys['slapyvardis'] ?? ''));
        $elPastas = trim((string)($duomenys['el_pastas'] ?? ''));
        $slaptazodis = (string)($duomenys['slaptazodis'] ?? '');
        $pakartotas = (string)($duomenys['slaptazodis2'] ?? '');

        $errors = [];
        if ($slapyvardis === '' || mb_strlen($slapyvardis) > 50) $errors['slapyvardis'] = 'Slapyvardis privalomas (iki 50 simbolių).';
        elseif (Naudotojas::slapyvardisUzimtas($slapyvardis)) $errors['slapyvardis'] = 'Toks slapyvardis jau užimtas.';
        if (!filter_var($elPastas, FILTER_VALIDATE_EMAIL)) $errors['el_pastas'] = 'Įveskite teisingą el. pašto adresą.';
        elseif (Naudotojas::elPastasUzimtas($elPastas)) $errors['el_pastas'] = 'Šis el. paštas jau užregistruotas.';
        if (mb_strlen($slaptazodis) < 8) $errors['slaptazodis'] = 'Slaptažodis turi būti bent 8 simbolių.';
        elseif ($slaptazodis !== $pakartotas) $errors['slaptazodis2'] = 'Slaptažodžiai nesutampa.';

        if ($errors) return ['ok' => false, 'errors' => $errors];
        Naudotojas::sukurti($slapyvardis, $elPastas, $slaptazodis);
        return ['ok' => true, 'errors' => []];
    }
}
