# tbl_lugar_juego

Gestiona el inventario de equipos o puestos de juego. Cada elemento se identifica mediante un código y puede estar asignado a un módulo o permanecer sin asignar.

## Campos

| Campo | Tipo de dato | Descripción |
|---|---|---|
| `ID_Lugar` | `INT UNSIGNED` | Clave primaria. Identificador único del lugar de juego. |
| `Codigo` | `VARCHAR(30)` | Código único de inventario, por ejemplo `PC-001`. |
| `Descripcion` | `VARCHAR(100) NULL` | Descripción opcional del equipo o puesto. |
| `Estado` | `ENUM` | Estado del lugar: `Operativo` o `Averiado`. Por defecto, `Operativo`. |
| `ID_Modulo` | `INT UNSIGNED NULL` | Módulo al que está asignado. `NULL` indica que permanece en inventario. |

## Claves y restricciones

- FK `ID_Modulo` → `tbl_modulo(ID_Modulo)`.
- Restricción `CHECK`: un lugar averiado debe tener `ID_Modulo = NULL`.
