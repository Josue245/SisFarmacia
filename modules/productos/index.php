<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';

if (!isset($_SESSION['id_usuario'])) {
    redirigir('/mi_sistema/modules/auth/login.php');
}

if (!tienePermiso('productos_ver_lista')) {
    echo "<div class='alert alert-danger'>No tienes permiso para acceder.</div>";
    require_once __DIR__ . '/../../includes/footer.php';
    exit;
}

// ========================================
// PARÁMETROS DE PAGINACIÓN Y BÚSQUEDA
// ========================================
$ver_inactivos = isset($_GET['ver']) && $_GET['ver'] === 'inactivos';
$filtro_activo = $ver_inactivos ? 0 : 1;

// Búsqueda
$busqueda = isset($_GET['buscar']) ? trim($_GET['buscar']) : '';

// Paginación
$registros_por_pagina = 20; // Cambia este número según necesites
$pagina_actual = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$offset = ($pagina_actual - 1) * $registros_por_pagina;

// ========================================
// CONTAR TOTAL DE REGISTROS (para paginación)
// ========================================
$sql_count = "SELECT COUNT(*) as total FROM productos p WHERE p.activo = ?";
$params_count = [$filtro_activo];
$types_count = "i";

if (!empty($busqueda)) {
    $sql_count .= " AND (p.nombre LIKE ? OR p.descripcion LIKE ? OR p.laboratorio LIKE ?)";
    $busqueda_param = "%{$busqueda}%";
    $params_count = array_merge($params_count, [$busqueda_param, $busqueda_param, $busqueda_param]);
    $types_count .= "sss";
}

$stmt_count = $conexion->prepare($sql_count);
$stmt_count->bind_param($types_count, ...$params_count);
$stmt_count->execute();
$total_registros = $stmt_count->get_result()->fetch_assoc()['total'];
$total_paginas = ceil($total_registros / $registros_por_pagina);

// ========================================
// CONSULTA DE PRODUCTOS CON PAGINACIÓN
// ========================================
$sql = "
    SELECT p.*, pr.nombre AS nombre_presentacion
    FROM productos p
    LEFT JOIN presentaciones pr ON p.id_presentacion = pr.id_presentacion
    WHERE p.activo = ?
";

$params = [$filtro_activo];
$types = "i";

// Agregar búsqueda si existe
if (!empty($busqueda)) {
    $sql .= " AND (p.nombre LIKE ? OR p.descripcion LIKE ? OR p.laboratorio LIKE ?)";
    $busqueda_param = "%{$busqueda}%";
    $params = array_merge($params, [$busqueda_param, $busqueda_param, $busqueda_param]);
    $types .= "sss";
}

$sql .= " ORDER BY p.nombre ASC LIMIT ? OFFSET ?";
$params = array_merge($params, [$registros_por_pagina, $offset]);
$types .= "ii";

$stmt = $conexion->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$resultado = $stmt->get_result();

// ========================================
// PRESENTACIONES Y PROVEEDORES (sin cambios)
// ========================================
$presentaciones_resultado = $conexion->query(
    "SELECT * FROM presentaciones WHERE activo = 1 ORDER BY nombre ASC"
);

$proveedores_resultado = $conexion->query(
    "SELECT id_proveedor, nombre_proveedor
     FROM proveedores
     WHERE activo = 1
     ORDER BY nombre_proveedor ASC"
);
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="m-0">
            <i class="fas fa-box-open"></i> Gestión de Inventario
        </h2>

        <div>
            <?php if ($ver_inactivos): ?>
                <a href="index.php" class="btn btn-info btn-sm">
                    Ver Activos
                </a>
            <?php else: ?>
                <a href="index.php?ver=inactivos" class="btn btn-secondary btn-sm">
                    Ver Inactivos
                </a>
            <?php endif; ?>

            <?php if (tienePermiso('productos_crear')): ?>
                <button class="btn btn-primary btn-sm"
                        data-bs-toggle="modal"
                        data-bs-target="#productoModal">
                    <i class="fas fa-plus"></i> Agregar Producto
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="card-body">
        
        <!-- ========================================
             BUSCADOR
             ======================================== -->
        <div class="row mb-3">
            <div class="col-md-6">
                <form method="GET" action="index.php" class="d-flex gap-2">
                    <?php if ($ver_inactivos): ?>
                        <input type="hidden" name="ver" value="inactivos">
                    <?php endif; ?>
                    
                    <input type="text" 
                           name="buscar" 
                           class="form-control form-control-sm" 
                           placeholder="Buscar por nombre, descripción o laboratorio..."
                           value="<?= htmlspecialchars($busqueda) ?>">
                    
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fas fa-search"></i> Buscar
                    </button>
                    
                    <?php if (!empty($busqueda)): ?>
                        <a href="index.php<?= $ver_inactivos ? '?ver=inactivos' : '' ?>" 
                           class="btn btn-secondary btn-sm">
                            <i class="fas fa-times"></i> Limpiar
                        </a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="col-md-6 text-end">
                <small class="text-muted">
                    Mostrando <?= min($offset + 1, $total_registros) ?> - <?= min($offset + $registros_por_pagina, $total_registros) ?> 
                    de <?= $total_registros ?> productos
                </small>
            </div>
        </div>

        <!-- ========================================
             TABLA DE PRODUCTOS
             ======================================== -->
        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>Nombre</th>
                        <th>Presentación</th>
                        <th>Precio</th>
                        <th>Stock</th>
                        <th>Estado</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($resultado->num_rows > 0): ?>
                        <?php while ($p = $resultado->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($p['nombre']) ?></td>
                                <td><?= htmlspecialchars($p['nombre_presentacion'] ?? 'Sin presentación') ?></td>
                                <td>S/ <?= number_format($p['precio_venta'], 2) ?></td>
                                <td>
                                    <span class="badge <?= $p['stock'] <= $p['stock_minimo'] ? 'bg-danger' : 'bg-success' ?>">
                                        <?= $p['stock'] ?>
                                    </span>
                                </td>
                                <td>
                                    <?= $p['activo']
                                        ? '<span class="badge bg-success">Activo</span>'
                                        : '<span class="badge bg-danger">Inactivo</span>' ?>
                                </td>
                                <td class="text-nowrap">

                                    <?php if (tienePermiso('productos_editar')): ?>
                                        <button type="button"
                                                class="btn btn-sm btn-warning edit-btn"
                                                data-bs-toggle="modal"
                                                data-bs-target="#productoModal"
                                                data-id="<?= $p['id_producto'] ?>"
                                                data-nombre="<?= htmlspecialchars($p['nombre']) ?>"
                                                data-descripcion="<?= htmlspecialchars($p['descripcion']) ?>"
                                                data-laboratorio="<?= htmlspecialchars($p['laboratorio']) ?>"
                                                data-principio="<?= htmlspecialchars($p['principio_activo']) ?>"
                                                data-lote="<?= htmlspecialchars($p['lote']) ?>"
                                                data-vencimiento="<?= $p['fecha_vencimiento'] ?>"
                                                data-blister="<?= $p['blister'] ?>"
                                                data-caja="<?= $p['caja'] ?>"
                                                data-presentacion="<?= $p['id_presentacion'] ?>"
                                                data-proveedor="<?= $p['id_proveedor'] ?>"
                                                data-compra="<?= $p['precio_compra'] ?>"
                                                data-utilidad="<?= $p['utilidad'] ?>"
                                                data-venta="<?= $p['precio_venta'] ?>"
                                                data-stock="<?= $p['stock'] ?>"
                                                data-stockmin="<?= $p['stock_minimo'] ?>"
                                                data-stockmax="<?= $p['stock_maximo'] ?>">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                    <?php endif; ?>

                                    <?php if (tienePermiso('productos_cambiar_estado')): ?>
                                        <?php if ($p['activo']): ?>
                                            <a href="cambiar_estado.php?id=<?= $p['id_producto']; ?>&estado=0"
                                               class="btn btn-sm btn-danger"
                                               title="Desactivar"
                                               onclick="return confirm('¿Desactivar este producto?')">
                                                <i class="fas fa-ban"></i>
                                            </a>
                                        <?php else: ?>
                                            <a href="cambiar_estado.php?id=<?= $p['id_producto']; ?>&estado=1"
                                               class="btn btn-sm btn-success"
                                               title="Activar"
                                               onclick="return confirm('¿Activar este producto?')">
                                                <i class="fas fa-check"></i>
                                            </a>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                <?php if (!empty($busqueda)): ?>
                                    <i class="fas fa-search fa-2x mb-2"></i><br>
                                    No se encontraron productos con "<strong><?= htmlspecialchars($busqueda) ?></strong>"
                                <?php else: ?>
                                    <i class="fas fa-box-open fa-2x mb-2"></i><br>
                                    No hay productos <?= $ver_inactivos ? 'inactivos' : 'activos'; ?>.
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- ========================================
             PAGINACIÓN
             ======================================== -->
        <?php if ($total_paginas > 1): ?>
            <nav aria-label="Paginación de productos">
                <ul class="pagination pagination-sm justify-content-center mb-0">
                    
                    <!-- Botón Anterior -->
                    <li class="page-item <?= $pagina_actual <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="?pagina=<?= $pagina_actual - 1 ?><?= !empty($busqueda) ? '&buscar=' . urlencode($busqueda) : '' ?><?= $ver_inactivos ? '&ver=inactivos' : '' ?>">
                            <i class="fas fa-chevron-left"></i> Anterior
                        </a>
                    </li>

                    <!-- Números de página -->
                    <?php
                    $rango = 2; // Mostrar 2 páginas antes y después de la actual
                    $inicio = max(1, $pagina_actual - $rango);
                    $fin = min($total_paginas, $pagina_actual + $rango);

                    // Primera página
                    if ($inicio > 1) {
                        echo '<li class="page-item"><a class="page-link" href="?pagina=1' . (!empty($busqueda) ? '&buscar=' . urlencode($busqueda) : '') . ($ver_inactivos ? '&ver=inactivos' : '') . '">1</a></li>';
                        if ($inicio > 2) {
                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                        }
                    }

                    // Páginas del rango
                    for ($i = $inicio; $i <= $fin; $i++):
                    ?>
                        <li class="page-item <?= $i == $pagina_actual ? 'active' : '' ?>">
                            <a class="page-link" href="?pagina=<?= $i ?><?= !empty($busqueda) ? '&buscar=' . urlencode($busqueda) : '' ?><?= $ver_inactivos ? '&ver=inactivos' : '' ?>">
                                <?= $i ?>
                            </a>
                        </li>
                    <?php endfor; ?>

                    <?php
                    // Última página
                    if ($fin < $total_paginas) {
                        if ($fin < $total_paginas - 1) {
                            echo '<li class="page-item disabled"><span class="page-link">...</span></li>';
                        }
                        echo '<li class="page-item"><a class="page-link" href="?pagina=' . $total_paginas . (!empty($busqueda) ? '&buscar=' . urlencode($busqueda) : '') . ($ver_inactivos ? '&ver=inactivos' : '') . '">' . $total_paginas . '</a></li>';
                    }
                    ?>

                    <!-- Botón Siguiente -->
                    <li class="page-item <?= $pagina_actual >= $total_paginas ? 'disabled' : '' ?>">
                        <a class="page-link" href="?pagina=<?= $pagina_actual + 1 ?><?= !empty($busqueda) ? '&buscar=' . urlencode($busqueda) : '' ?><?= $ver_inactivos ? '&ver=inactivos' : '' ?>">
                            Siguiente <i class="fas fa-chevron-right"></i>
                        </a>
                    </li>

                </ul>
            </nav>
        <?php endif; ?>

    </div>
</div>

<!-- ========================================
     MODAL PRODUCTO (sin cambios)
     ======================================== -->
<div class="modal fade" id="productoModal" tabindex="-1">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">

      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title">
          <i class="fas fa-box-open"></i> <span id="tituloModal">Agregar Producto</span>
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>

      <form action="guardar.php" method="POST">

        <div class="modal-body" style="max-height: 70vh; overflow-y: auto;">

          <input type="hidden" name="id_producto" id="id_producto">

          <!-- DATOS GENERALES -->
          <div class="row g-2">
            
            <div class="col-md-4">
              <label class="form-label small fw-bold">Nombre *</label>
              <input type="text" name="nombre" id="nombre" class="form-control form-control-sm" required>
            </div>

            <div class="col-md-4">
              <label class="form-label small fw-bold">Presentación *</label>
              <select name="id_presentacion" id="id_presentacion" class="form-select form-select-sm" required>
                <option value="">Seleccione</option>
                <?php
                mysqli_data_seek($presentaciones_resultado, 0);
                while ($pre = $presentaciones_resultado->fetch_assoc()):
                ?>
                  <option value="<?= $pre['id_presentacion']; ?>">
                    <?= htmlspecialchars($pre['nombre']); ?>
                  </option>
                <?php endwhile; ?>
              </select>
            </div>

            <div class="col-md-4">
              <label class="form-label small fw-bold">Proveedor</label>
              <select name="id_proveedor" id="id_proveedor" class="form-select form-select-sm">
                <option value="">Seleccione</option>
                <?php
                mysqli_data_seek($proveedores_resultado, 0);
                while ($prov = $proveedores_resultado->fetch_assoc()):
                ?>
                  <option value="<?= $prov['id_proveedor']; ?>">
                    <?= htmlspecialchars($prov['nombre_proveedor']); ?>
                  </option>
                <?php endwhile; ?>
              </select>
            </div>

            <div class="col-md-4">
              <label class="form-label small">Descripción</label>
              <input type="text" name="descripcion" id="descripcion" class="form-control form-control-sm">
            </div>

            <div class="col-md-4">
              <label class="form-label small">Laboratorio / Tipo</label>
              <input type="text" name="laboratorio" id="laboratorio" class="form-control form-control-sm">
            </div>

            <div class="col-md-4">
              <label class="form-label small">Principio Activo</label>
              <input type="text" name="principio_activo" id="principio_activo" class="form-control form-control-sm">
            </div>

            <!-- LOTE Y FECHA -->
            <div class="col-md-6">
              <label class="form-label small">Lote</label>
              <input type="text" name="lote" id="lote" class="form-control form-control-sm">
            </div>

            <div class="col-md-6">
              <label class="form-label small">Fecha de Vencimiento</label>
              <input type="date" name="fecha_vencimiento" id="fecha_vencimiento" class="form-control form-control-sm">
            </div>

            <div class="col-12"><hr class="my-2"></div>

            <!-- STOCK -->
            <div class="col-md-4">
              <label class="form-label small fw-bold">Stock Actual *</label>
              <input type="number" name="stock" id="stock" class="form-control form-control-sm" required>
            </div>

            <div class="col-md-4">
              <label class="form-label small">Stock Mínimo</label>
              <input type="number" name="stock_minimo" id="stock_minimo" class="form-control form-control-sm">
            </div>

            <div class="col-md-4">
              <label class="form-label small">Stock Máximo</label>
              <input type="number" name="stock_maximo" id="stock_maximo" class="form-control form-control-sm">
            </div>

            <!-- PRESENTACIONES -->
            <div class="col-md-6">
              <label class="form-label small">Unidades por Blíster</label>
              <input type="number" name="unidad_blister" id="blister" class="form-control form-control-sm">
            </div>

            <div class="col-md-6">
              <label class="form-label small">Unidades por Caja</label>
              <input type="number" name="unidad_caja" id="caja" class="form-control form-control-sm">
            </div>

            <div class="col-12"><hr class="my-2"></div>

            <!-- PRECIOS -->
            <div class="col-md-3">
              <label class="form-label small">Precio Compra</label>
              <input type="number" step="0.01" name="precio_compra" id="precio_compra" class="form-control form-control-sm">
            </div>

            <div class="col-md-3">
              <label class="form-label small">% Utilidad</label>
              <input type="number" name="utilidad" id="utilidad" value="30" class="form-control form-control-sm">
            </div>

            <div class="col-md-3">
              <label class="form-label small">Precio Unitario</label>
              <input type="number" step="0.01" name="precio_venta" id="precio_venta" class="form-control form-control-sm">
            </div>

            <div class="col-md-3 d-flex align-items-end">
              <button type="button" id="btn_calcular_precio" class="btn btn-success btn-sm w-100">
                <i class="fas fa-calculator"></i> Calcular
              </button>
            </div>

            <div class="col-md-6">
              <label class="form-label small">Precio Blíster</label>
              <input type="number" step="0.01" name="precio_blister" id="precio_blister" class="form-control form-control-sm">
            </div>

            <div class="col-md-6">
              <label class="form-label small">Precio Caja</label>
              <input type="number" step="0.01" name="precio_caja" id="precio_caja" class="form-control form-control-sm">
            </div>

          </div>

        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">
            <i class="fas fa-times"></i> Cerrar
          </button>
          <button type="submit" class="btn btn-primary btn-sm">
            <i class="fas fa-save"></i> Guardar
          </button>
        </div>

      </form>

    </div>
  </div>
</div>

<style>
/* Estilos adicionales para el modal optimizado */
#productoModal .form-label {
  margin-bottom: 0.25rem;
}

#productoModal .form-control-sm,
#productoModal .form-select-sm {
  font-size: 0.875rem;
}

#productoModal hr {
  opacity: 0.2;
}

#productoModal .modal-body {
  padding: 1rem 1.5rem;
}

/* Scroll más suave */
#productoModal .modal-body::-webkit-scrollbar {
  width: 8px;
}

#productoModal .modal-body::-webkit-scrollbar-track {
  background: #f1f1f1;
  border-radius: 10px;
}

#productoModal .modal-body::-webkit-scrollbar-thumb {
  background: #888;
  border-radius: 10px;
}

#productoModal .modal-body::-webkit-scrollbar-thumb:hover {
  background: #555;
}

/* Estilos para la paginación */
.pagination {
  margin-top: 1rem;
}

.pagination .page-link {
  color: #0d6efd;
}

.pagination .page-item.active .page-link {
  background-color: #0d6efd;
  border-color: #0d6efd;
}
</style>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>