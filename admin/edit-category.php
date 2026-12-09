<?php
/* Kategorijos redagavimo langas (iš Administravimo) → Kategorijos valdiklis */
require_once __DIR__ . '/../app/bootstrap.php';
$valdiklis = new KategorijosValdiklis();
$id = (int)($_GET['id'] ?? 0);
$errors = [];
if (isPost() && isAdmin()) {
    verifyCsrf();
    $result = $valdiklis->redaguoti($id, currentUser(), $_POST);
    if ($result['ok']) { flash('Kategorijos pakeitimai išsaugoti.'); redirect('categories.php'); }
    $errors = $result['errors'];
}
$pageTitle = 'Kategorijos redagavimo langas'; $base = '../'; include '../includes/header.php';
if ($role !== 'admin') { notFoundPanel('Prieiga ribojama', 'Šis langas skirtas tik administratoriams.', '../index.php'); include '../includes/footer.php'; exit; }
$cat = $valdiklis->gauti($id);
if (!$cat) { notFoundPanel('Kategorija nerasta', 'Tokia kategorija neegzistuoja.', 'categories.php'); include '../includes/footer.php'; exit; }
$err = fn($k) => isset($errors[$k]) ? '<small class="field-error">' . e($errors[$k]) . '</small>' : '';
?>
<div class="form-page"><div class="breadcrumb"><a href="categories.php">Administravimas</a> / Redaguoti kategoriją</div><div class="panel form-card"><div class="eyebrow">Administravimas</div><h1 class="page-title" style="font-size:30px">Redaguoti kategoriją</h1>
<form method="post" data-native><?= csrfField() ?><div class="field"><label for="pavadinimas">Kategorijos pavadinimas</label><input id="pavadinimas" name="pavadinimas" required maxlength="100" value="<?= e(isPost() ? ($_POST['pavadinimas'] ?? '') : $cat['pavadinimas']) ?>"><?= $err('pavadinimas') ?></div><div class="field"><label for="aprasymas">Aprašymas</label><textarea id="aprasymas" name="aprasymas" maxlength="255"><?= e(isPost() ? ($_POST['aprasymas'] ?? '') : $cat['aprasymas']) ?></textarea><?= $err('aprasymas') ?></div><div class="form-actions"><a class="button button-ghost" href="categories.php">Atšaukti</a><button class="button button-primary">Išsaugoti</button></div></form></div></div>
<?php include '../includes/footer.php'; ?>
