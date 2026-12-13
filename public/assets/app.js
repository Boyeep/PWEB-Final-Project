'use strict';

document.querySelectorAll('[data-validate]').forEach((form) => {
    form.noValidate = true;
    form.addEventListener('submit', (event) => {
        form.querySelectorAll('input[type="text"], textarea').forEach((field) => {
            field.value = field.value.trim();
        });
        if (!form.checkValidity()) {
            event.preventDefault();
            form.classList.add('was-validated');
            const invalid = [...form.elements].find((field) => field.willValidate && !field.validity.valid);
            invalid?.focus();
        }
    });
    form.addEventListener('input', (event) => {
        const field = event.target;
        if (field.classList.contains('is-invalid')) {
            field.classList.remove('is-invalid');
            field.removeAttribute('aria-invalid');
        }
    });
});

const passwordToggle = document.querySelector('[data-password]');
passwordToggle?.addEventListener('click', () => {
    const field = document.getElementById(passwordToggle.getAttribute('aria-controls'));
    const show = field.type === 'password';
    field.type = show ? 'text' : 'password';
    passwordToggle.setAttribute('aria-pressed', String(show));
    passwordToggle.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
    passwordToggle.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
});

const menu = document.querySelector('[data-menu]');
if (menu) {
    const sidebar = document.getElementById(menu.getAttribute('aria-controls'));
    function setMenu(open) {
        sidebar.classList.toggle('is-open', open);
        menu.setAttribute('aria-expanded', String(open));
        menu.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
        menu.querySelector('i').className = open ? 'bi bi-x-lg' : 'bi bi-list';
        if (open) sidebar.querySelector('[aria-current], .nav-link')?.focus();
    }
    menu.addEventListener('click', () => setMenu(!sidebar.classList.contains('is-open')));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && sidebar.classList.contains('is-open')) {
            setMenu(false);
            menu.focus();
        }
    });
    document.addEventListener('click', (event) => {
        if (!sidebar.contains(event.target) && !menu.contains(event.target)) setMenu(false);
    });
}

const item = document.querySelector('#item_id');
if (item) {
    const help = document.getElementById('item-stock');
    const formatter = new Intl.NumberFormat('id-ID');
    function showBalance() {
        const { stock, unit } = item.selectedOptions[0]?.dataset || {};
        help.textContent = stock === undefined ? '' : `Stok tersedia: ${formatter.format(Number(stock))} ${unit}`;
    }
    item.addEventListener('change', showBalance);
    showBalance();
}
