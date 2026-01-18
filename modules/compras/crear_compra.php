<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';

if (!isset($_SESSION['id_usuario']) || !tienePermiso('compras_crear')) {
    echo "<div class='alert alert-danger'>No tienes permiso para acceder.</div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

$proveedores = $conexion->query(
    "SELECT id_proveedor, nombre_proveedor 
     FROM proveedores 
     WHERE activo = 1 
     ORDER BY nombre_proveedor"
);
?>

<div class="card">
    <div class="card-header">
        <h4>Crear Orden de Compra</h4>
    </div>

    <div class="card-body">
        <form id="form_guardar_compra" action="guardar_compra.php" method="POST">

            <div class="mb-3">
                <label>Proveedor</label>
                <select name="id_proveedor" class="form-select" required>
                    <option value="">Seleccione proveedor</option>
                    <?php while ($p = $proveedores->fetch_assoc()): ?>
                        <option value="<?= $p['id_proveedor']; ?>">
                            <?= htmlspecialchars($p['nombre_proveedor']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <hr>

            <div class="mb-3">
                <label>Buscar Producto</label>
                <input type="text" id="buscar_producto_compra" class="form-control">
                <div id="resultados_busqueda_compra"
                     class="list-group position-absolute"
                     style="z-index:1000;width:95%"></div>
            </div>

            <table class="table table-bordered">
                <thead class="table-dark">
                    <tr>
                        <th>Producto</th>
                        <th>Presentación</th>
                        <th>Costo Unitario</th>
                        <th>Cantidad</th>
                        <th>Subtotal</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody id="compra_tbody"></tbody>
            </table>

            <div class="text-end">
                <h4>Total: <span id="total_compra"><?= getMoneda(); ?>0.00</span></h4>
            </div>

            <input type="hidden" name="productos_compra" id="productos_compra_input">
            <input type="hidden" name="total_compra" id="total_compra_input">

            <div class="mt-3">
                <button class="btn btn-primary">Guardar Orden</button>
            </div>

        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', () => {

const MONEDA = '<?= getMoneda(); ?>';
let ordenCompra = [];

const buscar = document.getElementById('buscar_producto_compra');
const resultados = document.getElementById('resultados_busqueda_compra');
const tbody = document.getElementById('compra_tbody');
const totalSpan = document.getElementById('total_compra');
const productosInput = document.getElementById('productos_compra_input');
const totalInput = document.getElementById('total_compra_input');

/* BUSCAR */
buscar.addEventListener('keyup', () => {
    const term = buscar.value.trim();
    if (term.length < 2) {
        resultados.innerHTML = '';
        return;
    }

    fetch(`buscar_productos.php?term=${term}`)
        .then(r => r.json())
        .then(data => {
            resultados.innerHTML = '';
            data.forEach(p => {
                const a = document.createElement('a');
                a.className = 'list-group-item list-group-item-action';
                a.textContent = `${p.nombre} (${p.presentacion})`;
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

/* AGREGAR */
function agregar(p) {
    const existe = ordenCompra.find(i => i.id === p.id_producto);
    if (existe) {
        existe.cantidad++;
    } else {
        ordenCompra.push({
            id: p.id_producto,
            nombre: p.nombre,
            presentacion: p.presentacion ?? '-',
            costo: parseFloat(p.precio_compra),
            cantidad: 1
        });
    }
    render();
}

/* RENDER */
function render() {
    tbody.innerHTML = '';
    let total = 0;

    ordenCompra.forEach((item, i) => {
        const sub = item.costo * item.cantidad;
        total += sub;

        tbody.innerHTML += `
        <tr>
            <td>${item.nombre}</td>
            <td>${item.presentacion}</td>
            <td>
                <input type="number" step="0.01"
                    value="${item.costo}"
                    class="form-control form-control-sm costo"
                    data-i="${i}">
            </td>
            <td>
                <input type="number" min="1"
                    value="${item.cantidad}"
                    class="form-control form-control-sm cantidad"
                    data-i="${i}">
            </td>
            <td>${MONEDA}${sub.toFixed(2)}</td>
            <td>
                <button class="btn btn-danger btn-sm borrar" data-i="${i}">
                    🗑
                </button>
            </td>
        </tr>`;
    });

    totalSpan.textContent = `${MONEDA}${total.toFixed(2)}`;
    productosInput.value = JSON.stringify(ordenCompra);
    totalInput.value = total.toFixed(2);
}

/* EVENTOS TABLA */
tbody.addEventListener('input', e => {
    const i = e.target.dataset.i;
    if (e.target.classList.contains('cantidad')) {
        ordenCompra[i].cantidad = parseInt(e.target.value);
    }
    if (e.target.classList.contains('costo')) {
        ordenCompra[i].costo = parseFloat(e.target.value);
    }
    render();
});

tbody.addEventListener('click', e => {
    if (e.target.classList.contains('borrar')) {
        ordenCompra.splice(e.target.dataset.i, 1);
        render();
    }
});

});
</script>
