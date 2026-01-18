<?php
require_once __DIR__ . '/../../config/database.php';
if (!isset($_SESSION['id_usuario']) || !tienePermiso('presentaciones_cambiar_estado')) {
    redirigir('/mi_sistema/index.php');
}

if (isset($_GET['id']) && isset($_GET['estado'])) {
    $id_presentacion = (int)$_GET['id'];
    $estado = (int)$_GET['estado']; // 0 para inactivo, 1 para activo

    $stmt = $conexion->prepare("UPDATE presentaciones SET activo = ? WHERE id_presentacion = ?");
    $stmt->bind_param("ii", $estado, $id_presentacion);
    $stmt->execute();
    $stmt->close();
}
redirigir('index.php');