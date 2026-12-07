<?php
require_once __DIR__ . '/../app/bootstrap.php';
$pageTitle = 'Rekomendacijų el. laiškai'; $base = '../';
$rekomendacijuValdiklis = new RekomendacijuValdiklis();
if (isPost() && isAdmin() && ($_POST['action'] ?? '') === 'siusti_visus') {
    verifyCsrf();
    try {
        $rezultatai = $rekomendacijuValdiklis->siustiVisiems();
        $issiusta = count($rezultatai['issiusti']);
        $nepavyko = count($rezultatai['klaidos']);
        $zinute = "SMTP priėmė $issiusta bandomųjų laiškų.";
        if ($nepavyko > 0) {
            $zinute .= " Nepavyko išsiųsti $nepavyko laiškų. Pirmoji klaida: " . $rezultatai['klaidos'][0]['klaida'];
        }
        flash($zinute);
    } catch (RuntimeException $ex) {
        flash('Laiškų siuntimas nepavyko: ' . $ex->getMessage());
    }
    redirect('recommendations.php');
}
include '../includes/header.php';
if ($role !== 'admin') {
    notFoundPanel('Prieiga ribojama', 'Šis langas skirtas tik administratoriams.', '../index.php');
    include '../includes/footer.php';
    exit;
}

$emails = $rekomendacijuValdiklis->perziurosVisiems();
?>
<div class="page-head">
    <div>
        <div class="eyebrow">Administratoriaus posistemis</div>
        <h1 class="page-title">Rekomendacijų el. laiškai</h1>
        <p class="subtle">Peržiūros visiems <?= count($emails) ?> duomenų bazės naudotojams. Atidarius langą rekomendacijos sugeneruojamos iš naujo.</p>
    </div>
    <a class="button button-ghost" href="categories.php">Administravimas</a>
</div>
<form method="post" action="recommendations.php" data-native onsubmit="return confirm('Bus bandoma išsiųsti laišką kiekvienam naudotojui į sukonfigūruotą vietinį SMTP. Tęsti?')">
    <?= csrfField() ?><input type="hidden" name="action" value="siusti_visus">
    <button class="button button-primary" style="margin-bottom:20px">Siųsti bandomuosius laiškus visiems</button>
</form>
<div class="panel" style="margin-bottom:20px">
    <strong>Testavimo peržiūra</strong>
    <p class="subtle" style="margin:8px 0 0;line-height:1.6">Laiškai siunčiami tik į MAIL_HOST nustatytą serverį; pagal numatytuosius nustatymus tai vietinis Mailpit. Rekomendacijos remiasi prenumeratomis, įrašais, komentarais, patiktukais ir duomenų bazėje esančiomis kategorijų aplankymo žymomis. Įrašai, kuriuos naudotojas parašė, komentavo, pamėgo arba kurių komentarus pamėgo, praleidžiami. Atskira kiekvieno naudotojo perskaitytų įrašų istorija nėra saugoma.</p>
</div>

<?php foreach ($emails as $email): $recipient = $email['naudotojas']; ?>
<article class="panel" style="padding:0;margin-bottom:18px;overflow:hidden">
    <div style="padding:17px 22px;background:#f3f5ff;border-bottom:1px solid var(--line)">
        <div><strong>Kam:</strong> <?= e($recipient['slapyvardis']) ?> &lt;<?= e($recipient['el_pastas']) ?>&gt;</div>
        <div style="margin-top:5px"><strong>Tema:</strong> <?= e($email['tema']) ?></div>
    </div>
    <?= $rekomendacijuValdiklis->htmlTurinys($email) ?>
    <p class="subtle" style="font-size:12px;padding:0 24px 20px;margin:0">Šis laiškas rodomas peržiūroje. Pagrindinis siuntimo bandymas siunčia šio paties turinio kopiją į vietinį SMTP.</p>
</article>
<?php endforeach; ?>
<?php include '../includes/footer.php'; ?>
