<?php
require_once __DIR__ . '/../../config/database.php';

if (isset($_SESSION['id_usuario'])) {
    redirigir('/mi_sistema/index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = 'Por favor, completa ambos campos.';
    } else {
        $stmt = $conexion->prepare("
            SELECT id_usuario, nombre_completo, password, id_rol, moneda
            FROM usuarios
            WHERE username = ? AND activo = 1
        ");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($resultado->num_rows === 1) {
            $usuario = $resultado->fetch_assoc();

            if (password_verify($password, $usuario['password'])) {
                $_SESSION['id_usuario'] = $usuario['id_usuario'];
                $_SESSION['nombre_usuario'] = $usuario['nombre_completo'];
                $_SESSION['id_rol'] = $usuario['id_rol'];
                $_SESSION['moneda_usuario'] = $usuario['moneda'];

                $stmt_permisos = $conexion->prepare("
                    SELECT p.nombre_permiso
                    FROM rol_permiso rp
                    JOIN permisos p ON rp.id_permiso = p.id_permiso
                    WHERE rp.id_rol = ?
                ");
                $stmt_permisos->bind_param("i", $usuario['id_rol']);
                $stmt_permisos->execute();
                $res_perm = $stmt_permisos->get_result();

                $permisos = [];
                while ($fila = $res_perm->fetch_assoc()) {
                    $permisos[] = $fila['nombre_permiso'];
                }
                $_SESSION['permisos'] = $permisos;

                redirigir('/mi_sistema/index.php');
            } else {
                $error = 'Usuario o contraseña incorrectos.';
            }
        } else {
            $error = 'Usuario o contraseña incorrectos.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>DANYFARMA | Iniciar Sesión</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #0f9b8e, #1dd1a1);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', sans-serif;
        }

        .login-card {
            width: 100%;
            max-width: 420px;
            border-radius: 16px;
            border: none;
            overflow: hidden;
        }

        .login-header {
            background: #0f766e;
            color: white;
            text-align: center;
            padding: 30px 20px;
        }

        .login-header i {
            font-size: 3rem;
        }

        .login-header h2 {
            margin-top: 10px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .login-body {
            padding: 30px;
            background: #ffffff;
        }

        .form-control {
            border-radius: 10px;
            padding-left: 40px;
        }

        .input-icon {
            position: absolute;
            top: 50%;
            left: 14px;
            transform: translateY(-50%);
            color: #0f766e;
        }

        .btn-login {
            background: #0f766e;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            padding: 12px;
        }

        .btn-login:hover {
            background: #115e59;
        }

        .alert {
            border-radius: 10px;
            font-size: 0.95rem;
        }

        .footer-text {
            text-align: center;
            font-size: 0.85rem;
            color: #6c757d;
            margin-top: 15px;
        }
    </style>
</head>

<body>

<div class="card login-card shadow-lg">
    <div class="login-header">
        <i class="bi bi-capsule"></i>
        <h2>SISFARMA</h2>
        <p class="mb-0">Sistema de Gestión Farmacéutica</p>
    </div>

    <div class="login-body">
        <?php if ($error): ?>
            <div class="alert alert-danger text-center">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <div class="mb-3 position-relative">
                <i class="bi bi-person-fill input-icon"></i>
                <input type="text" name="username" class="form-control" placeholder="Usuario" required>
            </div>

            <div class="mb-4 position-relative">
                <i class="bi bi-lock-fill input-icon"></i>
                <input type="password" name="password" class="form-control" placeholder="Contraseña" required>
            </div>

            <div class="d-grid">
                <button type="submit" class="btn btn-login text-white">
                    <i class="bi bi-box-arrow-in-right"></i> Ingresar
                </button>
            </div>
        </form>

        <div class="footer-text">
            © <?php echo date('Y'); ?> SISFARMA
        </div>
    </div>
</div>

</body>
</html>
