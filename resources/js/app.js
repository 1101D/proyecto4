const zona = document.querySelector('[data-zona]');

if (zona) {
    const entrada = zona.querySelector('input[type=file]');
    const nombre = zona.querySelector('[data-nombre-archivo]');
    const formulario = zona.closest('form');

    const mostrarNombre = () => {
        if (entrada.files.length > 0) {
            nombre.textContent = entrada.files[0].name;
        }
    };

    entrada.addEventListener('change', mostrarNombre);

    ['dragenter', 'dragover'].forEach((evento) =>
        zona.addEventListener(evento, (e) => {
            e.preventDefault();
            zona.dataset.arrastrando = '';
        }),
    );

    ['dragleave', 'drop'].forEach((evento) =>
        zona.addEventListener(evento, () => delete zona.dataset.arrastrando),
    );

    zona.addEventListener('drop', (e) => {
        e.preventDefault();
        if (e.dataTransfer.files.length > 0) {
            entrada.files = e.dataTransfer.files;
            mostrarNombre();
        }
    });

    formulario.addEventListener('submit', () => {
        formulario.querySelector('button[type=submit]').disabled = true;
    });
}
