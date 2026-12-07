<?php
/* Kategorijos statistikos langas (skaičiavimas – TODO, kito komandos nario dalis; rodomos DB saugomos reikšmės) */
$pageTitle = 'Kategorijos statistikos langas'; $base = '../'; include '../includes/header.php';
$valdiklis = new KategorijosValdiklis();
$all = $valdiklis->visos();
$id = (int)($_GET['id'] ?? 0); $cat = $valdiklis->gauti($id);
if (!$cat) { notFoundPanel('Kategorija nerasta', 'Tokia kategorija neegzistuoja.', '../index.php'); include '../includes/footer.php'; exit; }
?>
<div class="breadcrumb"><a href="../index.php">Pagrindinis langas</a> / <a href="category.php?id=<?= $id ?>"><?= e($cat['pavadinimas']) ?></a> / Statistika</div>
<div class="page-head"><div><div class="eyebrow">Analitika</div><h1 class="page-title">Kategorijos statistika</h1><p class="subtle">Pasirinkite kategoriją ir laikotarpį, pagal kuriuos formuojama statistika.</p></div><select class="button button-ghost" onchange="location.href='category-statistics.php?id='+this.value"><?php foreach ($all as $c): ?><option value="<?= (int)$c['id_kategorija'] ?>" <?= $id === (int)$c['id_kategorija'] ? 'selected' : '' ?>><?= e($c['pavadinimas']) ?></option><?php endforeach; ?></select></div>
<div class="panel" style="margin-bottom:18px;padding:24px;display:flex;justify-content:space-between;align-items:center"><div><h2 style="margin:0 0 5px">Laikotarpis</h2><span class="subtle">Statistikos skaičiavimas dar neįgyvendintas.</span></div><div style="display:flex;gap:7px"><button class="button button-soft button-small" data-range>7 dienos</button><button class="button button-ghost button-small" data-range>30 dienų</button><button class="button button-ghost button-small" data-range>Metai</button></div></div>
<div class="grid stats-grid"><div class="stat-card"><div class="eyebrow">Įsitraukimo balas</div><div class="stat-number"><?= round((float)$cat['isitraukimo_balas'], 2) ?></div><div class="trend">Duomenys ruošiami</div><div class="chart"></div></div><div class="stat-card"><div class="eyebrow">Augimo rodiklis</div><div class="stat-number"><?= round((float)$cat['augimo_rodiklis'], 2) ?></div><div class="trend">Duomenys ruošiami</div><div class="chart"></div></div></div>
<?php include '../includes/footer.php'; ?>
