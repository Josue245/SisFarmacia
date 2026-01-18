<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/header.php';

if (!isset($_SESSION['id_usuario'])) {
    redirigir('/mi_sistema/modules/auth/login.php');
}

if (!tienePermiso('presentaciones_ver_lista')) {
    echo "<div class='alert alert-danger'>No tienes permiso para acceder a esta sección.</div>";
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
$registros_por_pagina = 15;
$pagina_actual = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$offset = ($pagina_actual - 1) * $registros_por_pagina;

// ========================================
// CONTAR TOTAL DE REGISTROS
// ========================================
$sql_count = "SELECT COUNT(*) as total FROM presentaciones WHERE activo = ?";
$params_count = [$filtro_activo];
$types_count = "i";

if (!empty($busqueda)) {
    $sql_count .= " AND nombre LIKE ?";
    $busqueda_param = "%{$busqueda}%";
    $params_count[] = $busqueda_param;
    $types_count .= "s";
}

$stmt_count = $conexion->prepare($sql_count);
$stmt_count->bind_param($types_count, ...$params_count);
$stmt_count->execute();
$total_registros = $stmt_count->get_result()->fetch_assoc()['total'];
$total_paginas = ceil($total_registros / $registros_por_pagina);

// ========================================
// CONSULTA CON PAGINACIÓN
// ========================================
$sql = "SELECT * FROM presentaciones WHERE activo = ?";
$params = [$filtro_activo];
$types = "i";

if (!empty($busqueda)) {
    $sql .= " AND nombre LIKE ?";
    $busqueda_param = "%{$busqueda}%";
    $params[] = $busqueda_param;
    $types .= "s";
}

$sql .= " ORDER BY nombre ASC LIMIT ? OFFSET ?";
$params = array_merge($params, [$registros_por_pagina, $offset]);
$types .= "ii";

$stmt = $conexion->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$resultado = $stmt->get_result();
?>

<div class="container-fluid">

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h4 class="m-0">
                <i class="fas fa-tags"></i> Gestión de Presentaciones
            </h4>

            <div>
                <?php if ($ver_inactivos): ?>
                    <a href="index.php" class="btn btn-info btn-sm">Ver Activos</a>
                <?php else: ?>
                    <a href="index.php?ver=inactivos" class="btn btn-secondary btn-sm">Ver Inactivos</a>
                <?php endif; ?>

                <?php if (tienePermiso('presentaciones_crear_editar')): ?>
                    <button type="button"
                            class="btn btn-primary btn-sm"
                            data-bs-toggle="modal"
                            data-bs-target="#presentacionModal"
                            id="btnNueva">
                        <i class="fas fa-plus"></i> Agregar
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
                               placeholder="Buscar presentación por nombre..."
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
                        de <?= $total_registros ?> presentaciones
                    </small>
                </div>
            </div>

            <!-- ========================================
                 TABLA
                 ======================================== -->
            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>Nombre</th>
                            <th>Estado</th>
                            <th width="140">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($resultado->num_rows > 0): ?>
                            <?php while ($pres = $resultado->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($pres['nombre']); ?></td>
                                    <td>
                                        <?= $pres['activo']
                                            ? '<span class="badge bg-success">Activo</span>'
                                            : '<span class="badge bg-danger">Inactivo</span>'; ?>
                                    </td>
                                    <td class="text-nowrap">

                                        <?php if (tienePermiso('presentaciones_crear_editar')): ?>
                                            <button type="button"
                                                    class="btn btn-warning btn-sm btnEditar"
                                                    data-id="<?= $pres['id_presentacion']; ?>"
                                                    data-nombre="<?= htmlspecialchars($pres['nombre']); ?>"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#presentacionModal">
                                                <i class="fas fa-edit"></i>
                                            </button>
                                        <?php endif; ?>

                                        <?php if (tienePermiso('presentaciones_cambiar_estado')): ?>
                                            <?php if ($pres['activo']): ?>
                                                <a href="cambiar_estado.php?id=<?= $pres['id_presentacion']; ?>&estado=0"
                                                   class="btn btn-danger btn-sm"
                                                   title="Desactivar"
                                                   onclick="return confirm('¿Desactivar esta presentación?')">
                                                    <i class="fas fa-ban"></i>
                                                </a>
                                            <?php else: ?>
                                                <a href="cambiar_estado.php?id=<?= $pres['id_presentacion']; ?>&estado=1"
                                                   class="btn btn-success btn-sm"
                                                   title="Activar"
                                                   onclick="return confirm('¿Activar esta presentación?')">
                                                    <i class="fas fa-check"></i>
                                                </a>
                                            <?php endif; ?>
                                        <?php endif; ?>

                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">
                                    <?php if (!empty($busqueda)): ?>
                                        <i class="fas fa-search fa-2x mb-2"></i><br>
                                        No se encontraron presentaciones con "<strong><?= htmlspecialchars($busqueda) ?></strong>"
                                    <?php else: ?>
                                        <i class="fas fa-tags fa-2x mb-2"></i><br>
                                        No hay presentaciones <?= $ver_inactivos ? 'inactivas' : 'activas'; ?>.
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
                <nav aria-label="Paginación de presentaciones">
                    <ul class="pagination pagination-sm justify-content-center mb-0">
                        
                        <!-- Botón Anterior -->
                        <li class="page-item <?= $pagina_actual <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="?pagina=<?= $pagina_actual - 1 ?><?= !empty($busqueda) ? '&buscar=' . urlencode($busqueda) : '' ?><?= $ver_inactivos ? '&ver=inactivos' : '' ?>">
                                <i class="fas fa-chevron-left"></i> Anterior
                            </a>
                        </li>

                        <!-- Números de página -->
                        <?php
                        $rango = 2;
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
</div>

<!-- ========================================
     MODAL
     ======================================== -->
<div class="modal fade" id="presentacionModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="guardar.php" method="POST">

        <div class="modal-header">
          <h5 class="modal-title" id="modalTitulo">Agregar Presentación</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>

        <div class="modal-body">
            <input type="hidden" name="id_presentacion" id="id_presentacion">

            <div class="mb-3">
                <label class="form-label">Nombre</label>
                <input type="text"
                       class="form-control"
                       name="nombre"
                       id="nombre_presentacion"
                       required>
            </div>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
              Cancelar
          </button>
          <button type="submit" class="btn btn-primary">
              Guardar
          </button>
        </div>

      </form>
    </div>
  </div>
</div>

<!-- ========================================
     JAVASCRIPT
     ======================================== -->
<script>
document.addEventListener('DOMContentLoaded', () => {

    const modal = document.getElementById('presentacionModal');
    const modalTitulo = document.getElementById('modalTitulo');
    const idInput = document.getElementById('id_presentacion');
    const nombreInput = document.getElementById('nombre_presentacion');

    // BOTÓN NUEVO
    document.getElementById('btnNueva')?.addEventListener('click', () => {
        modalTitulo.innerText = 'Agregar Presentación';
        idInput.value = '';
        nombreInput.value = '';
    });

    // BOTONES EDITAR
    document.querySelectorAll('.btnEditar').forEach(btn => {
        btn.addEventListener('click', () => {
            modalTitulo.innerText = 'Editar Presentación';
            idInput.value = btn.dataset.id;
            nombreInput.value = btn.dataset.nombre;
        });
    });

    // LIMPIAR AL CERRAR MODAL
    modal.addEventListener('hidden.bs.modal', () => {
        modalTitulo.innerText = 'Agregar Presentación';
        idInput.value = '';
        nombreInput.value = '';
    });

});
</script>

<style>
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