<?php
// Carga la configuración y la base de datos.
require_once __DIR__ . '/../config/database.php';

// Asegurarnos de que la sesión esté iniciada
if (session_status() == PHP_SESSION_NONE) { session_start(); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Gestión</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="/mi_sistema/assets/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <style>
        :root {
            --sidebar-width: 260px;
            --sidebar-bg: #1e293b;
            --sidebar-hover: #334155;
            --sidebar-active: #3b82f6;
            --topbar-height: 60px;
        }

        body {
            margin: 0;
            padding: 0;
            background: #f5f6f8;
        }

        /* SIDEBAR */
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--sidebar-bg);
            color: #fff;
            overflow-y: auto;
            z-index: 1000;
            transition: all 0.3s ease;
        }

        .sidebar::-webkit-scrollbar {
            width: 6px;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.2);
            border-radius: 3px;
        }

        .sidebar-brand {
            padding: 20px;
            font-size: 1.3rem;
            font-weight: 700;
            color: #fff;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 10px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .sidebar-brand i {
            font-size: 1.5rem;
            color: #3b82f6;
        }

        .sidebar-section {
            padding: 20px 15px 10px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #94a3b8;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .sidebar-menu li {
            margin: 0;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 20px;
            color: #cbd5e1;
            text-decoration: none;
            transition: all 0.2s ease;
            position: relative;
        }

        .sidebar-menu a i {
            font-size: 1.1rem;
            width: 20px;
            text-align: center;
        }

        .sidebar-menu a:hover {
            background: var(--sidebar-hover);
            color: #fff;
        }

        .sidebar-menu a.active {
            background: var(--sidebar-active);
            color: #fff;
        }

        .sidebar-menu a.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 4px;
            background: #fff;
        }

        /* DROPDOWN EN SIDEBAR */
        .sidebar-dropdown {
            position: relative;
        }

        .sidebar-dropdown-toggle {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 20px;
            color: #cbd5e1;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .sidebar-dropdown-toggle:hover {
            background: var(--sidebar-hover);
            color: #fff;
        }

        .sidebar-dropdown-toggle .dropdown-arrow {
            transition: transform 0.2s ease;
        }

        .sidebar-dropdown.show .dropdown-arrow {
            transform: rotate(180deg);
        }

        .sidebar-submenu {
            list-style: none;
            padding: 0;
            margin: 0;
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            background: rgba(0,0,0,0.2);
        }

        .sidebar-dropdown.show .sidebar-submenu {
            max-height: 200px;
        }

        .sidebar-submenu a {
            padding-left: 52px;
            font-size: 0.9rem;
        }

        /* TOPBAR */
        .topbar {
            position: fixed;
            top: 0;
            left: var(--sidebar-width);
            right: 0;
            height: var(--topbar-height);
            background: #fff;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 30px;
            z-index: 999;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
        }

        .topbar-toggle {
            background: none;
            border: none;
            font-size: 1.3rem;
            color: #64748b;
            cursor: pointer;
            display: none;
        }

        .topbar-user {
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            position: relative;
        }

        .topbar-user img,
        .topbar-user .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #3b82f6;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-weight: 600;
        }

        .topbar-user-info {
            display: flex;
            flex-direction: column;
            align-items: flex-end;
        }

        .topbar-user-name {
            font-weight: 600;
            color: #1e293b;
            font-size: 0.9rem;
        }

        .topbar-user-role {
            font-size: 0.75rem;
            color: #64748b;
            text-transform: uppercase;
        }

        .user-dropdown {
            position: absolute;
            top: 50px;
            right: 0;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            min-width: 200px;
            display: none;
            z-index: 1001;
        }

        .user-dropdown.show {
            display: block;
        }

        .user-dropdown a {
            display: block;
            padding: 10px 16px;
            color: #64748b;
            text-decoration: none;
            transition: all 0.2s;
        }

        .user-dropdown a:hover {
            background: #f8fafc;
            color: #1e293b;
        }

        .user-dropdown hr {
            margin: 5px 0;
            border-color: #e5e7eb;
        }

        /* MAIN CONTENT */
        .main-content {
            margin-left: var(--sidebar-width);
            margin-top: var(--topbar-height);
            padding: 30px;
            min-height: calc(100vh - var(--topbar-height));
        }

        /* RESPONSIVE */
        @media (max-width: 992px) {
            .sidebar {
                left: calc(-1 * var(--sidebar-width));
            }

            .sidebar.show {
                left: 0;
            }

            .topbar {
                left: 0;
            }

            .topbar-toggle {
                display: block;
            }

            .main-content {
                margin-left: 0;
            }

            .sidebar-overlay {
                display: none;
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(0,0,0,0.5);
                z-index: 999;
            }

            .sidebar-overlay.show {
                display: block;
            }
        }
    </style>
</head>
<body>

<?php if (isset($_SESSION['id_usuario'])): ?>
<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
    <a href="/mi_sistema/index.php" class="sidebar-brand">
        <i class="fas fa-pills"></i>
        <span><?php echo getConfig('nombre_tienda') ?? 'SisFarma'; ?></span>
    </a>

    <div class="sidebar-section">Principal</div>
    <ul class="sidebar-menu">
        <?php if (tienePermiso('dashboard_ver')): ?>
        <li>
            <a href="/mi_sistema/index.php" class="<?= basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : '' ?>">
                <i class="fas fa-tachometer-alt"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if (tienePermiso('ventas_crear') || tienePermiso('ventas_ver_listado')): ?>
        <li class="sidebar-dropdown">
            <div class="sidebar-dropdown-toggle" onclick="toggleDropdown(this)">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <i class="fas fa-cash-register"></i>
                    <span>Ventas</span>
                </div>
                <i class="fas fa-chevron-down dropdown-arrow" style="font-size: 0.8rem;"></i>
            </div>
            <ul class="sidebar-submenu">
                <?php if (tienePermiso('ventas_crear')): ?>
                <li><a href="/mi_sistema/modules/ventas/index.php">Punto de Venta (POS)</a></li>
                <?php endif; ?>
                <?php if (tienePermiso('ventas_ver_listado')): ?>
                <li><a href="/mi_sistema/modules/ventas/listado_ventas.php">Historial de Ventas</a></li>
                <?php endif; ?>
            </ul>
        </li>
        <?php endif; ?>

        <?php if (tienePermiso('productos_ver_lista')): ?>
        <li>
            <a href="/mi_sistema/modules/productos/index.php">
                <i class="fas fa-box-open"></i>
                <span>Inventario</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if (tienePermiso('presentaciones_ver_lista')): ?>
        <li>
            <a href="/mi_sistema/modules/presentaciones/index.php">
                <i class="fas fa-tags"></i>
                <span>Presentaciones</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if (tienePermiso('compras_ver_lista')): ?>
        <li>
            <a href="/mi_sistema/modules/compras/index.php">
                <i class="fas fa-truck"></i>
                <span>Compras</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if (tienePermiso('proveedores_ver_lista')): ?>
        <li>
            <a href="/mi_sistema/modules/proveedores/index.php">
                <i class="fas fa-truck-loading"></i>
                <span>Proveedores</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if (tienePermiso('clientes_ver_lista')): ?>
        <li>
            <a href="/mi_sistema/modules/clientes/index.php">
                <i class="fas fa-users"></i>
                <span>Clientes</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if (tienePermiso('caja_gestionar')): ?>
        <li>
            <a href="/mi_sistema/modules/caja/index.php">
                <i class="fas fa-calculator"></i>
                <span>Caja</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if (tienePermiso('reportes_ver_ventas') || tienePermiso('reportes_ver_inventario')): ?>
        <li>
            <a href="/mi_sistema/modules/reportes/index.php">
                <i class="fas fa-chart-line"></i>
                <span>Reportes</span>
            </a>
        </li>
        <?php endif; ?>
    </ul>

    <?php if (tienePermiso('usuarios_ver_lista')): ?>
    <div class="sidebar-section">Administración</div>
    <ul class="sidebar-menu">
        <li>
            <a href="/mi_sistema/modules/usuarios/index.php">
                <i class="fas fa-users-cog"></i>
                <span>Usuarios</span>
            </a>
        </li>
    </ul>
    <?php endif; ?>
</div>

<!-- OVERLAY PARA MOBILE -->
<div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div>

<!-- TOPBAR -->
<div class="topbar">
    <button class="topbar-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <div></div>

    <div class="topbar-user" onclick="toggleUserMenu()">
        <div class="topbar-user-info">
            <div class="topbar-user-name"><?php echo htmlspecialchars($_SESSION['nombre_usuario'] ?? 'Usuario'); ?></div>
            <div class="topbar-user-role">Administrador</div>
        </div>
        <div class="user-avatar">
            <i class="fas fa-user"></i>
        </div>
        
        <div class="user-dropdown" id="userDropdown">
            <a href="/mi_sistema/modules/perfil/index.php">
                <i class="fas fa-user me-2"></i> Mi Perfil
            </a>
            <hr>
            <a href="/mi_sistema/modules/auth/logout.php">
                <i class="fas fa-sign-out-alt me-2"></i> Cerrar Sesión
            </a>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- MAIN CONTENT -->
<main class="main-content">
    <!-- MENSAJES FLASH -->
    <?php if (isset($_SESSION['mensaje']) && !empty($_SESSION['mensaje'])): ?>
        <div class="alert alert-<?= htmlspecialchars($_SESSION['mensaje_tipo'] ?? 'info') ?> alert-dismissible fade show shadow-sm" role="alert">
            <strong>
                <?php if ($_SESSION['mensaje_tipo'] === 'success'): ?>
                    <i class="fas fa-check-circle"></i>
                <?php elseif ($_SESSION['mensaje_tipo'] === 'danger'): ?>
                    <i class="fas fa-exclamation-circle"></i>
                <?php elseif ($_SESSION['mensaje_tipo'] === 'warning'): ?>
                    <i class="fas fa-exclamation-triangle"></i>
                <?php else: ?>
                    <i class="fas fa-info-circle"></i>
                <?php endif; ?>
            </strong>
            <?= $_SESSION['mensaje'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php
        unset($_SESSION['mensaje']);
        unset($_SESSION['mensaje_tipo']);
        ?>
    <?php endif; ?>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    sidebar.classList.toggle('show');
    overlay.classList.toggle('show');
}

function toggleUserMenu() {
    const dropdown = document.getElementById('userDropdown');
    dropdown.classList.toggle('show');
}

function toggleDropdown(element) {
    const parent = element.parentElement;
    parent.classList.toggle('show');
}

// Cerrar dropdown de usuario al hacer click fuera
document.addEventListener('click', function(event) {
    const userMenu = document.querySelector('.topbar-user');
    const dropdown = document.getElementById('userDropdown');
    
    if (dropdown && !userMenu.contains(event.target)) {
        dropdown.classList.remove('show');
    }
});
</script>