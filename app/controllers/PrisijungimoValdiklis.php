<?php
// «control» Prisijungimo valdiklis – PA „Prisijungti“, „Atsijungti“
class PrisijungimoValdiklis {
    public function prisijungti(string $login, string $slaptazodis): bool {
        $naudotojas = Naudotojas::rastiPagalSlapyvardiArElPasta(trim($login));
        if (!$naudotojas || !password_verify($slaptazodis, $naudotojas['paskyros_slaptazodis'])) return false;
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$naudotojas['id_naudotojas'];
        Naudotojas::pazymetiPrisijungima((int)$naudotojas['id_naudotojas']);
        return true;
    }
    public function atsijungti(): void {
        $_SESSION = [];
        session_regenerate_id(true);
    }
}
