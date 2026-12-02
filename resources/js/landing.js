// JS mínimo da landing: marca que há JS (libera a animação de pregar os avisos) e menu no celular.
document.documentElement.classList.add('js');

const toggle = document.querySelector('.nav-toggle');
const links = document.getElementById('nav-links');

if (toggle && links) {
    const label = toggle.querySelector('.sr-only');
    const set = (open) => {
        links.classList.toggle('open', open);
        toggle.setAttribute('aria-expanded', String(open));
        if (label) label.textContent = open ? 'Fechar menu' : 'Abrir menu';
    };
    toggle.addEventListener('click', () => set(!links.classList.contains('open')));
    links.addEventListener('click', (event) => {
        if (event.target.closest('a')) set(false);
    });
}
