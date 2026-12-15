# tbl_modulo_capacitat

Define los valores de capacidad que pueden asignarse a los módulos. Cada valor de capacidad se registra una sola vez.

## Campos

| Campo | Tipo de dato | Descripción |
|---|---|---|
| `ID_Capacitat` | `INT UNSIGNED` | Clave primaria. Identificador del registro de capacidad. |
| `Capacitat` | `TINYINT UNSIGNED` | Número máximo de lugares de juego. Es obligatorio y único. |

## Claves y restricciones

- No contiene claves foráneas. Es referenciada por `tbl_modulo`.
