<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';

if (!isset($_SESSION['id_usuario']) || !tienePermiso('ventas_crear')) {
    echo "<div class='alert alert-danger'>No tienes permiso para acceder a esta sección.</div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

$clientes = $conexion->query("
    SELECT id_cliente, nombre_cliente 
    FROM clientes 
    WHERE activo = 1 
    ORDER BY nombre_cliente ASC
");
?>

<div class="container-fluid">
    <div class="row">

        <!-- IZQUIERDA -->
        <div class="col-md-7">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h4>Punto de Venta</h4>

                    <div class="mb-3 position-relative">
                        <label class="form-label">Buscar Producto</label>
                        <input type="text" id="buscar_producto" class="form-control"
                               placeholder="Nombre del medicamento">
                        <div id="resultados_busqueda"
                             class="list-group position-absolute w-100"
                             style="z-index:1000;"></div>
                    </div>

                    <h5>🛒 Carrito</h5>

                    <div class="table-responsive">
                        <table class="table table-bordered">
                            <thead class="table-dark">
                            <tr>
                                <th>Producto</th>
                                <th>Presentación</th>
                                <th>Precio</th>
                                <th>Cantidad</th>
                                <th>Subtotal</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody id="carrito_tbody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- DERECHA -->
        <div class="col-md-5">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h4>Resumen</h4>

                    <div class="mb-3">
                        <label>Cliente</label>
                        <select id="id_cliente" class="form-select">
                            <option value="">Venta genérica</option>
                            <?php while ($c = $clientes->fetch_assoc()): ?>
                                <option value="<?= $c['id_cliente'] ?>">
                                    <?= htmlspecialchars($c['nombre_cliente']) ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>

                    <!-- ✅ METODO PAGO -->
                    <div class="mb-3">
                        <label>Método de pago</label>
                        <select id="metodo_pago" class="form-select">
                            <option value="efectivo" selected>Efectivo</option>
                            <option value="yape">Yape</option>
                            <option value="plin">Plin</option>
                        </select>
                        <small class="text-muted">Si eliges Yape/Plin, se asume pago exacto.</small>
                    </div>

                    <div class="d-flex justify-content-between fs-4">
                        <strong>TOTAL:</strong>
                        <strong id="total_venta"><?= getMoneda(); ?>0.00</strong>
                    </div>

                    <!-- ✅ BLOQUE EFECTIVO -->
                    <div id="bloque_efectivo">
                        <div class="mb-3">
                            <label>Monto pagado</label>
                            <input type="number" id="monto_pagado"
                                   class="form-control"
                                   min="0"
                                   step="0.01"
                                   placeholder="Ingrese monto">
                        </div>

                        <div class="d-flex justify-content-between">
                            <span>Vuelto:</span>
                            <strong id="vuelto"><?= getMoneda(); ?>0.00</strong>
                        </div>
                    </div>

                    <hr>

                    <button id="btn_finalizar_venta"
                            class="btn btn-success btn-lg w-100"
                            disabled>
                        Finalizar Venta
                    </button>
                </div>
            </div>
        </div>

    </div>
</div>

<script src="/mi_sistema/assets/js/ventas.js"></script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>
