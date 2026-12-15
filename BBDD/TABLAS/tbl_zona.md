# tbl_zona

Define las zonas o áreas en las que se divide el centro gaming. Cada zona puede contener varias salas.

## Campos

| Campo | Tipo de dato | Descripción |
|---|---|---|
| `ID_Zona` | `INT UNSIGNED` | Clave primaria. Identificador único de la zona. |
| `Nombre_Zona` | `VARCHAR(50)` | Nombre de la zona; es obligatorio y único. |

## Claves y restricciones

- No contiene claves foráneas. Es referenciada por `tbl_sala`.
