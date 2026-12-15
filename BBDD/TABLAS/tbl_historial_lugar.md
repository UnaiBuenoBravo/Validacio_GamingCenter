# tbl_historial_lugar

Registra los cambios realizados en los lugares de juego y conserva información de origen, destino y usuario responsable.

## Campos

| Campo | Tipo de dato | Descripción |
|---|---|---|
| `ID_Historial` | `INT UNSIGNED` | Clave primaria. Identificador único del evento histórico. |
| `ID_Lugar` | `INT UNSIGNED` | Identificador del lugar afectado; se conserva sin FK. |
| `Codigo_Lugar` | `VARCHAR(30)` | Código del lugar en el momento del evento. |
| `Evento` | `ENUM` | Acción registrada: `ALTA`, `ASIGNADO`, `MOVIDO`, `RETIRADO`, `AVERIADO` o `REPARADO`. |
| `ID_Modulo_Origen` | `INT UNSIGNED NULL` | Identificador del módulo del que procede el lugar, si existe. |
| `Modulo_Origen` | `VARCHAR(50) NULL` | Nombre del módulo de origen. |
| `ID_Modulo_Destino` | `INT UNSIGNED NULL` | Identificador del módulo al que se asigna el lugar, si existe. |
| `Modulo_Destino` | `VARCHAR(50) NULL` | Nombre del módulo de destino. |
| `ID_Usuario` | `INT UNSIGNED` | Identificador del usuario que realizó la acción; se conserva sin FK. |
| `Username_Usuario` | `VARCHAR(71)` | Nombre del usuario responsable en el momento del evento. |
| `Fecha` | `DATETIME` | Fecha y hora del evento; por defecto, el momento actual. |

## Claves y restricciones

- No contiene claves foráneas: conserva el historial aunque se eliminen lugares, módulos o usuarios.
