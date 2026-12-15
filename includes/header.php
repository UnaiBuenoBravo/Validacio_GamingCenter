<?php
// HEADER COMÚN
// Antes de incluirlo, cada página pone $pagina_activa = 'sala' | 'reservas' | 'historial' | 'usuarios' | 'salas' | 'modulos' | 'puestos'
$pagina_activa = $pagina_activa ?? '';
?>
<header class="header">
    <a href="../view/sala_control.php" class="logo"> <span>GAMING</span> CENTER </a>

    <nav class="navegacion">
        <a href="../view/sala_control.php" class="<?= $pagina_activa == 'sala' ? 'activo' : '' ?>">Sala de control</a>

        <?php if (tiene_rol($ROLES_OPERAR)): ?>
            <a href="../view/reservas.php" class="<?= $pagina_activa == 'reservas' ? 'activo' : '' ?>">Reservas</a>
        <?php endif; ?>

        <a href="../view/historial.php" class="<?= $pagina_activa == 'historial' ? 'activo' : '' ?>">Historial</a>

        <?php if (tiene_rol($ROLES_ASIGNAR)): ?>
            <a href="../view/admin_puestos.php" class="<?= $pagina_activa == 'puestos' ? 'activo' : '' ?>">Puestos</a>
        <?php endif; ?>

        <?php if (tiene_rol($ROLES_ADMIN)): ?>
            <a href="../view/admin_modulos.php" class="<?= $pagina_activa == 'modulos' ? 'activo' : '' ?>">Módulos</a>
            <a href="../view/admin_salas.php" class="<?= $pagina_activa == 'salas' ? 'activo' : '' ?>">Salas</a>
            <a href="../view/admin_usuarios.php" class="<?= $pagina_activa == 'usuarios' ? 'activo' : '' ?>">Usuarios</a>
        <?php endif; ?>
    </nav>

    <div class="usuario">
        <div class="datos-usuario">
            <small><?= limpiar(strtoupper($rol)) ?>:</small>
            <strong><?= limpiar($usuario['Nombre'] . ' ' . $usuario['Apellido']) ?></strong>
        </div>

        <!-- Botón para cerrar la sesión -->
        <a href="../script/logout.php" class="boton-salir">SALIR</a>
    </div>
</header>
