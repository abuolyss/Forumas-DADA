<?php
/* Pagrindinis langas → Registracijos langas, Prisijungimo langas, Administravimas, Kategorijos langas, Paskyros langas */
$pageTitle = 'Pagrindinis langas'; $base = ''; include 'includes/header.php';
$statistikosValdiklis = new KategorijosStatistikosValdiklis();
foreach ((new KategorijosValdiklis())->visos() as $c) $statistikosValdiklis->atnaujintiRodiklius((int)$c['id_kategorija'], 7);
$categories = (new KategorijosValdiklis())->visos();
?>
<section class="hero"><div><div class="eyebrow" style="color:#aebcff">DADA bendruomenė</div><h1>Vieta idėjoms, kurios nusipelno pokalbio.</h1><p>Atraskite įdomias diskusijas, pasidalykite savo patirtimi ir raskite žmones, kuriems rūpi tie patys dalykai.</p><a class="button button-primary" href="#kategorijos">Naršyti kategorijas <span>↓</span></a></div><div style="width:260px;position:relative;z-index:1;align-self:center"><div class="panel" style="background:#ffffff12;border-color:#ffffff20;color:#fff;backdrop-filter:blur(8px)"><div class="eyebrow" style="color:#b9c5ff">Šiandien DADA</div><div style="font:700 33px 'Space Grotesk';margin:12px 0"><?= count($categories) ?></div><div style="color:#cbd6ef">kategorijos diskusijoms</div></div></div></section>
<div class="two-col">
<section>
<div class="section-row" id="kategorijos"><h2 class="section-title">Kategorijos</h2><span class="subtle"><?= count($categories) ?> kategorijos</span></div>
<?php if (!$categories): ?><div class="panel" style="text-align:center;padding:40px"><p class="subtle">Kategorijų dar nėra.</p></div><?php endif; ?>
<div class="grid category-grid" style="grid-template-columns:repeat(2,1fr)"><?php foreach ($categories as $cat): $id = (int)$cat['id_kategorija']; ?><article class="category-card" style="--accent:<?= categoryAccent($id) ?>"><div class="category-top"><div class="category-icon"><?= e(categoryIcon($id)) ?></div><span class="status status-<?= $cat['uzrakinta'] ? 'closed' : 'open' ?>"><?= $cat['uzrakinta'] ? 'Uždaryta' : 'Aktyvi' ?></span></div><h3><?= e($cat['pavadinimas']) ?></h3><p><?= e($cat['aprasymas']) ?></p><div class="meta"><span>◷ <?= (int)$cat['irasu_skaicius'] ?> įrašai</span><span>♧ <?= (int)$cat['sekeju_skaicius'] ?> sekėjai</span></div><div class="category-footer"><span class="subtle">Įsitraukimas <strong><?= round((float)$cat['isitraukimo_balas'], 1) ?></strong> · Augimas <strong><?= round((float)$cat['augimo_rodiklis']) ?>%</strong></span><a class="button button-soft button-small" href="pages/category.php?id=<?= $id ?>">Atidaryti</a></div></article><?php endforeach; ?></div>
</section>
<aside><div class="section-row"><h2 class="section-title">Daugiausiai įrašų</h2></div><div class="panel side-panel"><?php $top = $categories; usort($top, fn($a, $b) => $b['irasu_skaicius'] <=> $a['irasu_skaicius']); foreach (array_slice($top, 0, 3) as $n => $cat): ?><a class="mini-item" href="pages/category.php?id=<?= (int)$cat['id_kategorija'] ?>"><div class="category-icon"><?= sprintf('%02d', $n + 1) ?></div><div><strong><?= e($cat['pavadinimas']) ?></strong><small><?= (int)$cat['irasu_skaicius'] ?> įrašai</small></div></a><?php endforeach; ?></div></aside>
</div>
<?php include 'includes/footer.php'; ?>
