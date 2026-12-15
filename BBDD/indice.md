# Gaming Center — Documentación de la base de datos

## 1. Descripción general

`Gaming_Center` es una base de datos diseñada para gestionar los recursos y la actividad de un centro gaming. Permite administrar usuarios y sus roles, organizar las zonas y salas, definir módulos de juego y controlar los lugares de juego disponibles.

También permite registrar las reservas de los clientes, las ocupaciones de los módulos, los accesos de los usuarios y los cambios realizados sobre el inventario de equipos.

La base de datos está creada para MySQL y utiliza el motor **InnoDB**, que permite trabajar con claves primarias y foráneas. La codificación `utf8mb4` permite almacenar correctamente caracteres especiales y distintos idiomas.

## 2. Organización de la base de datos

Las tablas se pueden agrupar según su función:

| Grupo | Tablas | Finalidad |
|---|---|---|
| Usuarios y permisos | `tbl_rol`, `tbl_usuario` | Gestionar las cuentas del personal y el rol que tiene cada usuario. |
| Organización de espacios | `tbl_zona`, `tbl_tipo_sala`, `tbl_sala` | Definir las zonas del centro y clasificar sus salas. |
| Recursos de juego | `tbl_modulo_capacitat`, `tbl_modulo`, `tbl_lugar_juego` | Configurar los módulos, su capacidad y los equipos o puestos disponibles. |
| Reservas | `tbl_reserva` | Registrar las reservas de los clientes para un módulo, fecha y franja horaria. |
| Historiales y registros | `tbl_ocupacion`, `tbl_log`, `tbl_historial_lugar` | Conservar información sobre ocupaciones, accesos y movimientos del inventario. |

## 3. Funcionamiento general

### 3.1. Usuarios y roles

Los usuarios que trabajan con el sistema se almacenan en `tbl_usuario`. Cada usuario tiene asignado un rol mediante `ID_Rol`, que determina el tipo de permisos que debe aplicar la aplicación.

El campo `Pass_Hash` almacena el hash de la contraseña, no la contraseña en texto plano. El nombre de usuario se conserva también en los registros históricos para poder identificar quién realizó una acción aunque posteriormente se elimine su cuenta.

### 3.2. Zonas, salas y módulos

La estructura física del centro se organiza en zonas. Cada sala pertenece a una zona y tiene asociado un tipo de sala. Dentro de las salas se crean los módulos de juego.

Cada módulo tiene una capacidad asociada mediante `tbl_modulo_capacitat`. Esta capacidad representa el número máximo de lugares de juego que puede contener el módulo.

### 3.3. Inventario de lugares de juego

`tbl_lugar_juego` contiene los equipos o puestos que forman parte del inventario, identificados mediante un código único.

Un lugar puede estar asignado a un módulo o permanecer en inventario. Cuando `ID_Modulo` es `NULL`, significa que no está asignado a ningún módulo. Los lugares pueden estar en estado `Operativo` o `Averiado`; un lugar averiado no puede permanecer asignado a un módulo, condición que se refuerza mediante una restricción `CHECK`.

### 3.4. Reservas

Las reservas se guardan en `tbl_reserva`. Cada registro identifica el módulo reservado, el cliente, el número de personas, la fecha y las horas de inicio y finalización.

Una reserva puede estar `Activa` o `Cancelada`. La restricción de horario impide guardar una franja cuya hora inicial sea igual o posterior a la hora final.

La tabla conserva `Username_Gamemaster` como texto y mantiene `ID_Gamemaster` sin clave foránea. De esta manera, la reserva puede conservar la identificación del usuario que la gestionó aunque su cuenta se elimine.

### 3.5. Ocupaciones

`tbl_ocupacion` registra las sesiones de uso de los módulos. Incluye una copia del nombre del módulo y los datos del usuario y del cliente asociados a la ocupación.

El campo `Fecha_Fin` permite distinguir las ocupaciones abiertas de las finalizadas: cuando es `NULL`, la ocupación se considera actualmente abierta; cuando contiene una fecha y hora, indica cuándo terminó.

El estado Libre/Ocupado de un módulo no se almacena como un campo fijo. Se obtiene a partir de las ocupaciones abiertas y de las reservas que estén en curso, evitando mantener un estado duplicado que podría quedar desactualizado.

### 3.6. Registros de acceso

`tbl_log` almacena los eventos de inicio y cierre de sesión (`LOGIN` y `LOGOUT`). Guarda el identificador y el nombre de usuario, la acción realizada, su duración y la fecha del registro.

### 3.7. Historial de movimientos

`tbl_historial_lugar` conserva los cambios realizados sobre los lugares de juego. Permite registrar eventos como el alta, la asignación, el traslado, la retirada, la avería o la reparación de un equipo.

Se guardan tanto los identificadores como los nombres de los módulos y usuarios implicados. Así, el historial mantiene información descriptiva aunque los registros originales se eliminen.

## 4. Relaciones principales

- Un rol puede estar asignado a muchos usuarios; cada usuario tiene un único rol.
- Una zona puede contener varias salas; cada sala pertenece a una zona.
- Un tipo de sala puede utilizarse en varias salas; cada sala tiene un tipo.
- Una sala puede contener varios módulos; cada módulo pertenece a una sala.
- Una capacidad puede estar asociada a varios módulos; cada módulo tiene una capacidad definida.
- Un módulo puede tener asignados varios lugares de juego; un lugar solo puede estar asignado a un módulo como máximo.
- Un módulo puede tener varias reservas; cada reserva corresponde a un módulo.

Las tablas de historial no utilizan claves foráneas. Esta decisión permite conservar registros históricos sin impedir que se eliminen usuarios, módulos o lugares del sistema.

## 5. Claves y restricciones

- Las claves primarias identifican de forma única cada registro y utilizan `AUTO_INCREMENT`.
- Las claves foráneas mantienen las relaciones entre las tablas principales.
- Los campos `UNIQUE` evitan duplicidades en nombres, códigos y otros identificadores funcionales.
- Los campos `NOT NULL` obligan a proporcionar los datos necesarios.
- Los valores `ENUM` limitan determinados campos a un conjunto de estados o eventos permitidos.
- Las restricciones `CHECK` validan condiciones concretas, como la franja horaria de una reserva o la situación de un lugar averiado.

## 6. Gestión de la lógica desde PHP

Esta versión de la base de datos contiene únicamente la estructura: no incluye procedimientos almacenados, funciones ni triggers. La lógica de funcionamiento se implementa desde PHP.

Por tanto, la aplicación debe comprobar, entre otras cuestiones:

- Que una reserva sea viable y que no exista otra reserva incompatible para el mismo módulo.
- Que el número de personas no supere la capacidad del módulo.
- Que un módulo no se marque como libre si tiene una ocupación abierta o una reserva en curso.
- Que los lugares de juego se asignen y se muevan respetando la capacidad del módulo.
- Que, antes de eliminar un módulo, se gestionen sus reservas y se desvinculen sus lugares de juego.
- Que las acciones que deban quedar registradas generen las entradas correspondientes en los historiales.

Las consultas auxiliares pueden mantenerse en un archivo independiente, como `03_consultas.sql`.

## 7. Consideraciones sobre los historiales

Las tablas `tbl_ocupacion`, `tbl_log` y `tbl_historial_lugar` están planteadas como registros históricos. No tienen claves foráneas hacia las tablas operativas, por lo que conservan los datos descriptivos necesarios aunque se eliminen los registros originales.

Esta estrategia evita que el borrado de una cuenta o de un recurso provoque la pérdida de información histórica. La aplicación PHP debe encargarse de mantener correctamente estos registros y de realizar las operaciones relacionadas en el orden adecuado.
