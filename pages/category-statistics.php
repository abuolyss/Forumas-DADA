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

$dienos = (int)($_GET['period'] ?? 7);
if (!in_array($dienos, [7, 30, 365], true)) $dienos = 7;

$statistikosValdiklis = new KategorijosStatistikosValdiklis();
[$isitraukimas, $augimas] = $statistikosValdiklis->atnaujintiRodiklius($id, $dienos);
$grafikoDuomenys = $statistikosValdiklis->gautiGrafikoDuomenis($id, $dienos);

$maxIsitraukimas = max(1, max(array_map(static fn($d) => max($d['komentarai'], $d['patiktukai']), $grafikoDuomenys)));
$maxIrasai = max(1, max(array_column($grafikoDuomenys, 'irasai')));

$grafikoTaskai = static function (array $duomenys, string $laukas, int $max): string {
    $taskai = [];
    $kiekis = count($duomenys);
    foreach ($duomenys as $i => $eilute) {
        $x = 44 + ($kiekis > 1 ? ($i / ($kiekis - 1)) * 558 : 279);
        $y = 14 + (1 - ((int)$eilute[$laukas] / $max)) * 112;
        $taskai[] = number_format($x, 1, '.', '') . ',' . number_format($y, 1, '.', '');
    }
    return implode(' ', $taskai);
};

$komentaruTaskai = $grafikoTaskai($grafikoDuomenys, 'komentarai', $maxIsitraukimas);
$patiktukuTaskai = $grafikoTaskai($grafikoDuomenys, 'patiktukai', $maxIsitraukimas);
$irasuTaskai = $grafikoTaskai($grafikoDuomenys, 'irasai', $maxIrasai);
// X ašies datos pritaikomos pagal laikotarpį, kad etiketės nesusigrūstų.
$xAxisTicks = [];
$menesiuPavadinimai = [1 => 'Sau', 2 => 'Vas', 3 => 'Kov', 4 => 'Bal', 5 => 'Geg', 6 => 'Bir', 7 => 'Lie', 8 => 'Rgp', 9 => 'Rgs', 10 => 'Spa', 11 => 'Lap', 12 => 'Gru'];
$taskuKiekis = count($grafikoDuomenys);
$paskutinisIndeksas = max(0, $taskuKiekis - 1);

if ($dienos <= 7) {
    // Savaitės grafike rodome kiekvieną dieną.
    $xAxisIndeksai = range(0, $paskutinisIndeksas);
} elseif ($dienos <= 30) {
    // Mėnesio grafike rodome maždaug kas penktą dieną.
    $xAxisIndeksai = range(0, $paskutinisIndeksas, 5);
    if (!in_array($paskutinisIndeksas, $xAxisIndeksai, true)) $xAxisIndeksai[] = $paskutinisIndeksas;
} else {
    // Metų grafike rodome mėnesių pradžias, taip pat pirmą ir paskutinę dieną.
    $xAxisIndeksai = [0];
    foreach ($grafikoDuomenys as $indeksas => $eilute) {
        if ($indeksas > 0 && $indeksas < $paskutinisIndeksas && substr($eilute['data'], 8, 2) === '01') {
            $xAxisIndeksai[] = $indeksas;
        }
    }
    if ($paskutinisIndeksas > 0) $xAxisIndeksai[] = $paskutinisIndeksas;
}

foreach (array_unique($xAxisIndeksai) as $indeksas) {
    $data = new DateTimeImmutable($grafikoDuomenys[$indeksas]['data']);
    $yraMenesioPradzia = $data->format('d') === '01';
    $etikete = ($dienos === 365 && $yraMenesioPradzia)
        ? $menesiuPavadinimai[(int)$data->format('n')]
        : $data->format('d.m');
    $x = 44 + ($paskutinisIndeksas > 0 ? ($indeksas / $paskutinisIndeksas) * 558 : 279);
    $lygiavimas = $indeksas === 0 ? 'start' : ($indeksas === $paskutinisIndeksas ? 'end' : 'middle');
    $xAxisTicks[] = ['x' => number_format($x, 1, '.', ''), 'label' => $etikete, 'anchor' => $lygiavimas];
}
?>
<style>
    .chart.chart-data {
        height: 190px;
        padding: 12px 10px 8px;
        background: #fff;
    }

    .chart.chart-data:after {
        display: none;
    }

    .chart-data svg {
        width: 100%;
        height: 100%;
        display: block;
        overflow: visible;
    }

    .chart-gridline {
        stroke: #e7ebf2;
        stroke-width: 1;
    }

    .chart-axis-text {
        fill: #758095;
        font-size: 10px;
    }

    .chart-axis-date {
        fill: #596579;
        font-size: 9px;
        font-weight: 600;
    }

    .chart-axis-tick {
        stroke: #cfd6e2;
        stroke-width: 1;
    }

    .chart-line {
        fill: none;
        stroke-width: 2.8;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .chart-line-comments {
        stroke: #5366e8;
    }

    .chart-line-likes {
        stroke: #30a465;
    }

    .chart-line-posts {
        stroke: #5366e8;
    }

    .chart-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
        margin-top: 12px;
        color: #758095;
        font-size: 12px;
    }

    .chart-legend span {
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .chart-legend i {
        width: 9px;
        height: 9px;
        border-radius: 50%;
        display: inline-block;
    }

    .chart-legend .legend-comments {
        background: #5366e8;
    }

    .chart-legend .legend-likes {
        background: #30a465;
    }

    .chart-legend .legend-posts {
        background: #5366e8;
    }
</style>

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

<div class="panel" style="margin-bottom:18px;padding:24px;display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap">
    <div>
        <h2 style="margin:0 0 5px">Laikotarpis</h2>
        <span class="subtle">Lyginama su ankstesniu tokios pat trukmės laikotarpiu.</span>
    </div>
    <div style="display:flex;gap:7px;flex-wrap:wrap">
        <a class="button <?= $dienos === 7 ? 'button-soft' : 'button-ghost' ?> button-small" href="?id=<?= $id ?>&period=7">7 dienos</a>
        <a class="button <?= $dienos === 30 ? 'button-soft' : 'button-ghost' ?> button-small" href="?id=<?= $id ?>&period=30">30 dienų</a>
        <a class="button <?= $dienos === 365 ? 'button-soft' : 'button-ghost' ?> button-small" href="?id=<?= $id ?>&period=365">Metai</a>
    </div>
</div>

<div class="grid stats-grid">
    <div class="stat-card">
        <div class="eyebrow">Įsitraukimo balas</div>
        <div class="stat-number"><?= $isitraukimas['balas'] !== null ? number_format($isitraukimas['balas'], 2, ',', ' ') : '—' ?></div>
        <div class="trend">
            <?php if ($isitraukimas['busena'] === 'apskaiciuota'): ?>
                <?= $isitraukimas['komentarai'] ?> komentarų, <?= $isitraukimas['irasu_patiktukai'] ?> įrašų patiktukų
            <?php else: ?>
                Nėra įrašų skaičiavimui.
            <?php endif; ?>
        </div>
        <div class="chart chart-data">
            <svg viewBox="0 0 620 160" role="img" aria-label="Kasdienis komentarų ir įrašų patiktukų skaičius">
                <line class="chart-gridline" x1="42" y1="14" x2="608" y2="14" />
                <line class="chart-gridline" x1="42" y1="70" x2="608" y2="70" />
                <line class="chart-gridline" x1="42" y1="126" x2="608" y2="126" />
                <text class="chart-axis-text" x="5" y="17"><?= $maxIsitraukimas ?></text>
                <text class="chart-axis-text" x="20" y="129">0</text>
                <polyline class="chart-line chart-line-comments" points="<?= e($komentaruTaskai) ?>" />
                <polyline class="chart-line chart-line-likes" points="<?= e($patiktukuTaskai) ?>" />
                <?php foreach ($xAxisTicks as $tick): ?>
                    <line class="chart-axis-tick" x1="<?= $tick['x'] ?>" y1="126" x2="<?= $tick['x'] ?>" y2="131" />
                    <text class="chart-axis-text chart-axis-date" x="<?= $tick['x'] ?>" y="148" text-anchor="<?= $tick['anchor'] ?>"><?= e($tick['label']) ?></text>
                <?php endforeach; ?>
            </svg>
        </div>
        <div class="chart-legend"><span><i class="legend-comments"></i>Komentarai</span><span><i class="legend-likes"></i>Įrašų patiktukai</span></div>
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
                Dabartinis laikotarpis: <?= $augimas['dabartinis'] ?> įrašų. Ankstesnis: <?= $augimas['ankstesnis'] ?> įrašų.
            <?php elseif ($augimas['busena'] === 'nauja_veikla'): ?>
                Dabartiniu laikotarpiu: <?= $augimas['dabartinis'] ?> įrašų. Ankstesniu laikotarpiu įrašų nebuvo.
            <?php else: ?>
                Abiem laikotarpiais įrašų nebuvo.
            <?php endif; ?>
        </div>
        <div class="chart chart-data">
            <svg viewBox="0 0 620 160" role="img" aria-label="Kasdien paskelbtų įrašų skaičius">
                <line class="chart-gridline" x1="42" y1="14" x2="608" y2="14" />
                <line class="chart-gridline" x1="42" y1="70" x2="608" y2="70" />
                <line class="chart-gridline" x1="42" y1="126" x2="608" y2="126" />
                <text class="chart-axis-text" x="5" y="17"><?= $maxIrasai ?></text>
                <text class="chart-axis-text" x="20" y="129">0</text>
                <polyline class="chart-line chart-line-posts" points="<?= e($irasuTaskai) ?>" />
                <?php foreach ($xAxisTicks as $tick): ?>
                    <line class="chart-axis-tick" x1="<?= $tick['x'] ?>" y1="126" x2="<?= $tick['x'] ?>" y2="131" />
                    <text class="chart-axis-text chart-axis-date" x="<?= $tick['x'] ?>" y="148" text-anchor="<?= $tick['anchor'] ?>"><?= e($tick['label']) ?></text>
                <?php endforeach; ?>
            </svg>
        </div>
        <div class="chart-legend"><span><i class="legend-posts"></i>Paskelbti įrašai</span></div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>