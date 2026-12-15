<?php
// MENSAJE DE LA ÚLTIMA OPERACIÓN
// Los controladores dejan el mensaje en la sesión; aquí se enseña una vez con SweetAlert y se borra.
// Se incluye DESPUÉS del <script> de SweetAlert.
// Patrón PRG (Post/Redirect/Get): el controlador guarda el mensaje en la sesión, redirige a la vista
// y aquí se lee y se borra (unset) para que al recargar la página no vuelva a salir.
$mensaje = $_SESSION['mensaje'] ?? '';
$tipo_mensaje = $_SESSION['tipo_mensaje'] ?? '';
unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']);
?>
<?php if ($mensaje !== ''): ?>
<script>
    Swal.fire({
        icon: <?= json_encode($tipo_mensaje === 'exito' ? 'success' : 'error') ?>,
        // json_encode pone el texto entre comillas y escapa las que lleve dentro, así no se rompe el JavaScript.
        title: <?= json_encode($mensaje) ?>,
        toast: true,
        position: "top-end",
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true
    });
</script>
<?php endif; ?>
