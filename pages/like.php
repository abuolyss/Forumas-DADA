<?php
/* Patiktuko mygtukas (Įrašo langas) → Patiktukų valdiklis. Grąžina JSON su atnaujintu skaičiumi. */
require_once __DIR__ . '/../app/bootstrap.php';
header('Content-Type: application/json; charset=utf-8');
if (!isPost() || !currentUser() || !hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
    http_response_code(403);
    exit(json_encode(['ok' => false, 'error' => 'Neleistina užklausa.']));
}
$result = (new PatiktukuValdiklis())->perjungti((string)($_POST['tipas'] ?? ''), (int)($_POST['id'] ?? 0), currentUser());
if (!$result['ok']) http_response_code(400);
echo json_encode($result, JSON_UNESCAPED_UNICODE);
