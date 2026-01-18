document.addEventListener('DOMContentLoaded', () => {

    const modal = document.getElementById('presentacionModal');
    if (!modal) return;

    modal.addEventListener('show.bs.modal', (event) => {

        const button = event.relatedTarget;
        const form = modal.querySelector('form');
        const titulo = modal.querySelector('.modal-title');

        // Reset
        form.reset();
        document.getElementById('id_presentacion').value = '';

        // BOTÓN NUEVO
        if (!button.classList.contains('edit-pres-btn')) {
            titulo.textContent = 'Agregar Presentación';
            return;
        }

        // BOTÓN EDITAR
        titulo.textContent = 'Editar Presentación';

        document.getElementById('id_presentacion').value = button.dataset.id;
        document.getElementById('nombre_presentacion').value = button.dataset.nombre;
    });
});
