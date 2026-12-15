# tbl_log

Guarda los registros de inicio y cierre de sesión de los usuarios, incluyendo la duración y la fecha del evento.

## Campos

| Campo | Tipo de dato | Descripción |
|---|---|---|
| `ID_Log` | `INT UNSIGNED` | Clave primaria. Identificador único del registro. |
| `ID_Usuario` | `INT UNSIGNED` | Identificador del usuario al que corresponde el evento; se conserva sin FK. |
| `Username` | `VARCHAR(71)` | Nombre de usuario guardado en el momento del registro. |
| `Accion` | `ENUM` | Tipo de evento: `LOGIN` o `LOGOUT`. |
| `Duracion` | `INT` | Duración registrada para la sesión o el evento, gestionada por la aplicación. |
| `Fecha` | `DATETIME` | Fecha y hora del registro; por defecto, el momento actual. |

## Claves y restricciones

- No contiene claves foráneas para conservar los registros aunque se elimine el usuario.
