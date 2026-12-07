<?php
/* Kategorijos kūrimo langas (iš Administravimo) → Kategorijos valdiklis */
require_once __DIR__ . '/../app/bootstrap.php';
$errors = [];
if (isPost() && isAdmin()) {
    verifyCsrf();
    $result = (new KategorijosValdiklis())->sukurti(currentUser(), $_POST);
    if ($result['ok']) { flash('Kategorija sukurta.'); redirect('categories.php'); }
    $errors = $result['errors'];
}
$pageTitle = 'Kategorijos kūrimo langas'; $base = '../'; include '../includes/header.php';
if ($role !== 'admin') { notFoundPanel('Prieiga ribojama', 'Šis langas skirtas tik administratoriams.', '../index.php'); include '../includes/footer.php'; exit; }
$err = fn($k) => isset($errors[$k]) ? '<small class="field-error">' . e($errors[$k]) . '</small>' : '';
?>
<div class="form-page"><div class="breadcrumb"><a href="categories.php">Administravimas</a> / Sukurti kategoriją</div><div class="panel form-card"><div class="eyebrow">Administravimas</div><h1 class="page-title" style="font-size:30px">Sukurti kategoriją</h1>
<form method="post" data-native><?= csrfField() ?><div class="field"><label for="pavadinimas">Kategorijos pavadinimas</label><input id="pavadinimas" name="pavadinimas" required maxlength="100" placeholder="pvz. Fotografija" value="<?= e($_POST['pavadinimas'] ?? '') ?>"><?= $err('pavadinimas') ?></div><div class="field"><label for="aprasymas">Aprašymas</label><textarea id="aprasymas" name="aprasymas" maxlength="500" placeholder="Trumpas kategorijos aprašymas"><?= e($_POST['aprasymas'] ?? '') ?></textarea><?= $err('aprasymas') ?></div><div class="form-actions"><a class="button button-ghost" href="categories.php">Atšaukti</a><button class="button button-primary">Sukurti kategoriją</button></div></form></div></div>
<?php include '../includes/footer.php'; ?>
