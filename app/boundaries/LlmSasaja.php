<?php
// «boundary» LLM sąsaja – ryšys su išoriniu aktoriumi „LLM“, kuris grąžina kiekvieno žodžio šaknį.
// Palaikomi du API formatai (config.php: LLM_FORMAT):
//   'openai'    – OpenAI suderinamas (OpenRouter, Groq, Gemini ir kt.)
//   'anthropic' – Anthropic (Claude) API
// Jei LLM_API_KEY nenurodytas arba LLM nepasiekiamas, naudojamas vietinis lietuviškų galūnių atmetimas.
class LlmSasaja {
    private const GALUNES = [
        'iausiems', 'iausioms', 'iausias', 'iausios', 'iausius',
        'iuose', 'iuosi', 'iams', 'iems', 'ioms', 'iais', 'ijos', 'ijai', 'iose', 'esni', 'iaus',
        'uose', 'ose', 'yse', 'ėse', 'ams', 'oms', 'ems', 'ims', 'ums', 'ais', 'iai', 'ius', 'ių', 'ią', 'iu', 'io', 'ie',
        'as', 'is', 'ys', 'us', 'ui', 'ai', 'ei', 'os', 'ės', 'es', 'ūs', 'ti', 'ta', 'tų', 'ių',
        'a', 'e', 'i', 'o', 'u', 'y', 'ą', 'ę', 'į', 'ų', 'ė', 'ū',
    ];
    private bool $naudotasLlm = false;
    private string $paskutineKlaida = '';
    private array $paskutinisAtsakymas = [];

    public static function ijungta(): bool { return LLM_API_KEY !== ''; }

    /** @param string[] $zodziai normalizuoti žodžiai  @return array<string,string> žodis => šaknis */
    public function gautiSaknis(array $zodziai): array {
        $zodziai = array_values(array_unique(array_filter($zodziai, fn($z) => $z !== '')));
        if (!$zodziai) return [];
        $saknys = [];
        if (self::ijungta()) {
            $saknys = $this->klaustiLlm($zodziai);
            $this->naudotasLlm = $saknys !== [];
        }
        foreach ($zodziai as $z) {
            if (!isset($saknys[$z]) || $saknys[$z] === '') $saknys[$z] = self::vietineSaknis($z);
        }
        return $saknys;
    }

    public function arNaudotasLlm(): bool { return $this->naudotasLlm; }
    public function paskutineKlaida(): string { return $this->paskutineKlaida; }
    public function paskutinisAtsakymas(): array { return $this->paskutinisAtsakymas; }

    /** Windows XAMPP: PHP curl neturi sertifikatų sąrašo – naudojamas XAMPP pateikiamas. */
    private static function sertifikatai(): ?string {
        if (ini_get('curl.cainfo')) return null;
        foreach (['C:/xampp/apache/bin/curl-ca-bundle.crt', 'C:/xampp/php/extras/ssl/cacert.pem', dirname(PHP_BINARY) . '/extras/ssl/cacert.pem', dirname(PHP_BINARY, 2) . '/apache/bin/curl-ca-bundle.crt'] as $f) {
            if (is_file($f)) return $f;
        }
        return null;
    }

    /** Atsarginis variantas: atmetama ilgiausia tinkama galūnė (paliekant bent 3 raides). */
    public static function vietineSaknis(string $zodis): string {
        $ilgis = mb_strlen($zodis);
        foreach (self::GALUNES as $g) {
            $gl = mb_strlen($g);
            if ($ilgis - $gl >= 3 && mb_substr($zodis, -$gl) === $g) return mb_substr($zodis, 0, $ilgis - $gl);
        }
        return $zodis;
    }

    private function klaustiLlm(array $zodziai): array {
        if (!function_exists('curl_init')) { $this->paskutineKlaida = 'PHP curl plėtinys neįjungtas (php.ini: extension=curl).'; error_log('[DADA] LLM sąsaja: ' . $this->paskutineKlaida); return []; }
        $prompt = "Kiekvienam žemiau pateiktam (galimai lietuviškam, galimai su klaidomis) žodžiui nurodyk jo šaknį – žodį be galūnės, mažosiomis raidėmis. "
            . "Atsakyk TIK JSON objektu formatu {\"žodis\": \"šaknis\"}, be jokio kito teksto.\nŽodžiai: " . json_encode($zodziai, JSON_UNESCAPED_UNICODE);
        $zinute = [['role' => 'user', 'content' => $prompt]];

        if (LLM_FORMAT === 'anthropic') {
            $url = LLM_API_URL ?: 'https://api.anthropic.com/v1/messages';
            $headers = ['content-type: application/json', 'x-api-key: ' . LLM_API_KEY, 'anthropic-version: 2023-06-01'];
            $body = ['model' => LLM_MODEL, 'max_tokens' => 1024, 'messages' => $zinute];
        } else {
            $url = LLM_API_URL ?: 'https://openrouter.ai/api/v1/chat/completions';
            $headers = ['content-type: application/json', 'authorization: Bearer ' . LLM_API_KEY, 'x-title: DADA forumas'];
            $body = ['model' => LLM_MODEL, 'max_tokens' => 1024, 'temperature' => 0, 'messages' => $zinute];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => LLM_TIMEOUT,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE),
        ]);
        if ($ca = self::sertifikatai()) curl_setopt($ch, CURLOPT_CAINFO, $ca);
        $atsakymas = curl_exec($ch);
        $kodas = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $klaida = curl_error($ch);
        curl_close($ch);
        if ($atsakymas === false || $kodas !== 200) {
            $this->paskutineKlaida = "HTTP $kodas $klaida " . mb_substr((string)$atsakymas, 0, 300);
            error_log('[DADA] LLM sąsaja: ' . $this->paskutineKlaida);
            return [];
        }
        $json = json_decode($atsakymas, true);
        $tekstas = LLM_FORMAT === 'anthropic' ? ($json['content'][0]['text'] ?? '') : ($json['choices'][0]['message']['content'] ?? '');
        if (!preg_match('/\{.*\}/su', (string)$tekstas, $m) || !is_array($saknys = json_decode($m[0], true))) {
            $this->paskutineKlaida = 'netinkamas atsakymas: ' . mb_substr((string)$tekstas, 0, 300);
            error_log('[DADA] LLM sąsaja: ' . $this->paskutineKlaida);
            return [];
        }
        $out = [];
        foreach ($saknys as $zodis => $saknis) {
            if (is_string($zodis) && is_string($saknis)) $out[mb_strtolower($zodis)] = mb_strtolower(trim($saknis));
        }
        $this->paskutinisAtsakymas = $out;
        return $out;
    }
}
