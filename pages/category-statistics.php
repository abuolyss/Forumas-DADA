<?php
$pageTitle = 'Kategorijos statistikos langas';
$base = '../';
include '../includes/header.php';

$valdiklis = new KategorijosValdiklis();
$all = $valdiklis->visos();

$id = (int)($_GET['id'] ?? 0);
$cat = $valdiklis->gauti($id);

if (!$cat) {
    notFoundPanel('Kategorija nerasta', 'Tokia kategorija neegzistuoja.', '../index.php');
    include '../includes/footer.php';
    exit;
}

// Pasirenkamas laikotarpis pagal kuri duomenis rinksim
$dienos = (int)($_GET['period'] ?? 7);
if (!in_array($dienos, [7, 30, 365], true)) $dienos = 7;

// Apskaiciuojami rodikliai
$isitraukimas = $valdiklis->skaiciuotiIsitraukimoBala($id, $dienos);
$augimas = $valdiklis->skaiciuotiAugimoRodikli($id, $dienos);
?>

<div class="breadcrumb"><a href="../index.php">Pagrindinis langas</a> / <a href="category.php?id=<?= $id ?>"><?= e($cat['pavadinimas']) ?></a> / Statistika</div>

<div class="page-head">
    <div>
        <div class="eyebrow">Analitika</div>
        <h1 class="page-title">Kategorijos statistika</h1>
        <p class="subtle">Pasirinkite kategoriją ir laikotarpį, pagal kuriuos formuojama statistika.</p>
    </div>
    <select class="button button-ghost" onchange="location.href='category-statistics.php?id='+this.value+'&period=<?= $dienos ?>'">
        <?php foreach ($all as $c): ?>
            <option value="<?= (int)$c['id_kategorija'] ?>" <?= $id === (int)$c['id_kategorija'] ? 'selected' : '' ?>><?= e($c['pavadinimas']) ?></option>
        <?php endforeach; ?>
    </select>
</div>

<div class="panel" style="margin-bottom:18px;padding:24px;display:flex;justify-content:space-between;align-items:center">
    <div>
        <h2 style="margin:0 0 5px">Laikotarpis</h2>
        <span class="subtle">Lyginama su ankstesniu tokios pat trukmės laikotarpiu.</span>
    </div>
    <div style="display:flex;gap:7px">
        <a class="button <?= $dienos === 7 ? 'button-soft' : 'button-ghost' ?> button-small" href="?id=<?= $id ?>&period=7">7 dienos</a>
        <a class="button <?= $dienos === 30 ? 'button-soft' : 'button-ghost' ?> button-small" href="?id=<?= $id ?>&period=30">30 dienų</a>
        <a class="button <?= $dienos === 365 ? 'button-soft' : 'button-ghost' ?> button-small" href="?id=<?= $id ?>&period=365">Metai</a>
    </div>
</div>

<div class="grid stats-grid">
    <div class="stat-card">
        <div class="eyebrow">Įsitraukimo balas</div>
        <div class="stat-number">
            <?= $isitraukimas['balas'] !== null ? number_format($isitraukimas['balas'], 2, ',', ' ') : '—' ?>
        </div>
        <div class="trend">
            <?php if ($isitraukimas['busena'] === 'apskaiciuota'): ?>
                <?= $isitraukimas['komentarai'] ?> komentarų,
                <?= $isitraukimas['irasu_patiktukai'] ?> įrašų patiktukų,
            <?php else: ?>
                Nėra įrašų skaičiavimui.
            <?php endif; ?>
        </div>
        <div class="chart"></div>
    </div>

    <div class="stat-card">
        <div class="eyebrow">Augimo rodiklis</div>

        <div class="stat-number">
            <?php if ($augimas['rodiklis'] !== null): ?>
                <?= ($augimas['rodiklis'] > 0 ? '+' : '') . number_format($augimas['rodiklis'], 2, ',', ' ') ?>%
            <?php elseif ($augimas['busena'] === 'nauja_veikla'): ?>
                Nauja veikla
            <?php else: ?>
                —
            <?php endif; ?>
        </div>

        <div class="trend">
            <?php if ($augimas['busena'] === 'apskaiciuota'): ?>
                Dabartinis laikotarpis: <?= $augimas['dabartinis'] ?> įrašų.
                Ankstesnis: <?= $augimas['ankstesnis'] ?> įrašų.
            <?php elseif ($augimas['busena'] === 'nauja_veikla'): ?>
                Dabartiniu laikotarpiu: <?= $augimas['dabartinis'] ?> įrašų.
                Ankstesniu laikotarpiu įrašų nebuvo.
            <?php else: ?>
                Abiem laikotarpiais įrašų nebuvo.
            <?php endif; ?>
        </div>

        <div class="chart"></div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>