<?php
/* Prisijungimo langas → Prisijungimo valdiklis */
require_once __DIR__ . '/../app/bootstrap.php';
if (currentUser()) redirect('../index.php');
$error = null; $login = '';
if (isPost()) {
    verifyCsrf();
    $login = (string)($_POST['login'] ?? '');
    if ((new PrisijungimoValdiklis())->prisijungti($login, (string)($_POST['slaptazodis'] ?? ''))) {
        flash('Sėkmingai prisijungėte.');
        redirect('../index.php');
    }
    $error = 'Neteisingas slapyvardis / el. paštas arba slaptažodis.';
}
$pageTitle = 'Prisijungimo langas'; $base = '../'; include '../includes/header.php';
?>
<div class="form-page" style="max-width:480px"><div class="panel form-card">
    <div class="brand" style="justify-content:center;margin-bottom:25px"><span class="brand-mark">d</span><span>DADA</span></div>
    <h1 class="page-title" style="font-size:30px;text-align:center">Sveiki sugrįžę</h1>
    <p class="subtle" style="text-align:center;margin-bottom:28px">Prisijunkite prie savo DADA bendruomenės.</p>
    <?php if ($error): ?><div class="form-error"><?= e($error) ?></div><?php endif; ?>
    <form method="post" data-native><?= csrfField() ?>
        <div class="field"><label for="login">El. paštas arba slapyvardis</label><input id="login" name="login" required value="<?= e($login) ?>" placeholder="pvz. Aistė V." autocomplete="username"></div>
        <div class="field"><label for="slaptazodis">Slaptažodis</label><input id="slaptazodis" name="slaptazodis" required type="password" placeholder="••••••••" autocomplete="current-password"></div>
        <button class="button button-primary" style="width:100%">Prisijungti</button>
    </form>
    <p class="subtle" style="text-align:center;margin-top:22px">Neturite paskyros? <a class="link" href="register.php">Registruotis</a></p>
</div></div>
<?php include '../includes/footer.php'; ?>
