function showToast(message) {
    const el = document.getElementById('toast');
    if (!el) return;
    el.textContent = message;
    el.classList.add('show');
    clearTimeout(showToast.timer);
    showToast.timer = setTimeout(() => el.classList.remove('show'), 2600);
}

// Patiktukas: data-like-type (irasas|komentaras), data-like-id; CSRF žetonas iš <meta name="csrf">
async function like(button) {
    const csrf = document.querySelector('meta[name=csrf]')?.content;
    if (!button || !csrf || button.disabled) return;
    button.disabled = true;
    try {
        const body = new URLSearchParams({ csrf, tipas: button.dataset.likeType, id: button.dataset.likeId });
        const res = await fetch(button.dataset.likeUrl, { method: 'POST', body });
        const data = await res.json();
        if (!data.ok) { showToast(data.error || 'Nepavyko.'); return; }
        button.classList.toggle('liked', data.patinka);
        const count = button.querySelector('span');
        if (count) count.textContent = data.skaicius;
    } catch (e) {
        showToast('Nepavyko susisiekti su serveriu.');
    } finally {
        button.disabled = false;
    }
}

function openModal(html) {
    const modal = document.getElementById('modal');
    const content = document.getElementById('modal-content');
    if (!modal || !content) return;
    content.innerHTML = html;
    modal.hidden = false;
    const first = content.querySelector('textarea, input:not([type=hidden]), button');
    if (first) first.focus();
}

// Atidaro <template id="..."> turinį modaliniame lange (formos iš navigavimo plano)
function openForm(templateId) {
    const tpl = document.getElementById(templateId);
    if (tpl) openModal(tpl.innerHTML);
}

function closeModal() {
    const modal = document.getElementById('modal');
    if (modal) modal.hidden = true;
}

function prototypeAction(message = 'Ši funkcija dar neįgyvendinta.') { showToast(message); }

function toggleFollow() { showToast('Kategorijos sekimas dar neįgyvendintas.'); }

// Formos: data-message – pranešimas, data-redirect – kur nukreipti po veiksmo
document.addEventListener('submit', e => {
    const form = e.target;
    if (form.dataset.native !== undefined) return; // realizuotos formos siunčiamos į serverį
    e.preventDefault();
    prototypeAction(form.dataset.message || undefined);
    closeModal();
    if (form.dataset.redirect) setTimeout(() => { location.href = form.dataset.redirect; }, 1200);
});

document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('modal');
    if (modal) modal.hidden = true;
    document.querySelectorAll('[data-range]').forEach(btn => btn.addEventListener('click', () => {
        document.querySelectorAll('[data-range]').forEach(b => { b.classList.remove('button-soft'); b.classList.add('button-ghost'); });
        btn.classList.add('button-soft'); btn.classList.remove('button-ghost');
    }));
});
document.addEventListener('click', e => { if (e.target.id === 'modal') closeModal(); });
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeModal(); });
window.openModal = openModal;
window.openForm = openForm;
window.closeModal = closeModal;
