# tbl_modulo

Contiene los módulos de juego del centro. Cada módulo pertenece a una sala y tiene asignada una capacidad.

## Campos

| Campo | Tipo de dato | Descripción |
|---|---|---|
| `ID_Modulo` | `INT UNSIGNED` | Clave primaria. Identificador único del módulo. |
| `Nombre_Modulo` | `VARCHAR(50)` | Nombre único del módulo. |
| `ID_Sala` | `INT UNSIGNED` | Sala a la que pertenece el módulo. |
| `ID_Capacitat` | `INT UNSIGNED` | Capacidad máxima asignada al módulo. |

## Claves y restricciones

- FK `ID_Sala` → `tbl_sala(ID_Sala)`.
- FK `ID_Capacitat` → `tbl_modulo_capacitat(ID_Capacitat)`.
- Es referenciada por `tbl_lugar_juego` y `tbl_reserva`.
