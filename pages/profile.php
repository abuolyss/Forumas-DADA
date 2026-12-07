<?php
/* Paskyros langas → Naudotojo išmetimo iš draugų forma, Paskyros redagavimo forma, Privačios paskyros pranešimo langas, Atsijungimo forma */
require_once __DIR__ . '/../app/bootstrap.php';
$id = (int)($_GET['id'] ?? (currentUser()['id_naudotojas'] ?? 0));
$paskyrosValdiklis = new PaskyrosValdiklis();
if (isPost() && currentUser()) {
    verifyCsrf();
    $action = $_POST['action'] ?? '';
    $kitas = (int)($_POST['naudotojas'] ?? 0);
    if ($action === 'pakviesti') {
        // PA „Pakviesti naudotoją į draugus“
        $r = $paskyrosValdiklis->pakviestiIDraugus(currentUser(), $kitas);
        flash($r['ok'] ? 'Naudotojas pakviestas į draugus.' : $r['error']);
    } elseif ($action === 'ismesti') {
        // PA „Išmesti naudotoją iš draugų“
        $r = $paskyrosValdiklis->ismestiIsDraugu(currentUser(), $kitas);
        flash($r['ok'] ? 'Naudotojas išmestas iš draugų.' : $r['error']);
    }
    redirect("profile.php?id=$id");
}
$data = currentUser() ? $paskyrosValdiklis->perziureti($id, currentUser()) : null;
if ($data && $data['privati']) redirect("private-profile.php?id=$id");
$pageTitle = 'Paskyros langas'; $base = '../'; include '../includes/header.php';
if (!$data) { notFoundPanel('Paskyra nerasta', 'Tokia paskyra neegzistuoja.', '../index.php'); include '../includes/footer.php'; exit; }
['naudotojas' => $profile, 'suasmeninimai' => $pers, 'draugai' => $friends, 'aplankytos' => $visited, 'savo' => $isSelf, 'draugas' => $isFriend] = $data;
?>
<div class="breadcrumb"><a href="../index.php">Pagrindinis langas</a> / <?= $isSelf ? 'Mano paskyra' : e($profile['slapyvardis']) ?></div>
<section class="profile-cover" style="background:<?= e($pers['fono_spalva'] ?: '#273858') ?><?= $pers['fono_nuotrauka'] ? " url('" . e($base . $pers['fono_nuotrauka']) . "') center/cover" : '' ?>"><?php if ($pers['profilio_nuotrauka']): ?><img class="avatar profile-avatar" style="object-fit:cover;padding:0" src="<?= e($base . $pers['profilio_nuotrauka']) ?>" alt=""><?php else: ?><div class="avatar profile-avatar" style="background:<?= avatarColor($id) ?>"><?= e(initials($profile['slapyvardis'])) ?></div><?php endif; ?></section>
<section class="panel profile-body">
    <div class="profile-head">
        <div><h1 style="color:<?= e($pers['vardo_spalva'] ?: '#111827') ?>"><?= e($profile['slapyvardis']) ?></h1><div class="subtle"><?= $profile['administratorius'] ? 'Administratorius' : 'Naudotojas' ?> · DADA narys nuo <?= e($profile['prisiregistravimo_data']) ?></div></div>
        <div style="display:flex;gap:8px">
        <?php if ($isSelf): ?>
            <a class="button button-ghost" href="profile-edit.php">Redaguoti paskyrą</a>
            <button class="button button-ghost" onclick="openForm('logout-form')">Atsijungti</button>
        <?php elseif ($isFriend): ?>
            <span class="status status-open" style="align-self:center">Draugai</span>
            <button class="button button-ghost" onclick="openForm('friend-remove-form-<?= $id ?>')">Išmesti iš draugų</button>
        <?php else: ?>
            <form method="post" data-native><?= csrfField() ?><input type="hidden" name="action" value="pakviesti"><input type="hidden" name="naudotojas" value="<?= $id ?>"><button class="button button-primary">+ Pakviesti į draugus</button></form>
        <?php endif; ?>
        </div>
    </div>
    <p style="max-width:650px;line-height:1.6;margin-top:22px"><?= nl2br(e($pers['asmeninis_aprasymas'])) ?></p>
    <div class="profile-layout">
        <div>
            <div class="panel"><h2>Neseniai lankytos kategorijos</h2><?php if ($visited): ?><div class="meta"><?php foreach ($visited as $v): ?><span><?= e($v['pavadinimas']) ?></span><?php endforeach; ?></div><?php else: ?><p class="subtle">Lankytų kategorijų nėra.</p><?php endif; ?></div>
            <div class="panel" style="margin-top:18px"><h2>Paskyros privatumas</h2><?php if ($pers['privatumas']): ?><span class="status status-closed">Privati paskyra</span><p class="subtle" style="line-height:1.5">Kiti DADA nariai šios paskyros turinio nemato.</p><?php else: ?><span class="status status-open">Vieša paskyra</span><p class="subtle" style="line-height:1.5">Kiti DADA nariai gali matyti šią paskyrą.</p><?php endif; ?></div>
        </div>
        <aside><div class="panel"><h2>Draugai <span class="subtle" style="font:400 12px 'DM Sans'">(<?= count($friends) ?>)</span></h2>
            <?php if (!$friends): ?><p class="subtle">Draugų sąrašas tuščias.</p><?php endif; ?>
            <?php foreach ($friends as $f): $fid = (int)$f['id_naudotojas']; ?>
            <div class="friend"><div class="avatar avatar-small" style="background:<?= avatarColor($fid) ?>"><?= e(initials($f['slapyvardis'])) ?></div><div style="flex:1"><a class="link" href="profile.php?id=<?= $fid ?>"><strong><?= e($f['slapyvardis']) ?></strong></a><small>DADA narys nuo <?= e($f['prisiregistravimo_data']) ?></small></div><?php if ($isSelf): ?><button class="button button-ghost button-small" onclick="openForm('friend-remove-form-<?= $fid ?>')">Išmesti</button><?php endif; ?></div>
            <?php endforeach; ?>
        </div></aside>
    </div>
</section>

<?php $removable = $isSelf ? $friends : ($isFriend ? [$profile] : []); foreach ($removable as $f): ?>
<template id="friend-remove-form-<?= (int)$f['id_naudotojas'] ?>">
    <h2>Naudotojo išmetimo iš draugų forma</h2>
    <p class="subtle">Ar tikrai norite išmesti <?= e($f['slapyvardis']) ?> iš draugų? Jūs taip pat būsite pašalinti iš šio naudotojo draugų sąrašo.</p>
    <form method="post" action="profile.php?id=<?= $id ?>" data-native><?= csrfField() ?><input type="hidden" name="action" value="ismesti"><input type="hidden" name="naudotojas" value="<?= (int)$f['id_naudotojas'] ?>"><div class="form-actions"><button type="button" class="button button-ghost" onclick="closeModal()">Atšaukti</button><button class="button button-danger">Išmesti iš draugų</button></div></form>
</template>
<?php endforeach; ?>
<?php if ($isSelf): ?>
<template id="logout-form">
    <h2>Atsijungimo forma</h2>
    <p class="subtle">Ar tikrai norite atsijungti?</p>
    <form method="post" action="logout.php" data-native><?= csrfField() ?><div class="form-actions"><button type="button" class="button button-ghost" onclick="closeModal()">Atšaukti</button><button class="button button-primary">Atsijungti</button></div></form>
</template>
<?php endif; ?>
<?php include '../includes/footer.php'; ?>
