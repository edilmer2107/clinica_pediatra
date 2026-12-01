import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

Alpine.start();

// DEF-002 (v1.1.0): sin manejadores en línea (onclick/onsubmit) para permitir una
// Content-Security-Policy sin 'unsafe-inline' en scripts.
document.addEventListener('click', (e) => {
    if (e.target.closest('[data-imprimir]')) window.print();
});
document.addEventListener('submit', (e) => {
    const form = e.target.closest('form[data-confirmar]');
    if (form && !window.confirm(form.dataset.confirmar)) e.preventDefault();
});
