<?php
// Bendra nuotraukų įkėlimo pagalbinė klasė (naudoja Įrašų ir Paskyros valdikliai)
class NuotraukuSaugykla {
    public const MAX_DYDIS = 5 * 1024 * 1024;
    private const TIPAI = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];

    /** Patikrina vieną failą iš $_FILES struktūros. Grąžina ['tmp','ext'], null (nepasirinktas) arba klaidos tekstą. */
    public static function tikrinti(string $name, int $error, int $size, string $tmp): array|string|null {
        if ($error === UPLOAD_ERR_NO_FILE) return null;
        if ($error !== UPLOAD_ERR_OK) return 'Nepavyko įkelti nuotraukos „' . $name . '“.';
        if ($size > self::MAX_DYDIS) return 'Nuotrauka „' . $name . '“ didesnė nei 5 MB.';
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
        if (!isset(self::TIPAI[$mime])) return 'Leidžiami tik JPG, PNG, GIF ir WEBP failai.';
        return ['tmp' => $tmp, 'ext' => self::TIPAI[$mime], 'dydis' => $size];
    }

    /** Vienas failas iš <input type="file" name="$lauko">. */
    public static function tikrintiViena(array $failai, string $lauko): array|string|null {
        $f = $failai[$lauko] ?? null;
        if (!$f || is_array($f['name'])) return null;
        return self::tikrinti($f['name'], $f['error'], (int)$f['size'], $f['tmp_name']);
    }

    /** Perkelia patikrintą failą į uploads/$katalogas/ ir grąžina santykinį kelią. */
    public static function issaugoti(array $failas, string $katalogas): string {
        $kelias = 'uploads/' . $katalogas . '/' . bin2hex(random_bytes(16)) . '.' . $failas['ext'];
        if (!move_uploaded_file($failas['tmp'], __DIR__ . '/../../' . $kelias)) throw new RuntimeException('Nepavyko išsaugoti nuotraukos.');
        return $kelias;
    }

    /** @param string[] $keliai */
    public static function trinti(array $keliai): void {
        foreach ($keliai as $kelias) {
            if (!is_string($kelias) || !str_starts_with($kelias, 'uploads/') || str_contains($kelias, '..')) continue;
            $pilnas = __DIR__ . '/../../' . $kelias;
            if (is_file($pilnas)) unlink($pilnas);
        }
    }
}
