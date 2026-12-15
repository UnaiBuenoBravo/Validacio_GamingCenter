# tbl_tipo_sala

Guarda las categorías de sala disponibles para clasificar los distintos espacios del centro.

## Campos

| Campo | Tipo de dato | Descripción |
|---|---|---|
| `ID_Tipo_Sala` | `INT UNSIGNED` | Clave primaria. Identificador del tipo de sala. |
| `Tipo` | `VARCHAR(30)` | Nombre o categoría del tipo de sala; no se puede repetir. |

## Claves y restricciones

- No contiene claves foráneas. Es referenciada por `tbl_sala`.
