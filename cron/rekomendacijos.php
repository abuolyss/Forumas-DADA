<?php
// Savaitinis rekomendacijų siuntimas (sekų diagrama „Rekomenduoti įrašą“: loop [Kas savaitę]).
// Windows Task Scheduler: kas savaitę paleisti  C:\xampp\php\php.exe C:\xampp\htdocs\Forumas-DADA\cron\rekomendacijos.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('Tik komandinei eilutei.'); }
require __DIR__ . '/../app/bootstrap.php';
try {
    $rezultatai = (new RekomendacijuValdiklis())->siustiVisiems();
} catch (RuntimeException $ex) {
    fwrite(STDERR, 'Siuntimas nepavyko: ' . $ex->getMessage() . PHP_EOL);
    exit(1);
}
echo 'Išsiųsta: ' . count($rezultatai['issiusti']) . ', klaidų: ' . count($rezultatai['klaidos']) . PHP_EOL;
foreach ($rezultatai['klaidos'] as $k) echo ' - ' . $k['gavejas'] . ': ' . $k['klaida'] . PHP_EOL;
