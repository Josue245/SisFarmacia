document.addEventListener('DOMContentLoaded', () => {

    const MONEDA = 'S/ ';
    let carrito = [];

    const buscar = document.getElementById('buscar_producto');
    const resultados = document.getElementById('resultados_busqueda');
    const tbody = document.getElementById('carrito_tbody');
    const totalSpan = document.getElementById('total_venta');
    const btnFinalizar = document.getElementById('btn_finalizar_venta');

    const metodoPagoSelect = document.getElementById('metodo_pago');
    const bloqueEfectivo = document.getElementById('bloque_efectivo');
    const montoPagadoInput = document.getElementById('monto_pagado');
    const vueltoSpan = document.getElementById('vuelto');

    /* ================= BUSCAR PRODUCTOS ================= */
    buscar.addEventListener('keyup', () => {
        const term = buscar.value.trim();
        if (term.length < 2) {
            resultados.innerHTML = '';
            return;
        }

        fetch(`buscar_productos.php?term=${encodeURIComponent(term)}`)
            .then(r => r.json())
            .then(data => {
                resultados.innerHTML = '';
                data.forEach(p => {
                    const a = document.createElement('a');
                    a.href = '#';
                    a.className = 'list-group-item list-group-item-action';
                    a.innerHTML = `
                        <strong>${p.nombre}</strong><br>
                        <small>${p.presentacion} | Stock: ${p.stock} | ${MONEDA}${parseFloat(p.precio_venta).toFixed(2)}</small>
                    `;
                    a.onclick = e => {
                        e.preventDefault();
                        agregar(p);
                        buscar.value = '';
                        resultados.innerHTML = '';
                    };
                    resultados.appendChild(a);
                });
            });
    });

    /* ================= AGREGAR ================= */
    function agregar(p) {
        const existe = carrito.find(i => i.id === p.id_producto);

        if (existe) {
            existe.cantidad++;
        } else {
            carrito.push({
                id: p.id_producto,
                nombre: p.nombre,
                presentacion: p.presentacion,
                precio: parseFloat(p.precio_venta),
                cantidad: 1
            });
        }
        render();
    }

    /* ================= RENDER ================= */
    function render() {
        tbody.innerHTML = '';
        let total = 0;

        carrito.forEach((item, index) => {
            const subtotal = item.precio * item.cantidad;
            total += subtotal;

            tbody.innerHTML += `
            <tr>
                <td>${item.nombre}</td>
                <td>${item.presentacion}</td>
                <td>${MONEDA}${item.precio.toFixed(2)}</td>
                <td>
                    <input type="number" min="1" value="${item.cantidad}"
                           class="form-control form-control-sm"
                           onchange="cambiarCantidad(${index}, this.value)">
                </td>
                <td>${MONEDA}${subtotal.toFixed(2)}</td>
                <td>
                    <button class="btn btn-danger btn-sm"
                            onclick="eliminar(${index})">🗑</button>
                </td>
            </tr>`;
        });

        totalSpan.textContent = `${MONEDA}${total.toFixed(2)}`;
        btnFinalizar.disabled = carrito.length === 0;

        // Si no es efectivo, se asume pago exacto y vuelto 0
        aplicarMetodoPago();
        calcularVuelto();
    }

    /* ================= EVENTOS ================= */
    window.cambiarCantidad = (i, c) => {
        carrito[i].cantidad = parseInt(c);
        render();
    };

    window.eliminar = i => {
        carrito.splice(i, 1);
        render();
    };

    /* ================= METODO PAGO ================= */
    function getTotal() {
        return parseFloat(totalSpan.textContent.replace(MONEDA, '')) || 0;
    }

    function aplicarMetodoPago() {
        const metodo = metodoPagoSelect.value;

        if (metodo === 'efectivo') {
            bloqueEfectivo.style.display = '';
            montoPagadoInput.disabled = false;
            montoPagadoInput.placeholder = 'Ingrese monto';
        } else {
            // Yape/Plin => pago exacto
            bloqueEfectivo.style.display = '';
            montoPagadoInput.disabled = true;
            montoPagadoInput.value = getTotal().toFixed(2);
            vueltoSpan.textContent = `${MONEDA}0.00`;
        }
    }

    metodoPagoSelect.addEventListener('change', () => {
        aplicarMetodoPago();
        calcularVuelto();
    });

    /* ================= VUELTO ================= */
    function calcularVuelto() {
        const total = getTotal();
        const metodo = metodoPagoSelect.value;

        if (metodo !== 'efectivo') {
            // Yape/Plin
            vueltoSpan.textContent = `${MONEDA}0.00`;
            return;
        }

        const pagado = parseFloat(montoPagadoInput.value) || 0;
        const vuelto = Math.max(0, pagado - total);
        vueltoSpan.textContent = `${MONEDA}${vuelto.toFixed(2)}`;
    }

    montoPagadoInput.addEventListener('input', calcularVuelto);

    /* ================= FINALIZAR ================= */
    btnFinalizar.addEventListener('click', () => {

        const total = getTotal();
        const metodo = metodoPagoSelect.value;

        let pagado = parseFloat(montoPagadoInput.value) || 0;

        // Para Yape/Plin, forzar pago exacto
        if (metodo !== 'efectivo') {
            pagado = total;
        }

        if (metodo === 'efectivo' && pagado < total) {
            alert('Monto pagado insuficiente');
            return;
        }

        fetch('procesar_venta.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                id_cliente: document.getElementById('id_cliente').value || null,
                metodo_pago: metodo,           // ✅ ahora viene del select
                monto_pagado: pagado,          // ✅ efectivo: lo que ingresa / yape-plin: exacto
                carrito: carrito.map(i => ({
                    id: i.id,
                    cantidad: i.cantidad
                }))
            })
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                window.location.href = `ticket.php?id_venta=${res.id_venta}`;
            } else {
                alert(res.error);
            }
        })
        .catch(() => alert('Error de conexión al procesar la venta'));
    });

    // Estado inicial
    aplicarMetodoPago();
});
