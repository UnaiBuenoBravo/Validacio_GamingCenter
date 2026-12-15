# Gaming_Center2

Aplicación web (PHP + PDO + MySQL) para gestionar un centro gaming: salas, módulos, puestos, ocupaciones y reservas.

## Puesta en marcha (WAMP)

1. Importar `BBDD/code.sql` (crea la base de datos `Gaming_Center_2`).
2. Importar `BBDD/inserts.sql` (datos de prueba).
3. Abrir `http://localhost/.../Gaming_Center2/` → redirige al login.

## Roles y qué puede hacer cada uno

| Rol | Sala de control | Ocupar / liberar | Reservas | Historial | Puestos (mover, averías) | CRUD usuarios, salas, módulos y puestos |
|---|---|---|---|---|---|---|
| Administrador | ✔ | ✔ | ✔ | ✔ | ✔ | ✔ |
| Gerente | ✔ | ✔ | ✔ | ✔ | | |
| Gamemaster | ✔ | ✔ | ✔ | ✔ | ✔ (no repara) | |
| Mantenimiento | ✔ | | | ✔ | ✔ | |

## Estructura

```
includes/      conexion.php, sesion.php (usuario conectado y roles), header.php (menú común),
               mensaje.php (SweetAlert con el resultado de la última acción), funciones.php
view/          páginas: login, sala_control, detalles_sala, reservas, historial,
               admin_usuarios, admin_salas, admin_modulos, admin_puestos
controladores/ acciones: ocupar, liberar, reservas, mover_puesto,
               crud_usuarios, crud_salas, crud_modulos, crud_puestos
script/        valiLogin, logout, validaciones_sala
js/            ocupar, liberar, puestos (SweetAlert de puestos), confirmar (SweetAlert de UPDATE y DELETE)
css/           estilos (admin.css para las páginas de gestión)
img/salas/     imágenes que sube el administrador para cada sala
```

## Reglas importantes

- El **administrador** puede liberar cualquier módulo ocupado y gestionar todas las reservas (editar, cancelar y eliminar). Un gamemaster solo libera los grupos que ha ocupado él.
- Todos los módulos tienen capacidad para **5 puestos como máximo**. Cada uno tiene los que necesita y se pueden añadir o quitar del almacén cuando haga falta.
- En el almacén (inventario) hay **15 PC operativos** guardados para ponerlos donde se necesiten.
- Los usuarios **no se deshabilitan, se eliminan** (DELETE). El historial guarda el Username, así que no se pierde.
- Todos los cambios (UPDATE) se confirman con SweetAlert antes de guardarse.
- Los listados de gestión se filtran por varios campos a la vez (se suman con AND).
- Una **reserva** bloquea un módulo un día y una franja horaria. Se comprueba que no se solape con otra, que no sea en el pasado y que haya puestos suficientes. Mientras dura, el módulo se ve **OCUPADO**.
- Los **puestos no se crean de la nada**: un módulo solo puede tener puestos que existan en el inventario y del mismo tipo (PC, SIM, VIP), sin pasar de su capacidad.
- El **gamemaster** gestiona los puestos como el administrador: los pone desde el inventario (filtro "Disponibles", botón "+" en la sala o ASIGNAR en *Puestos*), los mueve entre módulos, los retira al inventario y los envía a mantenimiento (averiado). **Reparar** queda para mantenimiento y el administrador. El gerente solo puede añadir puestos del inventario.
- Un puesto **averiado** sale de producción (vuelve al inventario como Averiado). Cuando se repara queda Operativo en el inventario y se puede poner en cualquier módulo.
- Cada movimiento de un puesto se guarda en `tbl_historial_lugar`, y cada login/logout en `tbl_log`.
