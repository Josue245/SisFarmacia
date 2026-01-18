document.addEventListener('DOMContentLoaded', () => {

    /* ===============================
       AUTOCOMPLETAR MODAL (EDITAR)
    =============================== */
    document.querySelectorAll('.edit-btn').forEach(btn => {

        btn.addEventListener('click', () => {

            document.getElementById('id_producto').value = btn.dataset.id || '';
            document.getElementById('nombre').value = btn.dataset.nombre || '';
            document.getElementById('descripcion').value = btn.dataset.descripcion || '';
            document.getElementById('laboratorio').value = btn.dataset.laboratorio || '';
            document.getElementById('principio_activo').value = btn.dataset.principio || '';

            document.getElementById('lote').value = btn.dataset.lote || '';
            document.getElementById('fecha_vencimiento').value = btn.dataset.vencimiento || '';

            document.getElementById('blister').value = btn.dataset.blister || '';
            document.getElementById('caja').value = btn.dataset.caja || '';

            document.getElementById('precio_compra').value = btn.dataset.compra || '';
            document.getElementById('utilidad').value = btn.dataset.utilidad || '';
            document.getElementById('precio_venta').value = btn.dataset.venta || '';

            document.getElementById('stock').value = btn.dataset.stock || '';
            document.getElementById('stock_minimo').value = btn.dataset.stockmin || '';
            document.getElementById('stock_maximo').value = btn.dataset.stockmax || '';

            document.getElementById('id_presentacion').value = btn.dataset.presentacion || '';
            document.getElementById('id_proveedor').value = btn.dataset.proveedor || '';

            // recalcular precios visuales
            calcularPrecios();
        });

    });

    /* ===============================
       CÁLCULO DE PRECIOS
    =============================== */
    document.getElementById('btn_calcular_precio')
        .addEventListener('click', calcularPrecios);

    function calcularPrecios() {

        const compra = parseFloat(document.getElementById('precio_compra').value);
        const utilidad = parseFloat(document.getElementById('utilidad').value);
        const blister = parseInt(document.getElementById('blister').value);
        const caja = parseInt(document.getElementById('caja').value);

        if (isNaN(compra) || compra <= 0) {
            alert('Ingrese un precio de compra válido');
            return;
        }

        const precioUnitario = compra + (compra * utilidad / 100);
        document.getElementById('precio_venta').value = precioUnitario.toFixed(2);

        document.getElementById('precio_blister').value =
            (!isNaN(blister) && blister > 0)
                ? (precioUnitario * blister).toFixed(2)
                : '0.00';

        document.getElementById('precio_caja').value =
            (!isNaN(caja) && caja > 0)
                ? (precioUnitario * caja).toFixed(2)
                : '0.00';
    }

    /* ===============================
       LIMPIAR FORMULARIO AL CERRAR MODAL
    =============================== */
    const modal = document.getElementById('productoModal');
    modal.addEventListener('hidden.bs.modal', () => {
        // Resetear el formulario
        modal.querySelector('form').reset();
        
        // Limpiar el campo oculto id_producto
        document.getElementById('id_producto').value = '';
        
        // Restaurar título del modal
        document.getElementById('tituloModal').textContent = 'Agregar Producto';
        
        // Limpiar campos calculados que no están en el formulario HTML
        document.getElementById('precio_blister').value = '';
        document.getElementById('precio_caja').value = '';
    });

});