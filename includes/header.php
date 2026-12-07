<?php
require_once __DIR__ . '/../app/bootstrap.php';
$pageTitle = $pageTitle ?? 'DADA';
$base = $base ?? '';
$user = currentUser();
$role = $user === null ? 'guest' : ($user['administratorius'] ? 'admin' : 'user');
// Pagal panaudojimo atvejų diagramą svečias gali tik užsiregistruoti arba prisijungti
$guestAllowedPage = in_array(basename($_SERVER['SCRIPT_NAME'] ?? ''), ['login.php', 'register.php'], true);
?>
<!doctype html>
<html lang="lt">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · DADA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Space+Grotesk:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $base ?>assets/css/style.css">
    <?php if ($user): ?><meta name="csrf" content="<?= csrfToken() ?>"><?php endif; ?>
</head>
<body>
<header class="site-header"><div class="shell header-inner">
    <a class="brand" href="<?= $base ?>index.php"><span class="brand-mark">d</span><span>DADA</span></a>
    <?php if ($user): ?><nav class="main-nav"><a href="<?= $base ?>index.php">Pagrindinis langas</a><?php if ($role === 'admin'): ?><a href="<?= $base ?>admin/categories.php">Administravimas</a><?php endif; ?></nav><?php endif; ?>
    <div class="header-actions">
        <?php if (!$user): ?><a class="button button-ghost button-small" href="<?= $base ?>pages/login.php">Prisijungti</a><a class="button button-primary button-small" href="<?= $base ?>pages/register.php">Registruotis</a>
        <?php else: ?><span class="subtle" style="font-size:13px"><?= e($user['slapyvardis']) ?></span><a class="avatar avatar-small" style="background:<?= avatarColor((int)$user['id_naudotojas']) ?>" href="<?= $base ?>pages/profile.php?id=<?= (int)$user['id_naudotojas'] ?>" title="Paskyros langas"><?= e(initials($user['slapyvardis'])) ?></a><?php endif; ?>
    </div>
</div></header>
<main class="shell">
<?php if (!$user && !$guestAllowedPage): ?>
    <section class="guest-gate">
        <div class="guest-gate-mark">d</div>
        <div class="eyebrow">DADA bendruomenė</div>
        <h1>Prisijunkite, kad galėtumėte dalyvauti.</h1>
        <p>Svečiai gali prisijungti arba susikurti paskyrą. Prisijungę galėsite naršyti kategorijas, skaityti įrašus ir dalyvauti diskusijose.</p>
        <div class="guest-gate-actions"><a class="button button-primary" href="<?= $base ?>pages/login.php">Prisijungti</a><a class="button button-ghost" href="<?= $base ?>pages/register.php">Registruotis</a></div>
    </section>
<?php include __DIR__ . '/footer.php'; exit; endif; ?>
