// assets/js/main.js

// ── Tema claro/escuro ──────────────────────────────────
const html = document.documentElement;
const themeBtn = document.getElementById('themeToggle');

// Aplicar tema guardado (antes de render para evitar flash)
const savedTheme = localStorage.getItem('tema') || 'light';
html.setAttribute('data-theme', savedTheme);

if (themeBtn) {
    themeBtn.addEventListener('click', () => {
        const current = html.getAttribute('data-theme');
        const next = current === 'light' ? 'dark' : 'light';
        html.setAttribute('data-theme', next);
        localStorage.setItem('tema', next);
    });
}

// ── Active nav link ────────────────────────────────────
document.querySelectorAll('.main-nav a').forEach(link => {
    if (window.location.href.includes(link.getAttribute('href'))) {
        link.classList.add('active');
    }
});

// ── Auto-dismiss alerts ────────────────────────────────
document.querySelectorAll('.alert[data-auto-dismiss]').forEach(el => {
    setTimeout(() => {
        el.style.transition = 'opacity .5s';
        el.style.opacity = '0';
        setTimeout(() => el.remove(), 500);
    }, 5000);
});

// ── Photo upload preview ───────────────────────────────
const fotoInput = document.getElementById('foto');
if (fotoInput) {
    fotoInput.addEventListener('change', function () {
        const file = this.files[0];
        if (!file) return;
        if (!['image/jpeg', 'image/png'].includes(file.type)) {
            alert('Apenas ficheiros JPG e PNG são permitidos.');
            this.value = ''; return;
        }
        if (file.size > 2 * 1024 * 1024) {
            alert('A fotografia não pode exceder 2MB.');
            this.value = ''; return;
        }
        const reader = new FileReader();
        reader.onload = e => {
            let preview = document.getElementById('foto-preview');
            if (!preview) {
                preview = document.createElement('img');
                preview.id = 'foto-preview';
                preview.className = 'photo-preview';
                fotoInput.parentNode.appendChild(preview);
                const noPhoto = document.querySelector('.no-photo');
                if (noPhoto) noPhoto.remove();
            }
            preview.src = e.target.result;
        };
        reader.readAsDataURL(file);
    });
}

// ── Confirm dangerous actions ──────────────────────────
document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', function (e) {
        if (!confirm(this.dataset.confirm)) e.preventDefault();
    });
});
