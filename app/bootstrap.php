<?php
// Bendra infrastruktūra: DB ryšys, sesija, autentifikacija, CSRF, pranešimai.
require_once __DIR__ . '/../config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

spl_autoload_register(function (string $class): void {
    foreach (['controllers', 'models', 'boundaries', 'services'] as $dir) {
        $file = __DIR__ . "/$dir/$class.php";
        if (is_file($file)) { require_once $file; return; }
    }
});

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4', DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_CASE => PDO::CASE_LOWER, // schemos stulpeliai (pvz. Pavadinimas) → raktai mažosiomis (pavadinimas)
        ]);
    }
    return $pdo;
}

function today(): string { return date('Y-m-d'); }

function e($value): string { return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8'); }

// ---- Autentifikacija ----
function currentUser(): ?array {
    static $user = false;
    if ($user === false) {
        $user = isset($_SESSION['user_id']) ? Naudotojas::rasti((int)$_SESSION['user_id']) : null;
        if ($user === null) unset($_SESSION['user_id']);
    }
    return $user;
}
function isAdmin(): bool { $u = currentUser(); return $u !== null && (bool)$u['administratorius']; }

// ---- CSRF ----
function csrfToken(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrfField(): string { return '<input type="hidden" name="csrf" value="' . csrfToken() . '">'; }
function verifyCsrf(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Neteisinga užklausa (CSRF). Atnaujinkite puslapį ir bandykite dar kartą.');
    }
}
function isPost(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }

// ---- Pranešimai (rodomi kitame puslapyje kaip „toast“) ----
function flash(string $message): void { $_SESSION['flash'] = $message; }
function takeFlash(): ?string { $m = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $m; }

function redirect(string $url): never { header("Location: $url"); exit; }

// ---- Atvaizdavimo pagalbinės funkcijos ----
function initials(string $name): string {
    $parts = preg_split('/[\s.]+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY);
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) $out .= mb_strtoupper(mb_substr($p, 0, 1));
    return $out ?: '?';
}
function avatarColor(int $id): string {
    $colors = ['#dbeafe', '#ede9fe', '#fce7f3', '#ffedd5', '#dcfce7', '#e0e7ff', '#fef3c7', '#cffafe'];
    return $colors[$id % count($colors)];
}
function avatarMarkup(array $user, string $base, string $class = 'avatar'): string {
    $image = $user['profilio_nuotrauka'] ?? null;
    $name = $user['slapyvardis'] ?? $user['autorius'] ?? '';
    $content = $image
        ? '<img src="' . e($base . $image) . '" alt="" style="width:100%;height:100%;object-fit:cover;border-radius:inherit;display:block;padding:0">'
        : e(initials((string)$name));
    $style = $image ? '' : ' style="background:' . e(avatarColor((int)$user['id_naudotojas'])) . '"';
    return '<div class="' . e($class) . '"' . $style . '>' . $content . '</div>';
}
const CATEGORY_COLORS = ['#5366e8', '#8b5cf6', '#f59e0b', '#20b77b', '#ec72a5', '#d6a927'];
const CATEGORY_ICONS = ['⌘', '<>', '✦', '◉', '✳', '◌'];
function categoryAccent(int $id): string { return CATEGORY_COLORS[$id % count(CATEGORY_COLORS)]; }
function categoryIcon(int $id): string { return CATEGORY_ICONS[$id % count(CATEGORY_ICONS)]; }

// Puslapis rodomas tik prisijungusiam naudotojui (pagal PA diagramą svečias gali tik registruotis / prisijungti)
function notFoundPanel(string $title, string $text, string $backUrl, string $backLabel = 'Grįžti'): void {
    echo '<div class="panel" style="max-width:640px;margin:55px auto;text-align:center;padding:50px"><h1 class="page-title" style="font-size:28px">' . e($title) . '</h1><p class="subtle">' . e($text) . '</p><a class="button button-primary" href="' . e($backUrl) . '">' . e($backLabel) . '</a></div>';
}
