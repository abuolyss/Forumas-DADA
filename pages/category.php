<?php
/* Kategorijos langas → Įrašo langas, Įrašo forma (kūrimas), Kategorijos šalinimo forma, Kategorijos statistikos langas, Kategorijos uždarymo forma */
require_once __DIR__ . '/../app/bootstrap.php';
$valdiklis = new KategorijosValdiklis();
$id = (int)($_GET['id'] ?? 0);
if (isPost() && currentUser()) {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'uzdaryti') {
        // PA „Uždaryti kategoriją“
        flash($valdiklis->uzdaryti($id, currentUser()) ? 'Kategorija uždaryta – turinys liko matomas.' : 'Kategorijos uždaryti negalima.');
        redirect("category.php?id=$id");
    }
    if ($action === 'salinti') {
        // PA „Šalinti kategoriją“
        if ($valdiklis->salinti($id, currentUser())) { flash('Kategorija pašalinta.'); redirect('../index.php'); }
        flash('Kategorijos pašalinti negalima.');
        redirect("category.php?id=$id");
    }
    if ($action === 'sekti') {
        $rezultatas = $valdiklis->perjungtiPrenumerata($id, currentUser());
        if (!$rezultatas['ok']) {
            flash($rezultatas['klaida'] ?? 'Kategorijos prenumeratos pakeisti negalima.');
        } elseif ($rezultatas['sekama']) {
            flash(isset($rezultatas['klaida']) ? $rezultatas['klaida'] : 'Kategorija sekama. Patvirtinimo laiškas išsiųstas.');
        } else {
            flash('Kategorijos prenumerata pašalinta.');
        }
        redirect("category.php?id=$id");
    }
}
$pageTitle = 'Kategorijos langas'; $base = '../'; include '../includes/header.php';
$cat = $valdiklis->gauti($id);
if (!$cat) { notFoundPanel('Kategorija nerasta', 'Tokia kategorija neegzistuoja arba buvo pašalinta.', '../index.php', 'Grįžti į pagrindinį langą'); include '../includes/footer.php'; exit; }
$open = !$cat['uzrakinta'];
$valdiklis->pazymetiApsilankyma($id, $user);
$sortOptions = ['new' => 'Naujausi', 'likes' => 'Daugiausiai patiktukų', 'comments' => 'Daugiausiai komentarų'];
$sort = isset($sortOptions[$_GET['sort'] ?? '']) ? $_GET['sort'] : 'new';
$catPosts = $valdiklis->irasai($id, $sort);
?>
<div class="breadcrumb"><a href="../index.php">Pagrindinis langas</a> / <?= e($cat['pavadinimas']) ?></div>
<section class="category-hero">
    <div class="category-hero-head">
        <div><span class="status status-<?= $open ? 'open' : 'closed' ?>"><?= $open ? 'Aktyvi kategorija' : 'Uždaryta kategorija' ?></span><h1><?= e($cat['pavadinimas']) ?></h1><p><?= e($cat['aprasymas']) ?></p></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap;justify-content:flex-end;align-content:flex-start">
            <?php if (currentUser()): $sekama = Kategorija::sekama((int)currentUser()['id_naudotojas'], $id); ?>
            <form method="post" action="category.php?id=<?= $id ?>" data-native><?= csrfField() ?><input type="hidden" name="action" value="sekti"><button class="button <?= $sekama ? 'button-ghost' : 'button-soft' ?>">♡ <?= $sekama ? 'Nebesekti kategorijos' : 'Sekti kategoriją' ?></button></form>
            <?php else: ?><a class="button button-soft" href="login.php">♡ Sekti kategoriją</a><?php endif; ?>
            <a class="button button-ghost" href="category-statistics.php?id=<?= $id ?>">Kategorijos statistika</a>
            <?php if ($open): ?><a class="button button-primary" href="post-form.php?category=<?= $id ?>">+ Naujas įrašas</a><?php endif; ?>
        </div>
    </div>
    <div class="category-stats"><div><strong><?= (int)$cat['irasu_skaicius'] ?></strong><span>Įrašų</span></div><div><strong><?= (int)$cat['sekeju_skaicius'] ?></strong><span>Sekėjų</span></div><div><strong><?= e($cat['sukurimo_data']) ?></strong><span>Sukurta</span></div><div><strong><?= e($cat['redagavimo_data'] ?? '—') ?></strong><span>Redaguota</span></div></div>
    <?php if (!$open): ?><div style="margin-top:22px;padding:12px 15px;background:#fff8ed;border-radius:10px;color:#986a2e">Ši kategorija uždaryta. Turinys išlieka matomas, tačiau naujų įrašų ir komentarų pridėti negalima.</div><?php endif; ?>
    <?php if ($role === 'admin'): ?>
    <div style="margin-top:22px;padding-top:18px;border-top:1px solid var(--line);display:flex;gap:8px;align-items:center"><span class="subtle" style="margin-right:auto">Administratoriaus veiksmai</span><?php if ($open): ?><button class="button button-soft button-small" onclick="openForm('category-close-form')">Uždaryti kategoriją</button><?php endif; ?><button class="button button-danger button-small" onclick="openForm('category-delete-form')">Šalinti kategoriją</button></div>
    <?php endif; ?>
</section>

<div class="section-row"><h2 class="section-title">Kategorijos įrašai</h2>
    <form method="get" data-native style="display:flex;gap:8px;align-items:center"><input type="hidden" name="id" value="<?= $id ?>"><label class="subtle" for="sort">Rūšiuoti:</label><select id="sort" name="sort" class="button button-ghost button-small" onchange="this.form.submit()"><?php foreach ($sortOptions as $value => $label): ?><option value="<?= $value ?>" <?= $sort === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></form>
</div>
<div class="post-list">
<?php if (!$catPosts): ?><div class="panel" style="text-align:center;padding:40px"><p class="subtle">Šioje kategorijoje dar nėra įrašų.</p></div><?php endif; ?>
<?php foreach ($catPosts as $post): $pid = (int)$post['id_irasas']; $excerpt = mb_strimwidth(preg_replace('/\s+/u', ' ', $post['iraso_turinys']), 0, 180, '…'); ?>
    <article class="post-card"><?= avatarMarkup($post, $base) ?><div style="flex:1"><h3><a href="post.php?id=<?= $pid ?>"><?= e($post['pavadinimas']) ?></a></h3><p><?= e($excerpt) ?></p><div class="meta"><span><?= e($post['autorius']) ?></span><span>◷ <?= e($post['paskelbimo_data']) ?></span><?php if ($post['redagavimo_data']): ?><span>✎ <?= e($post['redagavimo_data']) ?></span><?php endif; ?><span>♡ <?= (int)$post['patiktuku_skaicius'] ?></span><span>▢ <?= (int)$post['komentaru_skaicius'] ?></span></div></div><a class="button button-ghost button-small" href="post.php?id=<?= $pid ?>">Skaityti</a></article>
<?php endforeach; ?>
</div>

<?php if ($role === 'admin'): ?>
<template id="category-close-form">
    <h2>Kategorijos uždarymo forma</h2>
    <p class="subtle">Uždarius kategoriją „<?= e($cat['pavadinimas']) ?>“, jos įrašai ir komentarai taps tik skaitomi: istorinė informacija liks matoma, tačiau naujų įrašų kurti ar diskutuoti nebus galima.</p>
    <form method="post" action="category.php?id=<?= $id ?>" data-native><?= csrfField() ?><input type="hidden" name="action" value="uzdaryti"><div class="form-actions"><button type="button" class="button button-ghost" onclick="closeModal()">Atšaukti</button><button class="button button-primary">Uždaryti kategoriją</button></div></form>
</template>
<template id="category-delete-form">
    <h2>Kategorijos šalinimo forma</h2>
    <p class="subtle">Ar tikrai norite pašalinti kategoriją „<?= e($cat['pavadinimas']) ?>“? Kartu bus pašalinti visi jos įrašai, komentarai, patiktukai, nuotraukos, cenzūros pažeidimai, aplankytų kategorijų įrašai ir kategorijos prenumeratos. Veiksmo atšaukti negalima.</p>
    <form method="post" action="category.php?id=<?= $id ?>" data-native><?= csrfField() ?><input type="hidden" name="action" value="salinti"><div class="form-actions"><button type="button" class="button button-ghost" onclick="closeModal()">Atšaukti</button><button class="button button-danger">Patvirtinti šalinimą</button></div></form>
</template>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>
