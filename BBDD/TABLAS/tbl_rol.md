# tbl_rol

Almacena los roles disponibles en la aplicación. Cada rol puede estar asociado a diferentes usuarios.

## Campos

| Campo | Tipo de dato | Descripción |
|---|---|---|
| `ID_Rol` | `INT UNSIGNED` | Clave primaria. Identificador único del rol; se genera automáticamente. |
| `Nombre_Rol` | `VARCHAR(30)` | Nombre del rol. Es obligatorio y no puede repetirse. |

## Claves y restricciones

- No contiene claves foráneas. `ID_Rol` es referenciado por `tbl_usuario`.
