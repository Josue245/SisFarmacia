<?php
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['id_usuario']) || !tienePermiso('dashboard_ver')) {
    redirigir('/mi_sistema/modules/auth/login.php');
}

/* =======================
   CONSULTAS RESUMEN
======================= */

// 1. Ventas completadas
$ventas_res = $conexion->query("
    SELECT COUNT(id_venta) AS total 
    FROM ventas 
    WHERE estado = 'completada'
");
$total_ventas = $ventas_res ? $ventas_res->fetch_assoc()['total'] : 0;

// 2. Compras recibidas
$compras_res = $conexion->query("
    SELECT COUNT(id_compra) AS total 
    FROM compras 
    WHERE estado = 'recibida'
");
$total_compras = $compras_res ? $compras_res->fetch_assoc()['total'] : 0;

// 3. Productos activos
$productos_res = $conexion->query("
    SELECT COUNT(id_producto) AS total 
    FROM productos 
    WHERE activo = 1
");
$total_productos = $productos_res ? $productos_res->fetch_assoc()['total'] : 0;

// 4. Productos con bajo stock
$productos_bajos_res = $conexion->query("
    SELECT COUNT(id_producto) AS total 
    FROM productos 
    WHERE activo = 1 
      AND stock <= stock_minimo
");
$total_productos_bajos = $productos_bajos_res
    ? $productos_bajos_res->fetch_assoc()['total']
    : 0;

// 5. PRODUCTOS VENCIDOS ✅
$productos_vencidos_res = $conexion->query("
    SELECT COUNT(id_producto) AS total
    FROM productos
    WHERE activo = 1
      AND fecha_vencimiento IS NOT NULL
      AND fecha_vencimiento < CURDATE()
");
$total_productos_vencidos = $productos_vencidos_res
    ? $productos_vencidos_res->fetch_assoc()['total']
    : 0;

/* =======================
   GRÁFICA DE VENTAS
======================= */
$sql_ventas_dias = "
    SELECT DATE(fecha_venta) AS dia, SUM(total_venta) AS total
    FROM ventas
    WHERE fecha_venta >= DATE_SUB(CURDATE(), INTERVAL 5 DAY)
      AND estado = 'completada'
    GROUP BY DATE(fecha_venta)
    ORDER BY dia ASC
";
$resultado_ventas = $conexion->query($sql_ventas_dias);

$dias_labels = [];
for ($i = 4; $i >= 0; $i--) {
    $fecha = date('Y-m-d', strtotime("-$i days"));
    $dias_labels[$fecha] = 0;
}

if ($resultado_ventas) {
    while ($fila = $resultado_ventas->fetch_assoc()) {
        $dias_labels[$fila['dia']] = $fila['total'];
    }
}

$labels_json = json_encode(array_keys($dias_labels));
$data_json   = json_encode(array_values($dias_labels));

require_once __DIR__ . '/includes/header.php';
?>

<div class="container-fluid">
    <h1 class="mt-4">Dashboard</h1>
    <p>
        Bienvenido, 
        <strong><?= htmlspecialchars($_SESSION['nombre_usuario'] ?? 'Usuario') ?></strong>
    </p>

    <!-- =======================
         TARJETAS RESUMEN
    ======================= -->
    <div class="row">

        <!-- Ventas -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card text-white bg-success h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fs-3 fw-bold"><?= $total_ventas ?></div>
                        <div>Ventas Realizadas</div>
                    </div>
                    <i class="fas fa-shopping-cart fa-3x opacity-50"></i>
                </div>
                <a class="card-footer text-white d-flex justify-content-between"
                   href="/mi_sistema/modules/ventas/listado_ventas.php">
                    <span>Ver Detalles</span>
                    <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>

        <!-- Compras -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card text-white bg-danger h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fs-3 fw-bold"><?= $total_compras ?></div>
                        <div>Compras Realizadas</div>
                    </div>
                    <i class="fas fa-truck fa-3x opacity-50"></i>
                </div>
                <a class="card-footer text-white d-flex justify-content-between"
                   href="/mi_sistema/modules/compras/index.php">
                    <span>Ver Detalles</span>
                    <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>

        <!-- Productos -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card text-white bg-warning h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fs-3 fw-bold"><?= $total_productos ?></div>
                        <div>Medicamentos en Inventario</div>
                    </div>
                    <i class="fas fa-box-open fa-3x opacity-50"></i>
                </div>
                <a class="card-footer text-white d-flex justify-content-between"
                   href="/mi_sistema/modules/productos/index.php">
                    <span>Ver Detalles</span>
                    <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>

        <!-- Bajo stock -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card text-white bg-info h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fs-3 fw-bold"><?= $total_productos_bajos ?></div>
                        <div>Medicamentos Bajos de Stock</div>
                    </div>
                    <i class="fas fa-exclamation-triangle fa-3x opacity-50"></i>
                </div>
                <a class="card-footer text-white d-flex justify-content-between"
                   href="/mi_sistema/modules/reportes/stock_bajo.php">
                    <span>Ver Detalles</span>
                    <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>

        <!-- 🔴 VENCIDOS -->
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card text-white bg-dark h-100">
                <div class="card-body d-flex justify-content-between align-items-center">
                    <div>
                        <div class="fs-3 fw-bold"><?= $total_productos_vencidos ?></div>
                        <div>Medicamentos Vencidos</div>
                    </div>
                    <i class="fas fa-skull-crossbones fa-3x opacity-50"></i>
                </div>
                <a class="card-footer text-white d-flex justify-content-between"
                   href="/mi_sistema/modules/reportes/productos_vencidos.php">
                    <span>Ver Detalles</span>
                    <i class="fas fa-arrow-circle-right"></i>
                </a>
            </div>
        </div>

    </div>

    <!-- =======================
         GRÁFICO
    ======================= -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header">
                    <i class="fas fa-chart-bar me-1"></i>
                    Ventas de los Últimos 5 Días
                </div>
                <div class="card-body">
                    <canvas id="graficoVentas" width="100%" height="30"></canvas>
                </div>
            </div>
        </div>
    </div>

</div>

<script>
const labelsVentas = <?= $labels_json ?>;
const dataVentas   = <?= $data_json ?>;
</script>

<script src="/mi_sistema/assets/js/dashboard.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
