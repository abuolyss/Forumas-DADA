<?php
/* Paskyros redagavimo forma → Paskyros valdiklis (laukai pagal esybes „Naudotojas“ ir „Profilio suasmeninimai“) */
require_once __DIR__ . '/../app/bootstrap.php';
$errors = [];
if (isPost() && currentUser()) {
    verifyCsrf();
    $result = (new PaskyrosValdiklis())->redaguoti(currentUser(), $_POST, $_FILES);
    if ($result['ok']) { flash('Paskyros pakeitimai išsaugoti.'); redirect('profile.php?id=' . (int)currentUser()['id_naudotojas']); }
    $errors = $result['errors'];
}
$pageTitle = 'Paskyros redagavimo forma'; $base = '../'; include '../includes/header.php';
$uid = (int)$user['id_naudotojas'];
$pers = ProfilioSuasmeninimai::naudotojo($uid);
$val = fn(string $k, $fallback) => isPost() ? ($_POST[$k] ?? '') : $fallback;
$err = fn(string $k) => isset($errors[$k]) ? '<small class="field-error">' . e($errors[$k]) . '</small>' : '';
$private = isPost() ? !empty($_POST['privatumas']) : (bool)$pers['privatumas'];
?>
<div class="form-page"><div class="breadcrumb"><a href="profile.php?id=<?= $uid ?>">Mano paskyra</a> / Redaguoti</div><div class="panel form-card">
    <div class="eyebrow">Paskyros nustatymai</div><h1 class="page-title" style="font-size:30px">Redaguoti paskyrą</h1>
    <?php if ($errors): ?><div class="form-error">Pakeitimai neišsaugoti – pataisykite pažymėtus laukus.</div><?php endif; ?>
    <form method="post" enctype="multipart/form-data" data-native><?= csrfField() ?>
        <div class="form-grid">
            <div class="field"><label for="slapyvardis">Slapyvardis</label><input id="slapyvardis" name="slapyvardis" required maxlength="50" value="<?= e($val('slapyvardis', $user['slapyvardis'])) ?>"><?= $err('slapyvardis') ?></div>
            <div class="field"><label for="slaptazodis">Paskyros slaptažodis</label><input id="slaptazodis" name="slaptazodis" type="password" placeholder="Palikite tuščią, jei nekeičiate" autocomplete="new-password"><?= $err('slaptazodis') ?></div>
            <div class="field full"><label for="asmeninis_aprasymas">Asmeninis aprašymas</label><textarea id="asmeninis_aprasymas" name="asmeninis_aprasymas" maxlength="500"><?= e($val('asmeninis_aprasymas', $pers['asmeninis_aprasymas'])) ?></textarea><?= $err('asmeninis_aprasymas') ?></div>
            <div class="field"><label for="profilio_nuotrauka">Profilio nuotrauka</label><input id="profilio_nuotrauka" name="profilio_nuotrauka" type="file" accept="image/jpeg,image/png,image/gif,image/webp"><?php if ($pers['profilio_nuotrauka']): ?><label style="font-weight:400;font-size:13px;margin-top:6px"><input type="checkbox" name="salinti_profilio_nuotrauka" value="1"> Pašalinti esamą</label><?php endif; ?><?= $err('profilio_nuotrauka') ?></div>
            <div class="field"><label for="fono_nuotrauka">Fono nuotrauka</label><input id="fono_nuotrauka" name="fono_nuotrauka" type="file" accept="image/jpeg,image/png,image/gif,image/webp"><?php if ($pers['fono_nuotrauka']): ?><label style="font-weight:400;font-size:13px;margin-top:6px"><input type="checkbox" name="salinti_fono_nuotrauka" value="1"> Pašalinti esamą</label><?php endif; ?><?= $err('fono_nuotrauka') ?></div>
            <div class="field"><label for="fono_spalva">Fono spalva</label><input id="fono_spalva" name="fono_spalva" type="color" value="<?= e($val('fono_spalva', $pers['fono_spalva'] ?: '#273858')) ?>"><?= $err('fono_spalva') ?></div>
            <div class="field"><label for="vardo_spalva">Vardo spalva</label><input id="vardo_spalva" name="vardo_spalva" type="color" value="<?= e($val('vardo_spalva', $pers['vardo_spalva'] ?: '#111827')) ?>"><?= $err('vardo_spalva') ?></div>
            <div class="field full"><label><input type="checkbox" name="privatumas" value="1" <?= $private ? 'checked' : '' ?>> Privati paskyra</label></div>
        </div>
        <div class="form-actions"><a class="button button-ghost" href="profile.php?id=<?= $uid ?>">Atšaukti</a><button class="button button-primary">Išsaugoti pakeitimus</button></div>
    </form>
</div></div>
<?php include '../includes/footer.php'; ?>
