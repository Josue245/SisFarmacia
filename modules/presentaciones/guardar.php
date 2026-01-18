<?php
require_once __DIR__ . '/../../config/database.php';

if (!isset($_SESSION['id_usuario'])) {
    redirigir('/mi_sistema/modules/auth/login.php');
}

if (!tienePermiso('presentaciones_crear_editar')) {
    $_SESSION['mensaje'] = 'No tienes permiso para esta acción';
    $_SESSION['mensaje_tipo'] = 'danger';
    redirigir('index.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $id_presentacion = $_POST['id_presentacion'] ?? null;
    $nombre = trim($_POST['nombre'] ?? '');

    if ($nombre === '') {
        $_SESSION['mensaje'] = 'El nombre de la presentación es obligatorio';
        $_SESSION['mensaje_tipo'] = 'danger';
        redirigir('index.php');
    }

    if (!empty($id_presentacion)) {
        // UPDATE
        $stmt = $conexion->prepare(
            "UPDATE presentaciones 
             SET nombre = ? 
             WHERE id_presentacion = ?"
        );
        $stmt->bind_param("si", $nombre, $id_presentacion);
    } else {
        // INSERT
        $stmt = $conexion->prepare(
            "INSERT INTO presentaciones (nombre, activo)
             VALUES (?, 1)"
        );
        $stmt->bind_param("s", $nombre);
    }

    if ($stmt->execute()) {
        $_SESSION['mensaje'] = 'Presentación guardada correctamente';
        $_SESSION['mensaje_tipo'] = 'success';
    } else {
        $_SESSION['mensaje'] = 'Error al guardar: ' . $stmt->error;
        $_SESSION['mensaje_tipo'] = 'danger';
    }

    $stmt->close();
    $conexion->close();
}

redirigir('index.php');
