<?php
/* Registracijos langas → Registracijos valdiklis */
require_once __DIR__ . '/../app/bootstrap.php';
if (currentUser()) redirect('../index.php');
$errors = []; $old = ['slapyvardis' => '', 'el_pastas' => ''];
if (isPost()) {
    verifyCsrf();
    $old = ['slapyvardis' => (string)($_POST['slapyvardis'] ?? ''), 'el_pastas' => (string)($_POST['el_pastas'] ?? '')];
    $result = (new RegistracijosValdiklis())->registruoti($_POST);
    if ($result['ok']) { flash('Paskyra sukurta. Dabar galite prisijungti.'); redirect('login.php'); }
    $errors = $result['errors'];
}
$pageTitle = 'Registracijos langas'; $base = '../'; include '../includes/header.php';
$err = fn($k) => isset($errors[$k]) ? '<small class="field-error">' . e($errors[$k]) . '</small>' : '';
?>
<div class="form-page" style="max-width:560px"><div class="panel form-card">
    <div class="eyebrow">Prisijunkite prie pokalbio</div><h1 class="page-title" style="font-size:30px">Sukurti paskyrą</h1><p class="subtle">Užpildykite registracijos duomenis.</p>
    <form method="post" data-native><?= csrfField() ?>
        <div class="form-grid">
            <div class="field"><label for="slapyvardis">Slapyvardis</label><input id="slapyvardis" name="slapyvardis" required maxlength="50" value="<?= e($old['slapyvardis']) ?>" placeholder="Jūsų vardas bendruomenėje"><?= $err('slapyvardis') ?></div>
            <div class="field"><label for="el_pastas">El. paštas</label><input id="el_pastas" name="el_pastas" required type="email" value="<?= e($old['el_pastas']) ?>" placeholder="vardas@pastas.lt"><?= $err('el_pastas') ?></div>
            <div class="field"><label for="slaptazodis">Slaptažodis</label><input id="slaptazodis" name="slaptazodis" required type="password" minlength="8" placeholder="••••••••" autocomplete="new-password"><?= $err('slaptazodis') ?></div>
            <div class="field"><label for="slaptazodis2">Pakartokite slaptažodį</label><input id="slaptazodis2" name="slaptazodis2" required type="password" placeholder="••••••••" autocomplete="new-password"><?= $err('slaptazodis2') ?></div>
        </div>
        <button class="button button-primary" style="width:100%">Registruotis</button>
    </form>
    <p class="subtle" style="text-align:center;margin-top:22px">Jau turite paskyrą? <a class="link" href="login.php">Prisijungti</a></p>
</div></div>
<?php include '../includes/footer.php'; ?>
