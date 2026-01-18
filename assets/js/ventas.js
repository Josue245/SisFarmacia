document.addEventListener('DOMContentLoaded', () => {

const MONEDA = 'S/ ';
let carrito = [];

const buscar = document.getElementById('buscar_producto');
const resultados = document.getElementById('resultados_busqueda');
const tbody = document.getElementById('carrito_tbody');
const totalSpan = document.getElementById('total_venta');
const btnFinalizar = document.getElementById('btn_finalizar_venta');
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

/* ================= VUELTO ================= */
function calcularVuelto() {
    const total = parseFloat(totalSpan.textContent.replace(MONEDA, '')) || 0;
    const pagado = parseFloat(montoPagadoInput.value) || 0;
    const vuelto = Math.max(0, pagado - total);
    vueltoSpan.textContent = `${MONEDA}${vuelto.toFixed(2)}`;
}

montoPagadoInput.addEventListener('input', calcularVuelto);

/* ================= FINALIZAR ================= */
btnFinalizar.addEventListener('click', () => {

    const pagado = parseFloat(montoPagadoInput.value) || 0;
    const total = parseFloat(totalSpan.textContent.replace(MONEDA, ''));

    if (pagado < total) {
        alert('Monto pagado insuficiente');
        return;
    }

    fetch('procesar_venta.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            id_cliente: document.getElementById('id_cliente').value || null,
            metodo_pago: 'efectivo',
            monto_pagado: pagado, // 🔴 CLAVE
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
    });
});

});
