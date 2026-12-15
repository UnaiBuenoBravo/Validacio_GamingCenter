# tbl_reserva

Almacena las reservas de los clientes para utilizar un módulo en una fecha y franja horaria determinadas.

## Campos

| Campo | Tipo de dato | Descripción |
|---|---|---|
| `ID_Reserva` | `INT UNSIGNED` | Clave primaria. Identificador único de la reserva. |
| `ID_Modulo` | `INT UNSIGNED` | Módulo que se reserva. |
| `ID_Gamemaster` | `INT UNSIGNED NULL` | Identificador del usuario que gestionó la reserva. No tiene FK. |
| `Username_Gamemaster` | `VARCHAR(71)` | Nombre de usuario conservado como texto para identificar quién gestionó la reserva. |
| `Nombre_Cliente` | `VARCHAR(50)` | Nombre del cliente asociado a la reserva. |
| `Cantidad_Personas` | `TINYINT UNSIGNED` | Número de personas de la reserva. |
| `Fecha` | `DATE` | Día de la reserva. |
| `Hora_Ini` | `TIME` | Hora de inicio. |
| `Hora_Fin` | `TIME` | Hora de finalización. |
| `Estado` | `ENUM` | Estado de la reserva: `Activa` o `Cancelada`. Por defecto, `Activa`. |
| `Fecha_Creacion` | `DATETIME` | Fecha y hora de creación; por defecto, la fecha y hora actuales. |

## Claves y restricciones

- FK `ID_Modulo` → `tbl_modulo(ID_Modulo)`.
- `ID_Gamemaster` no es FK intencionadamente: la reserva conserva el username aunque se elimine el usuario.
- Restricción `CHECK`: `Hora_Ini` debe ser anterior a `Hora_Fin`.
- Índice `idx_reserva_busqueda` sobre (`ID_Modulo`, `Fecha`, `Estado`) para facilitar las búsquedas de reservas.
