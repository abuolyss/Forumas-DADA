<div style="max-width:640px;margin:0 auto;padding:24px;background:#ffffff;color:#17202e;font-family:Arial,sans-serif;line-height:1.6">
    <p style="margin:0 0 8px;color:#5366e8;font-size:12px;font-weight:bold;letter-spacing:2px">DADA BENDRUOMENĖ</p>
    <h1 style="margin:0 0 14px;font-size:26px">Sveiki, <?= e($email['naudotojas']['slapyvardis']) ?>!</h1>
    <p style="margin:0 0 20px;color:#596579">Atrinkome kelis įrašus, kurie galėtų jus sudominti.</p>
    <?php if (!$email['irasai']): ?>
        <p style="padding:18px;background:#f7f9fc;border-radius:10px">Šiuo metu tinkamų įrašų rekomendacijai nėra. Apsilankykite kategorijose ir įsitraukite į diskusijas – turėsime daugiau duomenų pasiūlymams.</p>
    <?php else: ?>
        <?php foreach ($email['irasai'] as $irasas): $excerpt = mb_strimwidth(preg_replace('/\s+/u', ' ', (string)$irasas['iraso_turinys']), 0, 220, '…'); ?>
        <div style="margin:0 0 14px;padding:18px;border:1px solid #e7ebf2;border-radius:12px">
            <p style="margin:0 0 5px;color:#5366e8;font-size:12px;font-weight:bold"><?= e($irasas['kategorija']) ?></p>
            <h2 style="margin:0 0 8px;font-size:18px"><a style="color:#17202e;text-decoration:none" href="<?= e(rtrim($appUrl, '/') . '/pages/post.php?id=' . (int)$irasas['id_irasas']) ?>"><?= e($irasas['pavadinimas']) ?></a></h2>
            <p style="margin:0 0 10px;color:#596579"><?= e($excerpt) ?></p>
            <p style="margin:0;color:#758095;font-size:12px"><?= e($irasas['priezastis']) ?> · <?= (int)$irasas['patiktuku_skaicius'] ?> patiktukų · <?= (int)$irasas['komentaru_skaicius'] ?> komentarų</p>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
    <p style="margin:24px 0 0;color:#758095;font-size:12px">Idėjos, kurios sujungia žmones. · DADA</p>
</div>
