# tbl_usuario

Contiene las cuentas de los usuarios que gestionan el Gaming Center y permite asociar cada cuenta con un rol.

## Campos

| Campo | Tipo de dato | Descripción |
|---|---|---|
| `ID_Usuario` | `INT UNSIGNED` | Clave primaria. Identificador único del usuario. |
| `Username` | `VARCHAR(71)` | Nombre de usuario único, con formato previsto `Nombre.Apellido`. |
| `Nombre` | `VARCHAR(30)` | Nombre del usuario. |
| `Apellido` | `VARCHAR(40)` | Apellidos del usuario. |
| `Pass_Hash` | `VARCHAR(255)` | Hash de la contraseña del usuario. |
| `ID_Rol` | `INT UNSIGNED` | Rol asignado al usuario. |

## Claves y restricciones

- FK `ID_Rol` → `tbl_rol(ID_Rol)`.
