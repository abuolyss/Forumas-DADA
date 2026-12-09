<?php
// «control» Komentarų valdiklis – PA „Įkelti komentarą“ (su cenzūros filtru), „Redaguoti komentarą“, „Šalinti komentarą“
class KomentaruValdiklis {
    private const MAX_ILGIS = 2000;
    private const LEET = ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '8' => 'b', '9' => 'g', '@' => 'a', '$' => 's', '!' => 'i', '|' => 'i'];
    private const DIAKRITIKA = ['ą' => 'a', 'č' => 'c', 'ę' => 'e', 'ė' => 'e', 'į' => 'i', 'š' => 's', 'ų' => 'u', 'ū' => 'u', 'ž' => 'z'];
    private const LYGIS = ['Lengvas' => 1, 'Sunkus' => 2];

    public function __construct(private LlmSasaja $llm = new LlmSasaja()) {}

    // ---------- Įkelti komentarą ----------
    /** @return array{ok: bool, error?: string, cenzuruota?: bool} */
    public function ikeltiKomentara(int $irasasId, array $naudotojas, string $tekstas): array {
        $irasas = Irasas::rasti($irasasId);
        if (!$irasas) return ['ok' => false, 'error' => 'Įrašas nerastas.'];
        if (Kategorija::rasti((int)$irasas['fk_kategorija'])['uzrakinta']) return ['ok' => false, 'error' => 'Kategorija uždaryta – komentuoti negalima.'];

        // 1. Teksto ilgio patikrinimas
        $tekstas = trim(str_replace("\r\n", "\n", $tekstas));
        if ($tekstas === '') return ['ok' => false, 'error' => 'Komentaras negali būti tuščias.'];
        if (mb_strlen($tekstas) > self::MAX_ILGIS) return ['ok' => false, 'error' => 'Komentaras per ilgas (iki ' . self::MAX_ILGIS . ' simbolių).'];

        // 2–5. Normalizavimas, šaknys per LLM sąsają, palyginimas su necenzūriniais žodžiais, maskavimas
        [$cenzuruotas, $pazeidimai] = $this->cenzuruoti($tekstas);

        // 6. Komentaro ir cenzūros pažeidimų išsaugojimas
        db()->beginTransaction();
        try {
            $komentarasId = Komentaras::sukurti($irasasId, (int)$naudotojas['id_naudotojas'], $cenzuruotas, $pazeidimai !== []);
            foreach ($pazeidimai as $p) CenzurosPazeidimas::sukurti($komentarasId, $p['zodis_id'], $p['rastas'], $p['pozicija']);
            db()->commit();
        } catch (Throwable $ex) {
            db()->rollBack();
            throw $ex;
        }
        return ['ok' => true, 'cenzuruota' => $pazeidimai !== []];
    }

    // ---------- Redaguoti komentarą ----------
    /** Redaguoti gali tik autorius, kai kategorija neuždaryta. Naujas tekstas taip pat tikrinamas cenzūros filtru. */
    public function redaguotiKomentara(int $komentarasId, array $naudotojas, string $tekstas): array {
        $komentaras = Komentaras::rasti($komentarasId);
        if (!$komentaras || (int)$komentaras['fk_naudotojas'] !== (int)$naudotojas['id_naudotojas']) return ['ok' => false, 'error' => 'Redaguoti galima tik savo komentarą.'];
        $irasas = Irasas::rasti((int)$komentaras['fk_irasas']);
        if (Kategorija::rasti((int)$irasas['fk_kategorija'])['uzrakinta']) return ['ok' => false, 'error' => 'Kategorija uždaryta – redaguoti negalima.'];
        $tekstas = trim(str_replace("\r\n", "\n", $tekstas));
        if ($tekstas === '') return ['ok' => false, 'error' => 'Komentaras negali būti tuščias.'];
        if (mb_strlen($tekstas) > self::MAX_ILGIS) return ['ok' => false, 'error' => 'Komentaras per ilgas (iki ' . self::MAX_ILGIS . ' simbolių).'];

        [$cenzuruotas, $pazeidimai] = $this->cenzuruoti($tekstas);
        db()->beginTransaction();
        try {
            Komentaras::atnaujinti($komentarasId, $cenzuruotas, $pazeidimai !== []);
            CenzurosPazeidimas::salintiKomentaroPazeidimus($komentarasId);
            foreach ($pazeidimai as $p) CenzurosPazeidimas::sukurti($komentarasId, $p['zodis_id'], $p['rastas'], $p['pozicija']);
            db()->commit();
        } catch (Throwable $ex) {
            db()->rollBack();
            throw $ex;
        }
        return ['ok' => true, 'irasas' => (int)$komentaras['fk_irasas'], 'cenzuruota' => $pazeidimai !== []];
    }

    // ---------- Šalinti komentarą ----------
    /** Šalinti gali tik autorius. Kartu šalinami komentaro patiktukai ir cenzūros pažeidimai. */
    public function salintiKomentara(int $komentarasId, array $naudotojas): array {
        $komentaras = Komentaras::rasti($komentarasId);
        if (!$komentaras || (int)$komentaras['fk_naudotojas'] !== (int)$naudotojas['id_naudotojas']) return ['ok' => false, 'error' => 'Šalinti galima tik savo komentarą.'];
        db()->beginTransaction();
        try {
            Patiktukas::salintiKomentaroPatiktukus($komentarasId);
            CenzurosPazeidimas::salintiKomentaroPazeidimus($komentarasId);
            Komentaras::salinti($komentarasId);
            db()->commit();
        } catch (Throwable $ex) {
            db()->rollBack();
            throw $ex;
        }
        return ['ok' => true, 'irasas' => (int)$komentaras['fk_irasas']];
    }

    // ================= Cenzūros filtras =================

    /** @return array{0: string, 1: array<int, array{zodis_id:int, pozicija:int, rastas:string}>} */
    public function cenzuruoti(string $tekstas): array {
        $simboliai = mb_str_split($tekstas);
        $kandidatai = $this->rastiKandidatus($simboliai);
        if (!$kandidatai) return [$tekstas, []];

        foreach ($kandidatai as &$k) $k['norm'] = $this->normalizuoti(implode('', array_slice($simboliai, $k['s'], $k['e'] - $k['s'])));
        unset($k);
        $saknys = $this->llm->gautiSaknis(array_column($kandidatai, 'norm'));

        $zodynas = [];
        foreach (NecenzurinisZodis::visi() as $z) $zodynas[] = ['id' => (int)$z['id_necenzurinis_zodis'], 'raktas' => $this->sulietuvinti(mb_strtolower($z['saknis'])), 'lygis' => self::LYGIS[$z['pazeidimo_lygis']]];

        $kaukes = array_fill(0, count($simboliai), 0);  // 0 – nieko, 1 – lengvas, 2 – sunkus
        $pazeidimai = [];
        foreach ($kandidatai as $k) {
            if (mb_strlen($k['norm']) < 2) continue;
            $atitikmuo = $this->rastiAtitikmeni($k['norm'], $saknys[$k['norm']] ?? $k['norm'], $zodynas);
            if (!$atitikmuo) continue;
            $raides = [];
            for ($i = $k['s']; $i < $k['e']; $i++) if ($this->arZodzioSimbolis($simboliai[$i])) $raides[] = $i;
            if ($atitikmuo['lygis'] === 2 || count($raides) < 3) $maskuoti = $atitikmuo['lygis'] === 2 ? $raides : array_slice($raides, 1);
            else $maskuoti = array_slice($raides, 1, -1);  // lengvas: paliekama pirma ir paskutinė raidė
            foreach ($maskuoti as $i) $kaukes[$i] = max($kaukes[$i], $atitikmuo['lygis']);
            $pazeidimai[$k['s'] . ':' . $k['e']] = ['zodis_id' => $atitikmuo['id'], 'pozicija' => $k['s'], 'rastas' => implode('', array_slice($simboliai, $k['s'], $k['e'] - $k['s']))];
        }
        foreach ($kaukes as $i => $lygis) if ($lygis > 0) $simboliai[$i] = '*';
        return [implode('', $simboliai), array_values($pazeidimai)];
    }

    /** Žodžių vienetai + sujungti mėginimai apeiti filtrą („k u r v a“, „k.u.r.v.a“, „šū-das“). */
    private function rastiKandidatus(array $simboliai): array {
        $vienetai = [];
        $n = count($simboliai);
        for ($i = 0; $i < $n;) {
            if (!$this->arZodzioSimbolis($simboliai[$i])) { $i++; continue; }
            $s = $i;
            while ($i < $n && $this->arZodzioSimbolis($simboliai[$i])) $i++;
            $e = $i;
            while ($e - 1 > $s && in_array($simboliai[$e - 1], ['!', '|'], true)) $e--;  // galiniai „!!!“ – skyryba, ne raidės
            $vienetai[] = ['s' => $s, 'e' => $e];
        }
        $kandidatai = $vienetai;
        $cnt = count($vienetai);
        for ($a = 0; $a < $cnt; $a++) {
            // Grandinė per tarpus be tarpų (taškai, brūkšniai, žvaigždutės...)
            $b = $a;
            while ($b + 1 < $cnt && $this->arSkyriklis($simboliai, $vienetai[$b]['e'], $vienetai[$b + 1]['s'], false)) $b++;
            if ($b > $a) $kandidatai[] = ['s' => $vienetai[$a]['s'], 'e' => $vienetai[$b]['e']];
            // Pavienės raidės, atskirtos tarpais: bent 3 iš eilės
            $b = $a;
            while ($b + 1 < $cnt && $this->vienoSimbolio($vienetai[$b]) && $this->vienoSimbolio($vienetai[$b + 1]) && $this->arSkyriklis($simboliai, $vienetai[$b]['e'], $vienetai[$b + 1]['s'], true)) $b++;
            if ($b - $a >= 2 && $this->vienoSimbolio($vienetai[$a])) $kandidatai[] = ['s' => $vienetai[$a]['s'], 'e' => $vienetai[$b]['e']];
        }
        return $kandidatai;
    }

    private function arZodzioSimbolis(string $c): bool { return (bool)preg_match('/^[\p{L}\p{N}@$!|]$/u', $c); }
    private function vienoSimbolio(array $v): bool { return $v['e'] - $v['s'] === 1; }

    private function arSkyriklis(array $simboliai, int $nuo, int $iki, bool $leistiTarpus): bool {
        if ($iki - $nuo < 1 || $iki - $nuo > 3) return false;
        for ($i = $nuo; $i < $iki; $i++) {
            $c = $simboliai[$i];
            if (preg_match('/^\s$/u', $c)) { if (!$leistiTarpus) return false; continue; }
            if (!preg_match('/^[.\-_*,\'"~+·\/\\\\]$/u', $c)) return false;
        }
        return true;
    }

    /** Normalizavimas: mažosios raidės, skaičiai/simboliai → raidės, tik raidės, pasikartojančios raidės sutraukiamos. */
    private function normalizuoti(string $zodis): string {
        $z = strtr(mb_strtolower($zodis), self::LEET);
        $z = preg_replace('/\P{L}+/u', '', $z);
        return preg_replace('/(\p{L})\1+/u', '$1', $z);
    }

    private function sulietuvinti(string $z): string { return strtr($z, self::DIAKRITIKA); }

    private function rastiAtitikmeni(string $norm, string $saknis, array $zodynas): ?array {
        $raktai = array_unique([
            $this->sulietuvinti($saknis),
            $this->sulietuvinti(LlmSasaja::vietineSaknis($norm)),
            $this->sulietuvinti($norm),
        ]);
        $pilnas = $this->sulietuvinti($norm);
        $geriausias = null;
        foreach ($zodynas as $z) {
            $llmSaknis = $this->sulietuvinti($saknis);
            $tinka = in_array($z['raktas'], $raktai, true)
                || (mb_strlen($z['raktas']) >= 4 && str_starts_with($pilnas, $z['raktas']))
                // LLM šaknis gali turėti minkštinimą (pvz. „šūdž“ ← „šūdžius“): leidžiama viena papildoma raidė
                || (mb_strlen($z['raktas']) >= 3 && str_starts_with($llmSaknis, $z['raktas']) && mb_strlen($llmSaknis) <= mb_strlen($z['raktas']) + 1);
            if ($tinka && (!$geriausias || $z['lygis'] > $geriausias['lygis'])) $geriausias = $z;
        }
        return $geriausias;
    }
}
