# tbl_sala

Registra las salas del centro. Cada sala se clasifica por tipo y se sitúa dentro de una zona.

## Campos

| Campo | Tipo de dato | Descripción |
|---|---|---|
| `ID_Sala` | `INT UNSIGNED` | Clave primaria. Identificador único de la sala. |
| `Nombre_Sala` | `VARCHAR(50)` | Nombre único de la sala. |
| `Imagen` | `VARCHAR(255) NULL` | Ruta de la imagen asociada a la sala. Es opcional. |
| `ID_Tipo_Sala` | `INT UNSIGNED` | Tipo al que pertenece la sala. |
| `ID_Zona` | `INT UNSIGNED` | Zona en la que se encuentra la sala. |

## Claves y restricciones

- FK `ID_Tipo_Sala` → `tbl_tipo_sala(ID_Tipo_Sala)`.
- FK `ID_Zona` → `tbl_zona(ID_Zona)`.
