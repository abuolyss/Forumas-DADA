<?php
/* Įrašo langas → Įrašo forma (redagavimas), Įrašo šalinimo forma, Komentaro rašymo forma, Komentaro redagavimo forma */
require_once __DIR__ . '/../app/bootstrap.php';
$id = (int)($_GET['id'] ?? 0);
$irasuValdiklis = new IrasuValdiklis();

// --- Veiksmai (POST) ---
if (isPost() && currentUser()) {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'komentuoti') {
        // PA „Įkelti komentarą“ (su cenzūros filtru)
        $result = (new KomentaruValdiklis())->ikeltiKomentara($id, currentUser(), (string)($_POST['komentaras'] ?? ''));
        if ($result['ok']) {
            flash($result['cenzuruota'] ? 'Komentaras paskelbtas. Dalis teksto užcenzūruota.' : 'Komentaras paskelbtas.');
        } else {
            flash($result['error']);
            $_SESSION['old_comment'] = (string)($_POST['komentaras'] ?? '');
        }
        redirect("post.php?id=$id#komentarai");
    }
    if ($action === 'komentaro_redagavimas') {
        // PA „Redaguoti komentarą“
        $result = (new KomentaruValdiklis())->redaguotiKomentara((int)($_POST['komentaras_id'] ?? 0), currentUser(), (string)($_POST['komentaras'] ?? ''));
        flash($result['ok'] ? ($result['cenzuruota'] ? 'Komentaras atnaujintas. Dalis teksto užcenzūruota.' : 'Komentaras atnaujintas.') : $result['error']);
        redirect("post.php?id=$id#komentarai");
    }
    if ($action === 'komentaro_salinimas') {
        // PA „Šalinti komentarą“
        $result = (new KomentaruValdiklis())->salintiKomentara((int)($_POST['komentaras_id'] ?? 0), currentUser());
        flash($result['ok'] ? 'Komentaras pašalintas.' : $result['error']);
        redirect("post.php?id=$id#komentarai");
    }
    if ($action === 'salinti') {
        // PA „Šalinti įrašą“
        $kategorijaId = $irasuValdiklis->salinti($id, currentUser());
        if ($kategorijaId !== null) {
            flash('Įrašas pašalintas.');
            redirect("category.php?id=$kategorijaId");
        }
        flash('Įrašo pašalinti negalima.');
        redirect("post.php?id=$id");
    }
}

$pageTitle = 'Įrašo langas';
$base = '../';
include '../includes/header.php';

// --- PA „Peržiūrėti įrašą“ ---
$data = $irasuValdiklis->perziureti($id);
if (!$data) {
    notFoundPanel('Įrašas nerastas', 'Toks įrašas neegzistuoja arba buvo pašalintas.', '../index.php', 'Grįžti į pagrindinį langą');
    include '../includes/footer.php';
    exit;
}
['irasas' => $post, 'kategorija' => $cat, 'autorius' => $author, 'nuotraukos' => $photos, 'komentarai' => $postComments] = $data;
$open = !$cat['uzrakinta'];
$canEdit = $irasuValdiklis->galiRedaguoti($post, $cat, $user);
$canDelete = $irasuValdiklis->galiSalinti($post, $user);
$likedPost = Patiktukas::naudotojoPatikti('irasas', [$id], (int)$user['id_naudotojas']) !== [];
$likedComments = Patiktukas::naudotojoPatikti('komentaras', array_map(fn($c) => (int)$c['id_komentaras'], $postComments), (int)$user['id_naudotojas']);
$oldComment = $_SESSION['old_comment'] ?? null;
unset($_SESSION['old_comment']);
if ($oldComment !== null && $open) $openFormOnLoad = 'comment-create-form';
?>
<div class="breadcrumb"><a href="../index.php">Pagrindinis langas</a> / <a href="category.php?id=<?= (int)$cat['id_kategorija'] ?>"><?= e($cat['pavadinimas']) ?></a> / Įrašas</div>
<article class="post-page">
    <div class="panel post-detail">
        <div class="eyebrow"><?= e($cat['pavadinimas']) ?><?= $open ? '' : ' · uždaryta kategorija' ?></div>
        <h1><?= e($post['pavadinimas']) ?></h1>
        <div style="display:flex;align-items:center;gap:11px"><?= avatarMarkup($author, $base) ?><div><a class="link" href="profile.php?id=<?= (int)$author['id_naudotojas'] ?>"><?= e($author['slapyvardis']) ?></a>
                <div class="comment-meta">Paskelbta <?= e($post['paskelbimo_data']) ?><?= $post['redagavimo_data'] ? ' · redaguota ' . e($post['redagavimo_data']) : '' ?></div>
            </div>
        </div>
        <div class="post-content"><?php foreach (preg_split("/\n\s*\n/", $post['iraso_turinys']) as $paragraph): ?><p><?= nl2br(e($paragraph)) ?></p><?php endforeach; ?></div>
        <?php if ($photos): ?><div class="post-photos"><?php foreach ($photos as $ph): ?><a href="<?= e($base . $ph['failas']) ?>" target="_blank" rel="noopener"><img src="<?= e($base . $ph['failas']) ?>" alt="Įrašo nuotrauka"></a><?php endforeach; ?></div><?php endif; ?>
        <div class="post-actions">
            <button class="like-button<?= $likedPost ? ' liked' : '' ?>" data-like-type="irasas" data-like-id="<?= $id ?>" data-like-url="like.php" onclick="like(this)">♡ Patinka <span><?= (int)$post['patiktuku_skaicius'] ?></span></button>
            <?php if ($open): ?><button class="button button-soft" onclick="openForm('comment-create-form')">Komentuoti</button><?php endif; ?>
            <?php if ($canEdit || $canDelete): ?><span style="margin-left:auto;display:flex;gap:8px">
                    <?php if ($canEdit): ?><a class="button button-ghost" href="post-form.php?id=<?= $id ?>">Redaguoti</a><?php endif; ?>
                    <?php if ($canDelete): ?><button class="button button-danger" onclick="openForm('post-delete-form')">Šalinti</button><?php endif; ?>
                </span><?php endif; ?>
        </div>
    </div>

    <section class="comments" id="komentarai">
        <div class="section-row">
            <h2 class="section-title">Komentarai</h2><span class="subtle"><?= count($postComments) ?> komentarai</span>
        </div>
        <?php if (!$postComments): ?><div class="panel" style="text-align:center;padding:30px">
                <p class="subtle" style="margin:0">Komentarų dar nėra.<?= $open ? ' Būkite pirmas!' : '' ?></p>
            </div><?php endif; ?>
        <?php foreach ($postComments as $comment): $cid = (int)$comment['id_komentaras'];
            $own = (int)$comment['fk_naudotojas'] === (int)$user['id_naudotojas']; ?>
            <div class="comment"><?= avatarMarkup($comment, $base) ?><div class="comment-body">
                    <strong><?= e($comment['autorius']) ?></strong><span class="comment-meta"> · <?= e($comment['ikelimo_data']) ?></span>
                    <p><?= nl2br(e($comment['komentaro_turinys'])) ?></p>
                    <div style="display:flex;gap:8px;align-items:center">
                        <button class="like-button<?= in_array($cid, $likedComments, true) ? ' liked' : '' ?>" data-like-type="komentaras" data-like-id="<?= $cid ?>" data-like-url="like.php" onclick="like(this)">♡ <span><?= (int)$comment['patiktuku_skaicius'] ?></span></button>
                        <?php if ($own && $open): ?><button class="button button-ghost button-small" onclick="openForm('comment-edit-form-<?= $cid ?>')">Redaguoti</button><?php endif; ?>
                        <?php if ($own): ?><button class="button button-ghost button-small" onclick="openForm('comment-delete-form-<?= $cid ?>')">Šalinti</button><?php endif; ?>
                    </div>
                </div>
            </div>
            <?php if ($own && $open): ?>
                <template id="comment-edit-form-<?= $cid ?>">
                    <h2>Komentaro redagavimo forma</h2>
                    <form method="post" action="post.php?id=<?= $id ?>" data-native><?= csrfField() ?><input type="hidden" name="action" value="komentaro_redagavimas"><input type="hidden" name="komentaras_id" value="<?= $cid ?>">
                        <div class="field"><label>Komentaras</label><textarea name="komentaras" required maxlength="2000" style="min-height:120px"><?= e($comment['komentaro_turinys']) ?></textarea></div>
                        <div class="subtle" style="font-size:12px;margin:10px 0">✓ Pakeistas tekstas patikrinamas cenzūros filtru.</div>
                        <div class="form-actions"><button type="button" class="button button-ghost" onclick="closeModal()">Atšaukti</button><button class="button button-primary">Išsaugoti</button></div>
                    </form>
                </template>
            <?php endif; ?>
            <?php if ($own): ?>
                <template id="comment-delete-form-<?= $cid ?>">
                    <h2>Komentaro šalinimo forma</h2>
                    <p class="subtle">Ar tikrai norite ištrinti šį komentarą kartu su jo turiniu?</p>
                    <form method="post" action="post.php?id=<?= $id ?>" data-native><?= csrfField() ?><input type="hidden" name="action" value="komentaro_salinimas"><input type="hidden" name="komentaras_id" value="<?= $cid ?>">
                        <div class="form-actions"><button type="button" class="button button-ghost" onclick="closeModal()">Atšaukti</button><button class="button button-danger">Patvirtinti šalinimą</button></div>
                    </form>
                </template>
            <?php endif; ?>
        <?php endforeach; ?>
    </section>
</article>

<?php if ($open): ?>
    <template id="comment-create-form">
        <h2>Komentaro rašymo forma</h2>
        <form method="post" action="post.php?id=<?= $id ?>" data-native><?= csrfField() ?><input type="hidden" name="action" value="komentuoti">
            <div class="field"><label for="komentaras">Komentaras</label><textarea id="komentaras" name="komentaras" required maxlength="2000" placeholder="Parašykite savo mintį..." style="min-height:120px"><?= e($oldComment) ?></textarea></div>
            <div class="subtle" style="font-size:12px;margin:10px 0">✓ Komentaro tekstas prieš paskelbiant patikrinamas cenzūros filtru<?= LlmSasaja::ijungta() ? ' (žodžių šaknys nustatomos per LLM)' : '' ?>.</div>
            <div class="form-actions"><button type="button" class="button button-ghost" onclick="closeModal()">Atšaukti</button><button class="button button-primary">Paskelbti komentarą</button></div>
        </form>
    </template>
<?php endif; ?>
<?php if ($canDelete): ?>
    <template id="post-delete-form">
        <h2>Įrašo šalinimo forma</h2>
        <p class="subtle">Ar tikrai norite pašalinti įrašą „<?= e($post['pavadinimas']) ?>“? Kartu bus pašalinti visi jo komentarai, patiktukai ir nuotraukos. Veiksmo atšaukti negalima.</p>
        <form method="post" action="post.php?id=<?= $id ?>" data-native><?= csrfField() ?><input type="hidden" name="action" value="salinti">
            <div class="form-actions"><button type="button" class="button button-ghost" onclick="closeModal()">Atšaukti</button><button class="button button-danger">Patvirtinti šalinimą</button></div>
        </form>
    </template>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>