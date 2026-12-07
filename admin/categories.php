<?php
/* Administravimas → Kategorijos redagavimo langas, Kategorijos kūrimo langas */
$pageTitle = 'Administravimas'; $base = '../'; include '../includes/header.php';
if ($role !== 'admin') { notFoundPanel('Prieiga ribojama', 'Šis langas skirtas tik administratoriams.', '../index.php'); include '../includes/footer.php'; exit; }
$categories = (new KategorijosValdiklis())->visos();
?>
<div class="page-head"><div><div class="eyebrow">Administratoriaus posistemis</div><h1 class="page-title">Administravimas</h1><p class="subtle">Kategorijų kūrimas ir redagavimas. Kategorijos šalinamos ir uždaromos kategorijos lange.</p></div><a class="button button-primary" href="create-category.php">+ Sukurti kategoriją</a></div>
<div class="panel" style="padding:10px 24px"><table class="table"><thead><tr><th>Kategorija</th><th>Sukurta</th><th>Redaguota</th><th>Įrašai</th><th>Būsena</th><th></th></tr></thead><tbody><?php foreach ($categories as $cat): ?><tr><td><strong><?= e($cat['pavadinimas']) ?></strong><div class="subtle"><?= e($cat['aprasymas']) ?></div></td><td><?= e($cat['sukurimo_data']) ?></td><td><?= e($cat['redagavimo_data'] ?? '—') ?></td><td><?= (int)$cat['irasu_skaicius'] ?></td><td><span class="status status-<?= $cat['uzrakinta'] ? 'closed' : 'open' ?>"><?= $cat['uzrakinta'] ? 'Uždaryta' : 'Aktyvi' ?></span></td><td><a class="button button-ghost button-small" href="edit-category.php?id=<?= (int)$cat['id_kategorija'] ?>">Redaguoti</a></td></tr><?php endforeach; ?></tbody></table></div>
<?php include '../includes/footer.php'; ?>
