const menuToggle = document.querySelector('.menu-toggle');
const sidebar = document.getElementById('workspace-nav');

if (menuToggle && sidebar) {
    menuToggle.hidden = false;

    const setMenuOpen = (open) => {
        sidebar.classList.toggle('sidebar--open', open);
        menuToggle.setAttribute('aria-expanded', String(open));
    };

    menuToggle.addEventListener('click', () => {
        const isOpen = menuToggle.getAttribute('aria-expanded') === 'true';
        setMenuOpen(!isOpen);
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && menuToggle.getAttribute('aria-expanded') === 'true') {
            setMenuOpen(false);
            menuToggle.focus();
        }
    });

    document.addEventListener('click', (event) => {
        if (!sidebar.contains(event.target) && !menuToggle.contains(event.target)) {
            setMenuOpen(false);
        }
    });

    matchMedia('(min-width: 960px)').addEventListener('change', () => setMenuOpen(false));
}
