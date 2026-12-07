</main><footer class="site-footer"><div class="shell footer-inner"><div class="brand"><span class="brand-mark">d</span><span>DADA</span></div><span>Idėjos, kurios sujungia žmones.</span><div class="footer-links"><a href="#">Apie DADA</a><a href="#">Privatumas</a><a href="#">Pagalba</a></div></div></footer>
<div id="toast" class="toast"></div><div id="modal" class="modal-backdrop" hidden><div class="modal"><button class="modal-close" onclick="closeModal()">×</button><div id="modal-content"></div></div></div>
<script src="<?= $base ?? '' ?>assets/js/app.js"></script>
<?php if ($flashMessage = takeFlash()): ?><script>showToast(<?= json_encode($flashMessage, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>);</script><?php endif; ?>
<?php if (!empty($openFormOnLoad)): ?><script>openForm(<?= json_encode($openFormOnLoad) ?>);</script><?php endif; ?>
</body></html>
