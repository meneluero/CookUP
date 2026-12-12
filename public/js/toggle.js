// Sekcje zwijane na mniejszych ekranach: menu w nagłówku i filtry na /loops.
// Przycisk z data-toggle przełącza aria-expanded i klasę is-open na elemencie z aria-controls.
// CSS chowa sekcję tylko, gdy działa JavaScript (klasa js na <html>), a na dużych ekranach pokazuje ją zawsze.
document.querySelectorAll('[data-toggle]').forEach((button) => {
    const target = document.getElementById(button.getAttribute('aria-controls'));

    button.addEventListener('click', () => {
        const isOpen = button.getAttribute('aria-expanded') !== 'true';
        button.setAttribute('aria-expanded', String(isOpen));
        target?.classList.toggle('is-open', isOpen);
    });
});
