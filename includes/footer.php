</main>

<footer class="bg-dark text-white text-center p-3 mt-4">
    <p>&copy; <?php echo date('Y'); ?> - Sistema de Gestión - Todos los derechos reservados.</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script src="/mi_sistema/assets/js/scripts.js"></script>
<script src="/mi_sistema/assets/js/productos.js"></script>

<!-- ========================================
     AUTO-CIERRE DE MENSAJES FLASH (5 segundos)
     ======================================== -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-cerrar alertas después de 5 segundos
    const alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alert);
            bsAlert.close();
        }, 5000); // 5000 ms = 5 segundos
    });
});
</script>

</body>
</html>