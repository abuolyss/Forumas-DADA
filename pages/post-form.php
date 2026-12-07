<?php
/* Įrašo forma – bendra įrašo kūrimui (iš Kategorijos lango) ir redagavimui (iš Įrašo lango).
   ?category=ID – PA „Įkelti įrašą“, ?id=ID – PA „Redaguoti įrašą“. */
require_once __DIR__ . '/../app/bootstrap.php';
$valdiklis = new IrasuValdiklis();
$editId = isset($_GET['id']) ? (int)$_GET['id'] : null;
$isEdit = $editId !== null;
$user = currentUser();
$errors = [];

if ($user) {
    if ($isEdit) {
        $post = Irasas::rasti($editId);
        $blocked = $valdiklis->tikrintiRedagavima($post, $user);
        $categoryId = (int)($post['fk_kategorija'] ?? 0);
    } else {
        $categoryId = (int)($_POST['kategorija'] ?? $_GET['category'] ?? 0);
        $blocked = $valdiklis->tikrintiKategorija((int)($_GET['category'] ?? 0));
    }
    if (!$blocked && isPost()) {
        verifyCsrf();
        $result = $isEdit ? $valdiklis->redaguoti($editId, $user, $_POST, $_FILES) : $valdiklis->sukurti($user, $_POST, $_FILES);
        if ($result['ok']) {
            flash($isEdit ? 'Įrašas atnaujintas.' : 'Įrašas paskelbtas.');
            redirect('post.php?id=' . ($isEdit ? $editId : $result['id']));
        }
        $errors = $result['errors'];
    }
}

$pageTitle = 'Įrašo forma'; $base = '../'; include '../includes/header.php';
$category = Kategorija::rasti($categoryId);
$cancelUrl = $isEdit && $post ? "post.php?id=$editId" : ($category ? "category.php?id=$categoryId" : '../index.php');
$val = fn(string $key, string $fallback = '') => e(isPost() ? ($_POST[$key] ?? '') : $fallback);
$err = fn(string $k) => isset($errors[$k]) ? '<small class="field-error">' . e($errors[$k]) . '</small>' : '';
?>
<div class="form-page">
<div class="breadcrumb"><a href="../index.php">Pagrindinis langas</a><?php if ($category): ?> / <a href="category.php?id=<?= $categoryId ?>"><?= e($category['pavadinimas']) ?></a><?php endif; ?> / <?= $isEdit ? 'Įrašo redagavimas' : 'Naujas įrašas' ?></div>
<div class="panel form-card">
<?php if ($blocked): ?>
    <h1 class="page-title" style="font-size:28px">Veiksmas negalimas</h1><p class="subtle"><?= e($blocked) ?></p><div class="form-actions"><a class="button button-primary" href="<?= e($cancelUrl) ?>">Grįžti</a></div>
<?php else: ?>
    <div class="eyebrow"><?= $isEdit ? e($category['pavadinimas']) : 'Bendruomenės pokalbis' ?></div>
    <h1 class="page-title" style="font-size:30px"><?= $isEdit ? 'Redaguoti įrašą' : 'Naujas įrašas' ?></h1>
    <p class="subtle"><?= $isEdit ? 'Pakeiskite įrašo pavadinimą, turinį ar nuotraukas.' : 'Pasirinkite kategoriją, įveskite pavadinimą ir turinį.' ?></p>
    <?php if (isset($errors['bendra'])): ?><div class="form-error"><?= e($errors['bendra']) ?></div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" data-native><?= csrfField() ?>
        <div class="form-grid">
            <?php if (!$isEdit): ?>
            <div class="field full"><label for="kategorija">Kategorija</label><select id="kategorija" name="kategorija" required><?php foreach (Kategorija::atidarytos() as $c): ?><option value="<?= (int)$c['id_kategorija'] ?>" <?= (int)$c['id_kategorija'] === $categoryId ? 'selected' : '' ?>><?= e($c['pavadinimas']) ?></option><?php endforeach; ?></select><?= $err('kategorija') ?></div>
            <?php endif; ?>
            <div class="field full"><label for="pavadinimas">Įrašo pavadinimas</label><input id="pavadinimas" name="pavadinimas" required maxlength="150" placeholder="Sugalvokite aiškų pavadinimą" value="<?= $val('pavadinimas', $isEdit ? $post['pavadinimas'] : '') ?>"><?= $err('pavadinimas') ?></div>
            <div class="field full"><label for="turinys">Turinys</label><textarea id="turinys" name="turinys" required maxlength="10000" placeholder="Kuo norite pasidalinti?" style="min-height:200px"><?= $val('turinys', $isEdit ? $post['iraso_turinys'] : '') ?></textarea><?= $err('turinys') ?></div>
            <?php if ($isEdit): $photos = Nuotrauka::irasoNuotraukos($editId); ?>
            <div class="field full"><label>Esamos nuotraukos</label><?php if (!$photos): ?><span class="subtle">Įrašas neturi nuotraukų.</span><?php else: ?><div class="post-photos" style="margin:6px 0"><?php foreach ($photos as $ph): ?><div class="photo-remove"><img src="<?= e($base . $ph['failas']) ?>" alt=""><label><input type="checkbox" name="salinti_nuotraukas[]" value="<?= (int)$ph['id_nuotrauka'] ?>"> Pašalinti</label></div><?php endforeach; ?></div><?php endif; ?></div>
            <?php endif; ?>
            <div class="field full"><label for="nuotraukos"><?= $isEdit ? 'Pridėti nuotraukų' : 'Nuotraukos (neprivaloma)' ?></label><input id="nuotraukos" name="nuotraukos[]" type="file" accept="image/jpeg,image/png,image/gif,image/webp" multiple><small class="subtle">Iki 5 nuotraukų, kiekviena iki 5 MB (JPG, PNG, GIF, WEBP).</small><?= $err('nuotraukos') ?></div>
        </div>
        <div class="form-actions"><a class="button button-ghost" href="<?= e($cancelUrl) ?>">Atšaukti</a><button class="button button-primary"><?= $isEdit ? 'Išsaugoti pakeitimus' : 'Paskelbti įrašą' ?></button></div>
    </form>
<?php endif; ?>
</div></div>
<?php include '../includes/footer.php'; ?>
