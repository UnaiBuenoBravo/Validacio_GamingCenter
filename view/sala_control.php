
<?php

// Cargamos las validaciones y los datos
include_once '../script/validaciones_sala.php';

//sweetAlert
// valiLogin.php pone primer_login = true. Se pasa al <body data-primer-login> para que sweetalert.js
// enseñe el aviso de bienvenida solo una vez (después se borra con unset).
$primLog = !empty($_SESSION['primer_login']) ? "1" : "";
unset($_SESSION['primer_login']);

?>

<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Sala de control</title>
        <link rel="stylesheet" href="../css/css_control_style.css"> <!-- css de la sala de control -->
    </head>
    <body data-primer-login= "<?php echo $primLog; ?>">
        
        <!-- HEADER (común a todas las páginas) -->
        <?php $pagina_activa = 'sala'; include '../includes/header.php'; ?>

        <!-- CONTENIDO PRINCIPAL -->
        <main class="contenedor">

            <!-- TÍTULO -->
            <div class="titulo-pagina">
                <span class="directo">EN DIRECTO</span>
                <h1>Sala de control</h1>
            </div>

            <!-- ESTADÍSTICAS GENERALES -->
            <section class="estadisticas">
                <article class="estadistica">
                    <small>SALAS DEL CENTRO</small>
                    <strong><?= $total_salas ?></strong>
                </article>

                <article class="estadistica">
                    <small>MÓDULOS LIBRES</small>
                    <strong> <?= $modulos_libres ?> / <?= $total_modulos ?></strong>
                </article>

                <article class="estadistica">
                    <small>PUESTOS OCUPADOS</small>
                    <strong><?= $puestos_ocupados ?> / <?= $puestos_totales ?></strong>
                </article>

                <article class="estadistica">
                    <small>OCUPACIÓN TOTAL</small>
                    <strong class="porcentaje"> <?= $porcentaje ?>%</strong>
                </article>
            </section>

            <!-- FILTROS DE LAS SALAS -->
            <section class="zona-filtros">
                <div class="filtros">
                    <a href="sala_control.php?tipo=TODAS" class="<?= $filtro == 'TODAS' ? 'seleccionado' : '' ?>"> TODAS </a>

                    <a href="sala_control.php?tipo=PC" class="<?= $filtro == 'PC' ? 'seleccionado' : '' ?>"> PC STANDARD </a>

                    <a href="sala_control.php?tipo=SIM" class="<?= $filtro == 'SIM' ? 'seleccionado' : '' ?>"> SIMULADORES</a>

                    <a href="sala_control.php?tipo=VIP" class="<?= $filtro == 'VIP' ? 'seleccionado' : '' ?>"> VIP</a>
                </div>

                <!-- LEYENDA -->
                <div class="leyenda">
                    <span> <i class="color-libre"></i> Libre </span>

                    <span> <i class="color-ocupado"></i> Ocupado </span>

                    <span> <?= count($salas) ?> salas · Vista general </span>
                </div>
            </section>

            <!-- TARJETAS DE LAS SALAS -->
            <section class="salas">
                <?php foreach ($salas as $sala): ?>
                    <?php
                        // Cogemos el ID de la sala
                        $id_sala = $sala['ID_Sala'];

                        // Buscamos los módulos de esta sala
                        $modulos_sala = $modulos_por_sala[$id_sala] ?? [];
                        $cantidad_modulos = count($modulos_sala);
                        $capacidad_sala = 0;
                        $ocupados_sala = 0;

                        // Contamos los módulos libres y ocupados
                        // (la capacidad son los puestos reales que hay en cada módulo)
                        foreach ($modulos_sala as $modulo) {
                            $capacidad_sala += (int)$modulo['Puestos'];
                            if ($modulo['ocupado']) {
                                $ocupados_sala++;
                            }
                        }

                        $libres_sala = $cantidad_modulos - $ocupados_sala;

                        // Calculamos el porcentaje de ocupación.
                        $porcentaje_sala = 0;

                        if ($cantidad_modulos > 0) {
                            $porcentaje_sala = round( ($ocupados_sala / $cantidad_modulos) * 100);
                        }

                        // Mostramos el nombre del tipo de sala
                        if ($sala['Tipo'] == 'PC') {
                            $tipo_sala = 'PC STANDARD';

                        } elseif ($sala['Tipo'] == 'SIM') {
                            $tipo_sala = 'SIMULADORES';

                        } else {
                            $tipo_sala = 'VIP';
                        }
                    ?>

                    <!-- TODA LA SALAS ES UN ENLACE -->
                    <!-- El id de la sala viaja por la URL; detalles_sala.php lo guarda en sesión -->
                    <a href="../view/detalles_sala.php?id=<?= (int)$id_sala ?>" class="tarjeta-sala">

                        <div class="cabecera-sala">
                            <span class="tipo-sala"><?= limpiar($tipo_sala) ?></span>

                            <span class="numero-sala"><?= str_pad($id_sala, 2, '0', STR_PAD_LEFT) ?></span>
                        </div>

                        <!-- Imagen de la sala (la sube el administrador) -->
                        <?php if (!empty($sala['Imagen'])): ?>
                            <img class="imagen-sala" src="../<?= limpiar($sala['Imagen']) ?>" alt="<?= limpiar($sala['Nombre_Sala']) ?>">
                        <?php endif; ?>

                        <h2><?= limpiar(str_replace('_', ' ', $sala['Nombre_Sala'])) ?></h2>

                        <p class="informacion-sala">Capacidad total: <?= $capacidad_sala ?> puestos · <?= $cantidad_modulos ?> módulos</p>

                        <!-- UN RECTÁNGULO POR CADA MÓDULO -->
                        <div class="barra-modulos">
                            <?php foreach ($modulos_sala as $modulo): ?>
                                <?php if ($modulo['ocupado']): ?>
                                    <!-- Rosa cuando está ocupado -->
                                    <div
                                        class="modulo-barra ocupado"
                                        title="<?= limpiar($modulo['Nombre_Modulo']) ?> - Ocupado">
                                    </div>

                                <?php else: ?>
                                    <!-- Verde cuando está libre -->
                                    <div
                                        class="modulo-barra libre"
                                        title="<?= limpiar($modulo['Nombre_Modulo']) ?> - Libre">
                                    </div>

                                <?php endif; ?>

                            <?php endforeach; ?>
                        </div>

                        <!-- RESUMEN DE LA SALA -->
                        <div class="resumen-sala">

                            <span><?= $ocupados_sala ?> ocupados</span>

                            <span><?= $libres_sala ?> libres</span>

                            <span class="ver-sala"> Ver sala →</span>
                        </div>

                        <!-- BARRA DE OCUPACIÓN -->
                        <div class="progreso-sala">
                            <div class="progreso-fondo">
                                <div class="progreso-ocupado" style="width: <?= $porcentaje_sala ?>%;"></div>
                            </div>

                            <span><?= $porcentaje_sala ?>%</span>

                        </div>
                    </a>
                <?php endforeach; ?>
            </section>
        </main>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        <script src="../js/sweetalert.js"></script>
        <?php include '../includes/mensaje.php'; ?>
    </body>
</html>
