<?php
// LLM sąsajos patikrinimas iš komandinės eilutės:
//   C:\xampp\php\php.exe C:\xampp\htdocs\Forumas-DADA\tools\llm-test.php "Tu šūdžius ir kvailiukas"
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Tik komandinei eilutei.'); }
require __DIR__ . '/../app/bootstrap.php';
$tekstas = $argv[1] ?? 'Tu šūdžius ir kvailiukas';
echo "Modelis: " . LLM_MODEL . "\nRaktas nustatytas: " . (LLM_API_KEY !== '' ? 'taip' : 'NE') . "\ncurl: " . (function_exists('curl_init') ? 'yra' : 'NĖRA') . "\n\n";
$llm = new LlmSasaja();
$zodziai = preg_split('/[^\p{L}]+/u', mb_strtolower($tekstas), -1, PREG_SPLIT_NO_EMPTY);
$pradzia = microtime(true);
$saknys = $llm->gautiSaknis($zodziai);
printf("LLM atsakė: %s (%.1f s)\n", $llm->arNaudotasLlm() ? 'TAIP' : 'NE – naudotas vietinis galūnių atmetimas', microtime(true) - $pradzia);
if ($llm->paskutineKlaida()) echo "Klaida: " . $llm->paskutineKlaida() . "\n";
echo "LLM grąžintos šaknys: " . json_encode($llm->paskutinisAtsakymas(), JSON_UNESCAPED_UNICODE) . "\n";
echo "Galutinės šaknys:     " . json_encode($saknys, JSON_UNESCAPED_UNICODE) . "\n";
[$rezultatas] = (new KomentaruValdiklis(new LlmSasaja()))->cenzuruoti($tekstas);
echo "\nCenzūruotas tekstas: $rezultatas\n";
