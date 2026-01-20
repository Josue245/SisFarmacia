<?php
require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['id_usuario']) || !tienePermiso('dashboard_ver')) {
    redirigir('/mi_sistema/modules/auth/login.php');
}

/* ======================= CONSULTAS MEJORADAS ======================= */

// 1. Ventas del día y del mes
$ventas_hoy_res = $conexion->query("
    SELECT 
        COUNT(*) AS total_ventas,
        COALESCE(SUM(total_venta), 0) AS monto_ventas
    FROM ventas 
    WHERE DATE(fecha_venta) = CURDATE() 
    AND estado = 'completada'
");
$ventas_hoy = $ventas_hoy_res ? $ventas_hoy_res->fetch_assoc() : ['total_ventas'=>0,'monto_ventas'=>0];

$ventas_mes_res = $conexion->query("
    SELECT 
        COUNT(*) AS total_ventas,
        COALESCE(SUM(total_venta), 0) AS monto_ventas
    FROM ventas 
    WHERE MONTH(fecha_venta) = MONTH(CURDATE())
    AND YEAR(fecha_venta) = YEAR(CURDATE())
    AND estado = 'completada'
");
$ventas_mes = $ventas_mes_res ? $ventas_mes_res->fetch_assoc() : ['total_ventas'=>0,'monto_ventas'=>0];

// 2. Productos
$productos_res = $conexion->query("SELECT COUNT(*) AS total FROM productos WHERE activo = 1");
$total_productos = $productos_res ? (int)$productos_res->fetch_assoc()['total'] : 0;

// 3. Productos con bajo stock
$productos_bajos_res = $conexion->query("
    SELECT COUNT(*) AS total 
    FROM productos 
    WHERE activo = 1 AND stock <= stock_minimo AND stock > 0
");
$total_productos_bajos = $productos_bajos_res ? (int)$productos_bajos_res->fetch_assoc()['total'] : 0;

// 4. Productos sin stock
$productos_sin_stock_res = $conexion->query("
    SELECT COUNT(*) AS total 
    FROM productos 
    WHERE activo = 1 AND stock = 0
");
$total_sin_stock = $productos_sin_stock_res ? (int)$productos_sin_stock_res->fetch_assoc()['total'] : 0;

// 5. Productos vencidos
$productos_vencidos_res = $conexion->query("
    SELECT COUNT(*) AS total 
    FROM productos 
    WHERE activo = 1 
    AND fecha_vencimiento IS NOT NULL 
    AND fecha_vencimiento < CURDATE()
");
$total_vencidos = $productos_vencidos_res ? (int)$productos_vencidos_res->fetch_assoc()['total'] : 0;

// 6. Productos próximos a vencer (30 días)
$productos_por_vencer_res = $conexion->query("
    SELECT COUNT(*) AS total 
    FROM productos 
    WHERE activo = 1 
    AND fecha_vencimiento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
");
$total_por_vencer = $productos_por_vencer_res ? (int)$productos_por_vencer_res->fetch_assoc()['total'] : 0;

// 7. Total de clientes
$clientes_res = $conexion->query("SELECT COUNT(*) AS total FROM clientes WHERE activo = 1");
$total_clientes = $clientes_res ? (int)$clientes_res->fetch_assoc()['total'] : 0;

// 8. Top 5 productos más vendidos
$top_productos = $conexion->query("
    SELECT 
        p.nombre,
        SUM(dv.cantidad) AS total_vendido
    FROM detalle_ventas dv
    JOIN productos p ON dv.id_producto = p.id_producto
    JOIN ventas v ON dv.id_venta = v.id_venta
    WHERE v.estado = 'completada'
    AND DATE(v.fecha_venta) >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY p.id_producto
    ORDER BY total_vendido DESC
    LIMIT 5
");

// 9. Ventas por método de pago
$ventas_metodo = $conexion->query("
    SELECT 
        metodo_pago,
        COUNT(*) AS cantidad,
        SUM(total_venta) AS monto
    FROM ventas
    WHERE MONTH(fecha_venta) = MONTH(CURDATE())
    AND estado = 'completada'
    GROUP BY metodo_pago
");

// 10. Gráfico de ventas últimos 7 días
$ventas_7dias = $conexion->query("
    SELECT 
        DATE(fecha_venta) AS dia,
        COUNT(*) AS num_ventas,
        SUM(total_venta) AS monto
    FROM ventas
    WHERE fecha_venta >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    AND estado = 'completada'
    GROUP BY DATE(fecha_venta)
    ORDER BY dia ASC
");

$dias_labels = [];
$dias_cantidad = [];
$dias_monto = [];

for ($i = 6; $i >= 0; $i--) {
    $fecha = date('Y-m-d', strtotime("-$i days"));
    $dias_labels[] = date('d/m', strtotime($fecha));
    $dias_cantidad[$fecha] = 0;
    $dias_monto[$fecha] = 0;
}

if ($ventas_7dias) {
    while ($row = $ventas_7dias->fetch_assoc()) {
        $dias_cantidad[$row['dia']] = (int)$row['num_ventas'];
        $dias_monto[$row['dia']] = (float)$row['monto'];
    }
}

$labels_json = json_encode($dias_labels);
$data_cantidad_json = json_encode(array_values($dias_cantidad));
$data_monto_json = json_encode(array_values($dias_monto));

// 11. Últimas 5 ventas
$ultimas_ventas = $conexion->query("
    SELECT 
        v.id_venta,
        v.total_venta,
        v.fecha_venta,
        c.nombre_cliente
    FROM ventas v
    LEFT JOIN clientes c ON v.id_cliente = c.id_cliente
    WHERE v.estado = 'completada'
    ORDER BY v.fecha_venta DESC
    LIMIT 5
");

require_once __DIR__ . '/includes/header.php';

$moneda = getMoneda();
?>

<style>
    /* ====== TEMA CLARO CON COLORES ====== */
:root{
    --bg: #f5f6f8;
    --card: #ffffff;
    --card2: #ffffff;
    --stroke: #e5e7eb;
    --text: #111827;
    --muted:#6b7280;
}

body.bg-light{
    background: var(--bg) !important;
}

.page-wrap{
    color: var(--text);
}

.glass{
    background: var(--card);
    border: 1px solid var(--stroke);
    box-shadow: 0 10px 25px rgba(17,24,39,0.06);
    border-radius: 14px;
    overflow: hidden;
}

.glass-header{
    background: var(--card2);
    border-bottom: 1px solid var(--stroke);
}

/* ========== KPIS CON COLORES DIFERENTES ========== */
.kpi{
    border-radius: 14px;
    border: none;
    box-shadow: 0 4px 15px rgba(0,0,0,0.1);
    transition: transform .25s ease, box-shadow .25s ease;
    position: relative;
    overflow: hidden;
    min-height: 132px;
}
.kpi:hover{ 
    transform: translateY(-4px); 
    box-shadow: 0 8px 25px rgba(0,0,0,0.15); 
}

/* CAJA 1: AZUL */
.row .col-xl-3:nth-child(1) .kpi{
    background: #5B6FDB !important;
}
.row .col-xl-3:nth-child(1) .kpi .label,
.row .col-xl-3:nth-child(1) .kpi .value,
.row .col-xl-3:nth-child(1) .kpi .sub,
.row .col-xl-3:nth-child(1) .kpi .link-soft{
    color: #ffffff !important;
}
.row .col-xl-3:nth-child(1) .kpi .icon{
    color: rgba(255,255,255,0.25) !important;
    opacity: 1 !important;
}

/* CAJA 2: VERDE */
.row .col-xl-3:nth-child(2) .kpi{
    background: #10B981 !important;
}
.row .col-xl-3:nth-child(2) .kpi .label,
.row .col-xl-3:nth-child(2) .kpi .value,
.row .col-xl-3:nth-child(2) .kpi .sub,
.row .col-xl-3:nth-child(2) .kpi .link-soft{
    color: #ffffff !important;
}
.row .col-xl-3:nth-child(2) .kpi .icon{
    color: rgba(255,255,255,0.25) !important;
    opacity: 1 !important;
}

/* CAJA 3: NARANJA */
.row .col-xl-3:nth-child(3) .kpi{
    background: #F59E0B !important;
}
.row .col-xl-3:nth-child(3) .kpi .label,
.row .col-xl-3:nth-child(3) .kpi .value,
.row .col-xl-3:nth-child(3) .kpi .sub,
.row .col-xl-3:nth-child(3) .kpi .link-soft{
    color: #ffffff !important;
}
.row .col-xl-3:nth-child(3) .kpi .icon{
    color: rgba(255,255,255,0.25) !important;
    opacity: 1 !important;
}

/* CAJA 4: ROJO */
.row .col-xl-3:nth-child(4) .kpi{
    background: #EF4444 !important;
}
.row .col-xl-3:nth-child(4) .kpi .label,
.row .col-xl-3:nth-child(4) .kpi .value,
.row .col-xl-3:nth-child(4) .kpi .sub,
.row .col-xl-3:nth-child(4) .kpi .link-soft{
    color: #ffffff !important;
}
.row .col-xl-3:nth-child(4) .kpi .icon{
    color: rgba(255,255,255,0.25) !important;
    opacity: 1 !important;
}

.kpi::after{
    content:"";
    position:absolute; 
    top: 0;
    right: 0;
    width: 150px;
    height: 150px;
    background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%);
    pointer-events:none;
}

.kpi .label{ font-size: 0.85rem; }
.kpi .value{ font-size: 2rem; font-weight: 800; letter-spacing:-0.5px; }
.kpi .sub{ font-size: .9rem; }
.kpi .icon{ font-size: 2.4rem; }

.chip{
    display:inline-flex; align-items:center; gap:.45rem;
    padding: .35rem .7rem;
    border: 1px solid var(--stroke);
    background: #ffffff;
    border-radius: 999px;
    color: var(--muted);
    font-size: .85rem;
}

/* ========== ALERTAS CON COLOR NARANJA ========== */
.alert-card{
    background: var(--card);
    border: none;
    border-radius: 14px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.08);
    overflow:hidden;
    transition: transform .25s ease;
}
.alert-card:hover{ transform: translateY(-3px); }

.alert-card .head{
    background: #FDB44B !important;
    padding: 14px 16px;
    display:flex; 
    align-items:center; 
    justify-content:space-between;
    border-bottom: none;
}

.alert-card .alert-pill{
    background: rgba(255,255,255,0.95) !important;
    border-color: transparent !important;
    color: #D97706 !important;
    font-weight: 600;
    padding:.2rem .55rem;
    border-radius:999px;
    font-size:.75rem;
}

.alert-card .body{ 
    padding: 16px; 
    text-align:center; 
    background: #ffffff; 
}
.alert-card .num{ 
    font-size: 2rem; 
    font-weight:800; 
    color: var(--text); 
}
.alert-card .txt{ 
    color: var(--muted); 
    margin:0; 
}

/* ========== TABLAS ========== */
.table-dark tbody tr td {
    color: #111827 !important;
}

.table-dark tbody tr td.fw-bold {
    color: #111827 !important;
}

.table-dark tbody tr td.muted {
    color: #6b7280 !important;
}

.table-dark{
    --bs-table-bg: #ffffff;
    --bs-table-striped-bg: #f9fafb;
    --bs-table-hover-bg: #f3f4f6;
    --bs-table-color: #111827;
    --bs-table-border-color: #e5e7eb;
}

.table thead th{
    color: #111827;
    background: #f9fafb;
    border-bottom: 1px solid #e5e7eb;
}

.table td, .table th{ vertical-align: middle; }

.canvas-wrap{
    height: 320px;
}

.section-title{
    font-weight: 800;
    letter-spacing: -0.3px;
    margin: 0;
    color: var(--text);
}

.muted{ color: var(--muted); }

.link-soft{
    color: #2563eb;
    text-decoration:none;
}
.link-soft:hover{ text-decoration:underline; }

@media (max-width: 992px){
    .canvas-wrap{ height: 280px; }
}
</style>

<div class="container-fluid px-4 page-wrap">

    <!-- HEADER -->
    <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mt-4 mb-3">
        <div>
            <h1 class="display-6 fw-bold mb-1">
                <i class="fas fa-chart-line me-2"></i>Dashboard
            </h1>
            <div class="muted">
                <?php
                $dias = ['Domingo','Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'];
                $meses = ['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'];
                $dia_semana = $dias[date('w')];
                $dia = date('d');
                $mes = $meses[date('n') - 1];
                $anio = date('Y');
                ?>
                <span class="chip"><i class="far fa-calendar"></i> <?= "$dia_semana, $dia de $mes de $anio" ?></span>
                <span class="chip"><i class="fas fa-user"></i> <?= htmlspecialchars($_SESSION['nombre_usuario'] ?? 'Usuario') ?></span>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="/mi_sistema/modules/ventas/index.php">
                <i class="fas fa-cash-register me-1"></i> Ir a Ventas
            </a>
            <a class="btn btn-primary" href="/mi_sistema/modules/reportes/index.php">
                <i class="fas fa-chart-bar me-1"></i> Reportes
            </a>
        </div>
    </div>

    <!-- KPIs -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="kpi p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">Ventas de hoy</div>
                        <div class="value"><?= (int)$ventas_hoy['total_ventas'] ?></div>
                        <div class="sub"><i class="fas fa-coins me-1"></i><?= $moneda . number_format((float)$ventas_hoy['monto_ventas'], 2) ?></div>
                    </div>
                    <div class="icon"><i class="fas fa-receipt"></i></div>
                </div>
                <div class="mt-2">
                    <a class="link-soft" href="/mi_sistema/modules/ventas/listado_ventas.php">Ver detalle <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="kpi p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">Ventas del mes</div>
                        <div class="value"><?= (int)$ventas_mes['total_ventas'] ?></div>
                        <div class="sub"><i class="fas fa-coins me-1"></i><?= $moneda . number_format((float)$ventas_mes['monto_ventas'], 2) ?></div>
                    </div>
                    <div class="icon"><i class="fas fa-chart-line"></i></div>
                </div>
                <div class="mt-2">
                    <a class="link-soft" href="/mi_sistema/modules/reportes/ventas_mes.php">Ver reporte <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="kpi p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">Medicamentos activos</div>
                        <div class="value"><?= $total_productos ?></div>
                        <div class="sub"><i class="fas fa-pills me-1"></i>En inventario</div>
                    </div>
                    <div class="icon"><i class="fas fa-boxes"></i></div>
                </div>
                <div class="mt-2">
                    <a class="link-soft" href="/mi_sistema/modules/productos/index.php">Abrir inventario <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="kpi p-3">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="label">Clientes activos</div>
                        <div class="value"><?= $total_clientes ?></div>
                        <div class="sub"><i class="fas fa-user-check me-1"></i>Registrados</div>
                    </div>
                    <div class="icon"><i class="fas fa-users"></i></div>
                </div>
                <div class="mt-2">
                    <a class="link-soft" href="/mi_sistema/modules/clientes/index.php">Ver clientes <i class="fas fa-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>
    </div>

    <!-- ALERTAS -->
    <div class="row g-3 mb-4">
        <div class="col-xl-3 col-md-6">
            <div class="alert-card">
                <div class="head">
                    <span class="alert-pill"><i class="fas fa-exclamation-triangle me-1"></i>Stock bajo</span>
                    <?php if ($total_productos_bajos > 0): ?>
                        <span class="badge bg-warning text-dark">Atención</span>
                    <?php endif; ?>
                </div>
                <div class="body">
                    <div class="num"><?= $total_productos_bajos ?></div>
                    <p class="txt">Medicamentos con stock bajo</p>
                    <a class="link-soft" href="/mi_sistema/modules/reportes/stock_bajo.php">Ver lista</a>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="alert-card">
                <div class="head">
                    <span class="alert-pill"><i class="fas fa-box-open me-1"></i>Sin stock</span>
                    <?php if ($total_sin_stock > 0): ?>
                        <span class="badge bg-danger">Urgente</span>
                    <?php endif; ?>
                </div>
                <div class="body">
                    <div class="num"><?= $total_sin_stock ?></div>
                    <p class="txt">Medicamentos agotados</p>
                    <a class="link-soft" href="/mi_sistema/modules/reportes/sin_stock.php">Ver lista</a>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="alert-card">
                <div class="head">
                    <span class="alert-pill"><i class="fas fa-skull-crossbones me-1"></i>Vencidos</span>
                    <?php if ($total_vencidos > 0): ?>
                        <span class="badge bg-dark">Retirar</span>
                    <?php endif; ?>
                </div>
                <div class="body">
                    <div class="num"><?= $total_vencidos ?></div>
                    <p class="txt">Medicamentos vencidos</p>
                    <a class="link-soft" href="/mi_sistema/modules/reportes/productos_vencidos.php">Ver lista</a>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="alert-card">
                <div class="head">
                    <span class="alert-pill"><i class="fas fa-clock me-1"></i>Por vencer</span>
                    <?php if ($total_por_vencer > 0): ?>
                        <span class="badge bg-info text-dark">Próximos</span>
                    <?php endif; ?>
                </div>
                <div class="body">
                    <div class="num"><?= $total_por_vencer ?></div>
                    <p class="txt">Vencen en 30 días</p>
                    <a class="link-soft" href="/mi_sistema/modules/reportes/por_vencer.php">Ver lista</a>
                </div>
            </div>
        </div>
    </div>

    <!-- GRAFICOS + TABLAS -->
    <div class="row g-3 mb-4">
        <!-- Combo chart -->
        <div class="col-xl-8">
            <div class="glass">
                <div class="glass-header p-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="section-title mb-0"><i class="fas fa-chart-area me-2"></i>Tendencia de ventas</h5>
                        <div class="muted small">Últimos 7 días: monto vs cantidad</div>
                    </div>
                </div>
                <div class="p-3">
                    <div class="canvas-wrap">
                        <canvas id="graficoVentas"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pie chart -->
        <div class="col-xl-4">
            <div class="glass">
                <div class="glass-header p-3">
                    <h5 class="section-title mb-0"><i class="fas fa-wallet me-2"></i>Método de pago</h5>
                    <div class="muted small">Distribución del mes (cantidad)</div>
                </div>
                <div class="p-3">
                    <div class="canvas-wrap" style="height: 320px;">
                        <canvas id="graficoMetodosPago"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- TABLAS -->
    <div class="row g-3 mb-4">
        <!-- Top productos -->
        <div class="col-xl-6">
            <div class="glass">
                <div class="glass-header p-3">
                    <h5 class="section-title mb-0"><i class="fas fa-star me-2"></i>Top 5 medicamentos (30 días)</h5>
                    <div class="muted small">Mayor cantidad vendida</div>
                </div>
                <div class="p-3">
                    <div class="table-responsive">
                        <table class="table table-dark table-striped table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th class="text-end">Cantidad</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($top_productos && $top_productos->num_rows > 0): ?>
                                    <?php while($tp = $top_productos->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($tp['nombre']) ?></td>
                                            <td class="text-end fw-bold"><?= (int)$tp['total_vendido'] ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="2" class="text-center muted">Sin datos en los últimos 30 días.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Ultimas ventas -->
        <div class="col-xl-6">
            <div class="glass">
                <div class="glass-header p-3">
                    <h5 class="section-title mb-0"><i class="fas fa-receipt me-2"></i>Últimas 5 ventas</h5>
                    <div class="muted small">Registro reciente</div>
                </div>
                <div class="p-3">
                    <div class="table-responsive">
                        <table class="table table-dark table-striped table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Cliente</th>
                                    <th>Fecha</th>
                                    <th class="text-end">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($ultimas_ventas && $ultimas_ventas->num_rows > 0): ?>
                                    <?php while($uv = $ultimas_ventas->fetch_assoc()): ?>
                                        <tr>
                                            <td class="fw-bold">#<?= (int)$uv['id_venta'] ?></td>
                                            <td><?= htmlspecialchars($uv['nombre_cliente'] ?? 'Venta genérica') ?></td>
                                            <td class="muted"><?= date('d/m/Y H:i', strtotime($uv['fecha_venta'])) ?></td>
                                            <td class="text-end fw-bold"><?= $moneda . number_format((float)$uv['total_venta'], 2) ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center muted">Aún no hay ventas registradas.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="pt-2">
                        <a class="link-soft" href="/mi_sistema/modules/ventas/listado_ventas.php">Ver historial completo <i class="fas fa-arrow-right ms-1"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const labelsVentas = <?= $labels_json ?>;
const dataCantidad = <?= $data_cantidad_json ?>;
const dataMonto = <?= $data_monto_json ?>;

// Combo chart (bar + line)
const ctxVentas = document.getElementById('graficoVentas');
if (ctxVentas) {
    new Chart(ctxVentas, {
        data: {
            labels: labelsVentas,
            datasets: [
                {
                    type: 'bar',
                    label: 'Monto (<?= addslashes($moneda) ?>)',
                    data: dataMonto,
                    borderWidth: 0,
                    borderRadius: 10
                },
                {
                    type: 'line',
                    label: 'Cantidad de ventas',
                    data: dataCantidad,
                    borderWidth: 3,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    tension: 0.35,
                    yAxisID: 'y1'
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { position: 'top', labels: { color: '#111827' } },
                tooltip: {
                    backgroundColor: 'rgba(17,24,39,0.92)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    padding: 12,
                    cornerRadius: 10
                }
            },
            scales: {
                x: { ticks: { color: '#6b7280' }, grid: { color: 'rgba(17,24,39,0.06)' } },
                y: {
                    position: 'left',
                    ticks: { color: '#6b7280' },
                    grid: { color: 'rgba(17,24,39,0.06)' },
                    title: { display: true, text: 'Monto', color: '#6b7280' }
                },
                y1: {
                    position: 'right',
                    ticks: { color: '#6b7280' },
                    grid: { drawOnChartArea: false },
                    title: { display: true, text: 'Cantidad', color: '#6b7280' }
                }
            }
        }
    });
}

// Doughnut: método de pago (mes)
<?php
$metodos_labels = [];
$metodos_data = [];

if ($ventas_metodo) {
    mysqli_data_seek($ventas_metodo, 0);
    while ($m = $ventas_metodo->fetch_assoc()) {
        $metodos_labels[] = $m['metodo_pago'] ?: 'efectivo';
        $metodos_data[] = (int)$m['cantidad'];
    }
}
?>
const metodoLabels = <?= json_encode($metodos_labels) ?>;
const metodoData = <?= json_encode($metodos_data) ?>;

const ctxMetodos = document.getElementById('graficoMetodosPago');
if (ctxMetodos) {
    new Chart(ctxMetodos, {
        type: 'doughnut',
        data: {
            labels: metodoLabels,
            datasets: [{
                data: metodoData,
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { color: '#111827' } },
                tooltip: {
                    backgroundColor: 'rgba(17,24,39,0.92)',
                    titleColor: '#fff',
                    bodyColor: '#fff',
                    padding: 12,
                    cornerRadius: 10
                }
            },
            cutout: '70%'
        }
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
