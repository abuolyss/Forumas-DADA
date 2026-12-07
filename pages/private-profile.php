<?php
/* Privačios paskyros pranešimo langas */
$pageTitle = 'Privačios paskyros pranešimo langas'; $base = '../'; include '../includes/header.php';
$profile = Naudotojas::rasti((int)($_GET['id'] ?? 0));
?>
<div class="breadcrumb"><a href="../index.php">Pagrindinis langas</a> / Privati paskyra</div>
<div class="panel" style="max-width:700px;margin:55px auto;text-align:center;padding:55px">
    <div class="category-icon" style="margin:auto;font-size:25px">⌁</div>
    <h1 class="page-title" style="font-size:28px;margin-top:20px">Privati paskyra</h1>
    <p class="subtle"><?= $profile ? e($profile['slapyvardis']) . ' pasirinko' : 'Šis naudotojas pasirinko' ?> nerodyti savo paskyros turinio.</p>
    <button class="button button-ghost" onclick="history.back()">Grįžti atgal</button>
</div>
<?php include '../includes/footer.php'; ?>
