# tbl_ocupacion

Registra las ocupaciones de los módulos, tanto las que están en curso como las que ya han finalizado. También conserva una copia de los nombres asociados al registro.

## Campos

| Campo | Tipo de dato | Descripción |
|---|---|---|
| `ID_Ocupacion` | `INT UNSIGNED` | Clave primaria. Identificador único de la ocupación. |
| `ID_Modulo` | `INT UNSIGNED` | Identificador del módulo ocupado; se conserva como dato histórico, sin FK. |
| `Nombre_Modulo` | `VARCHAR(50)` | Nombre del módulo en el momento de la ocupación. |
| `ID_Gamemaster` | `INT UNSIGNED` | Identificador del usuario responsable, conservado sin FK. |
| `Username_Gamemaster` | `VARCHAR(71)` | Nombre de usuario del responsable en el momento del registro. |
| `ID_Reserva` | `INT UNSIGNED NULL` | Reserva de la que procede la ocupación, si corresponde. No tiene FK. |
| `Nombre_Cliente` | `VARCHAR(50)` | Nombre del cliente asociado. |
| `Cantidad_Personas` | `TINYINT UNSIGNED` | Número de personas de la ocupación. |
| `Fecha_Ini` | `DATETIME` | Fecha y hora de inicio; por defecto, el momento actual. |
| `Fecha_Fin` | `DATETIME NULL` | Fecha y hora de finalización. `NULL` indica que la ocupación sigue abierta. |

## Claves y restricciones

- No contiene claves foráneas: es una tabla histórica independiente.
- Índice `idx_ocup_abierta` sobre (`ID_Modulo`, `Fecha_Fin`) para localizar ocupaciones abiertas de un módulo.
