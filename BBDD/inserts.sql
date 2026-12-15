USE Gaming_Center_2;

-- 1) ROLES
INSERT INTO tbl_rol (Nombre_Rol) VALUES
('Administrador'),
('Gerente'),
('Gamemaster'),
('Mantenimiento');

-- 2) USUARIOS
INSERT INTO tbl_usuario (Username, Nombre, Apellido, Pass_Hash, ID_Rol) VALUES
('Unai.Bueno', 'Unai', 'Bueno', '$2b$12$tJyq8olz7KR4HdTIWmPR9OaiQ/tct6GrfnjRy32yQW.nnwV5VZHHC', 3),
('Oscar.Sanchez', 'Oscar', 'Sanchez', '$2b$12$tJyq8olz7KR4HdTIWmPR9OaiQ/tct6GrfnjRy32yQW.nnwV5VZHHC', 3),
('Santi.Giraldo', 'Santi', 'Giraldo', '$2b$12$tJyq8olz7KR4HdTIWmPR9OaiQ/tct6GrfnjRy32yQW.nnwV5VZHHC', 3),
('Mahyen.Qaiser', 'Mahyen', 'Qaiser', '$2b$12$tJyq8olz7KR4HdTIWmPR9OaiQ/tct6GrfnjRy32yQW.nnwV5VZHHC', 3),
('Raul.Castro', 'Raul', 'Castro', '$2b$12$tJyq8olz7KR4HdTIWmPR9OaiQ/tct6GrfnjRy32yQW.nnwV5VZHHC', 3),
('Admin.Gaming', 'Admin', 'Gaming', '$2b$12$tJyq8olz7KR4HdTIWmPR9OaiQ/tct6GrfnjRy32yQW.nnwV5VZHHC', 1),
('Elena.Martin', 'Elena', 'Martin', '$2b$12$tJyq8olz7KR4HdTIWmPR9OaiQ/tct6GrfnjRy32yQW.nnwV5VZHHC', 2),
('Marc.Soler', 'Marc', 'Soler', '$2b$12$tJyq8olz7KR4HdTIWmPR9OaiQ/tct6GrfnjRy32yQW.nnwV5VZHHC', 4);

-- 3) TIPOS DE SALA Y ZONAS
INSERT INTO tbl_tipo_sala (Tipo)
VALUES ('PC'), ('SIM'), ('VIP');

INSERT INTO tbl_zona (Nombre_Zona)
VALUES ('Hebra'), ('Central_Hyrule'), ('Eldin');

-- 4) SALAS (Imagen = NULL: el administrador la asocia desde el CRUD)
-- PC = Central_Hyrule | SIM = Hebra | VIP = Eldin
INSERT INTO tbl_sala (Nombre_Sala, ID_Tipo_Sala, ID_Zona) VALUES
('Hyrule_Field'      , 1, 2),
('Satori_Mountain'   , 1, 2),
('Lagarnu'           , 1, 2),
('Castle_Town_Ruins' , 1, 2),
('Kopeeki_Drifts'    , 2, 1),
('Tundra'            , 2, 1),
('Peak'              , 2, 1),
('Ground_City'       , 3, 3),
('Death_Caldera'     , 3, 3);

-- 5) CAPACIDADES
INSERT INTO tbl_modulo_capacitat (Capacitat)
VALUES (1), (2), (3), (4), (5);

-- 6) MODULOS (el estado Libre/Ocupado ya no se guarda: se calcula)
-- Todos con capacidad 5 (ID_Capacitat 5 = maximo 5 puestos). Cada uno empieza con los puestos
-- que tiene asignados abajo y se le pueden anadir o quitar puestos hasta llegar a 5.
INSERT INTO tbl_modulo (Nombre_Modulo, ID_Sala, ID_Capacitat) VALUES
('Windvane'              , 1, 5),
('Lake_Kolomo'           , 1, 5),
('Whistling_Hill'        , 1, 5),

('Nima_Plain'            , 2, 5),
('Sondin_Park'           , 2, 5),
('Washa_Bliff'           , 2, 5),
('Safula'                , 2, 5),
('Dalite_Forest'         , 2, 5),

('Coloma'                , 3, 5),
('Tabahl_Woods'          , 3, 5),
('Ja_Abu_Ridge'          , 3, 5),

('Quarry_Ruins'          , 4, 5),
('Romani_Plains'         , 4, 5),
('Wale_Praire'           , 4, 5),
('Sacred_Grounds_Ruins'  , 4, 5),
('Hyrille_Castle'        , 4, 5),

('Hebra_Falls'           , 5, 5),
('Tabantha_Hillls'       , 5, 5),
('Pondos_Lodge'          , 5, 5),
('Snowfield_Stable'      , 5, 5),

('North_Tabatah'         , 6, 5),
('South_Tabatah'         , 6, 5),
('Pikida_Stonegrove'     , 6, 5),
('Lobegrinth'            , 6, 5),

('East_Summit'           , 7, 5),
('Coldsnap'              , 7, 5),
('Talonto'               , 7, 5),
('Corvash'               , 7, 5),

('Goro_Cove'             , 8, 5),
('Hot_Springs'           , 8, 5),
('Gorko_Tunnel'          , 8, 5),

('Crater'                , 9, 5),
('Lake_Darmian'          , 9, 5),
('Rabac_Island'          , 9, 5);

-- 7) LUGARES DE JUEGO (INVENTARIO) - un solo INSERT
-- Cada modulo empieza con algunos puestos y tiene hueco hasta 5 (su capacidad).
-- ID_Modulo NULL = en inventario (almacen); Averiado = fuera de produccion.
-- IDs 1..83  = puestos asignados a modulos.
-- IDs 84..90 = PC-041, PC-042, PC-043, SIM-027, SIM-028, SIM-029, VIP-018
--              (coinciden con los ID que usa el historial de lugares, punto 11).
-- IDs 91..103 = PC-044 a PC-056 (stock del almacen).
-- Inventario libre: 15 PC (PC-041, PC-042 y PC-044 a PC-056), SIM-027, SIM-028, VIP-018.
-- Averiados: PC-043, SIM-029.
INSERT INTO tbl_lugar_juego (Codigo, Descripcion, Estado, ID_Modulo) VALUES
('PC-001', 'PC gaming', 'Operativo', 1),
('PC-002', 'PC gaming', 'Operativo', 1),
('PC-003', 'PC gaming', 'Operativo', 1),
('PC-004', 'PC gaming', 'Operativo', 1),
('PC-005', 'PC gaming', 'Operativo', 1),

('PC-006', 'PC gaming', 'Operativo', 2),
('PC-007', 'PC gaming', 'Operativo', 2),

('PC-008', 'PC gaming', 'Operativo', 3),
('PC-009', 'PC gaming', 'Operativo', 3),

('PC-010', 'PC gaming', 'Operativo', 4),
('PC-011', 'PC gaming', 'Operativo', 4),
('PC-012', 'PC gaming', 'Operativo', 4),
('PC-013', 'PC gaming', 'Operativo', 4),
('PC-014', 'PC gaming', 'Operativo', 4),

('PC-015', 'PC gaming', 'Operativo', 5),
('PC-016', 'PC gaming', 'Operativo', 5),

('PC-017', 'PC gaming', 'Operativo', 6),
('PC-018', 'PC gaming', 'Operativo', 6),

('PC-019', 'PC gaming', 'Operativo', 7),

('PC-020', 'PC gaming', 'Operativo', 8),

('PC-021', 'PC gaming', 'Operativo', 9),
('PC-022', 'PC gaming', 'Operativo', 9),
('PC-023', 'PC gaming', 'Operativo', 9),
('PC-024', 'PC gaming', 'Operativo', 9),
('PC-025', 'PC gaming', 'Operativo', 9),

('PC-026', 'PC gaming', 'Operativo', 10),
('PC-027', 'PC gaming', 'Operativo', 10),

('PC-028', 'PC gaming', 'Operativo', 11),
('PC-029', 'PC gaming', 'Operativo', 11),

('PC-030', 'PC gaming', 'Operativo', 12),
('PC-031', 'PC gaming', 'Operativo', 12),
('PC-032', 'PC gaming', 'Operativo', 12),
('PC-033', 'PC gaming', 'Operativo', 12),
('PC-034', 'PC gaming', 'Operativo', 12),

('PC-035', 'PC gaming', 'Operativo', 13),
('PC-036', 'PC gaming', 'Operativo', 13),

('PC-037', 'PC gaming', 'Operativo', 14),
('PC-038', 'PC gaming', 'Operativo', 14),

('PC-039', 'PC gaming', 'Operativo', 15),

('PC-040', 'PC gaming', 'Operativo', 16),

('SIM-001', 'Simulador', 'Operativo', 17),
('SIM-002', 'Simulador', 'Operativo', 17),
('SIM-003', 'Simulador', 'Operativo', 17),
('SIM-004', 'Simulador', 'Operativo', 17),

('SIM-005', 'Simulador', 'Operativo', 18),
('SIM-006', 'Simulador', 'Operativo', 18),

('SIM-007', 'Simulador', 'Operativo', 19),
('SIM-008', 'Simulador', 'Operativo', 19),

('SIM-009', 'Simulador', 'Operativo', 20),

('SIM-010', 'Simulador', 'Operativo', 21),
('SIM-011', 'Simulador', 'Operativo', 21),
('SIM-012', 'Simulador', 'Operativo', 21),
('SIM-013', 'Simulador', 'Operativo', 21),

('SIM-014', 'Simulador', 'Operativo', 22),
('SIM-015', 'Simulador', 'Operativo', 22),

('SIM-016', 'Simulador', 'Operativo', 23),
('SIM-017', 'Simulador', 'Operativo', 23),

('SIM-018', 'Simulador', 'Operativo', 24),

('SIM-019', 'Simulador', 'Operativo', 25),
('SIM-020', 'Simulador', 'Operativo', 25),
('SIM-021', 'Simulador', 'Operativo', 25),

('SIM-022', 'Simulador', 'Operativo', 26),
('SIM-023', 'Simulador', 'Operativo', 26),

('SIM-024', 'Simulador', 'Operativo', 27),
('SIM-025', 'Simulador', 'Operativo', 27),

('SIM-026', 'Simulador', 'Operativo', 28),

('VIP-001', 'Puesto VIP', 'Operativo', 29),
('VIP-002', 'Puesto VIP', 'Operativo', 29),
('VIP-003', 'Puesto VIP', 'Operativo', 29),
('VIP-004', 'Puesto VIP', 'Operativo', 29),
('VIP-005', 'Puesto VIP', 'Operativo', 29),

('VIP-006', 'Puesto VIP', 'Operativo', 30),
('VIP-007', 'Puesto VIP', 'Operativo', 30),

('VIP-008', 'Puesto VIP', 'Operativo', 31),
('VIP-009', 'Puesto VIP', 'Operativo', 31),

('VIP-010', 'Puesto VIP', 'Operativo', 32),
('VIP-011', 'Puesto VIP', 'Operativo', 32),
('VIP-012', 'Puesto VIP', 'Operativo', 32),
('VIP-013', 'Puesto VIP', 'Operativo', 32),

('VIP-014', 'Puesto VIP', 'Operativo', 33),
('VIP-015', 'Puesto VIP', 'Operativo', 33),

('VIP-016', 'Puesto VIP', 'Operativo', 34),
('VIP-017', 'Puesto VIP', 'Operativo', 34),

-- Inventario libre y averiados (ID 84..90)
('PC-041', 'PC gaming', 'Operativo', NULL),
('PC-042', 'PC gaming', 'Operativo', NULL),
('PC-043', 'PC gaming', 'Averiado', NULL),
('SIM-027', 'Simulador', 'Operativo', NULL),
('SIM-028', 'Simulador', 'Operativo', NULL),
('SIM-029', 'Simulador', 'Averiado', NULL),
('VIP-018', 'Puesto VIP', 'Operativo', NULL),

('PC-044', 'PC gaming', 'Operativo', NULL),
('PC-045', 'PC gaming', 'Operativo', NULL),
('PC-046', 'PC gaming', 'Operativo', NULL),
('PC-047', 'PC gaming', 'Operativo', NULL),
('PC-048', 'PC gaming', 'Operativo', NULL),
('PC-049', 'PC gaming', 'Operativo', NULL),
('PC-050', 'PC gaming', 'Operativo', NULL),
('PC-051', 'PC gaming', 'Operativo', NULL),
('PC-052', 'PC gaming', 'Operativo', NULL),
('PC-053', 'PC gaming', 'Operativo', NULL),
('PC-054', 'PC gaming', 'Operativo', NULL),
('PC-055', 'PC gaming', 'Operativo', NULL),
('PC-056', 'PC gaming', 'Operativo', NULL);

-- 8) RESERVAS (futuras, una cancelada y una de HOY todo el dia en Rabac_Island para ver la reserva como "Ocupado")
INSERT INTO tbl_reserva
(ID_Modulo, ID_Gamemaster, Username_Gamemaster, Nombre_Cliente, Cantidad_Personas, Fecha, Hora_Ini, Hora_Fin, Estado)
VALUES
(1, 1, 'Unai.Bueno', 'Equipo Dracs', 5, CURDATE() + INTERVAL 1 DAY, '10:00:00', '12:00:00', 'Activa'),
(1, 2, 'Oscar.Sanchez', 'Pau Roca', 3, CURDATE() + INTERVAL 1 DAY, '16:00:00', '18:00:00', 'Activa'),
(4, 5, 'Raul.Castro', 'Els Llops', 5, CURDATE() + INTERVAL 1 DAY, '17:00:00', '20:00:00', 'Activa'),
(12, 2, 'Oscar.Sanchez', 'Nuria Vidal', 4, CURDATE() + INTERVAL 1 DAY, '18:00:00', '21:00:00', 'Cancelada'),
(17, 3, 'Santi.Giraldo', 'Jordi Soler', 4, CURDATE() + INTERVAL 2 DAY, '12:00:00', '14:00:00', 'Activa'),
(32, 5, 'Raul.Castro', 'Carla Mas', 4, CURDATE() + INTERVAL 2 DAY, '17:00:00', '19:00:00', 'Activa'),
(29, 4, 'Mahyen.Qaiser', 'Cumple de Lucia', 5, CURDATE() + INTERVAL 3 DAY, '18:00:00', '20:00:00', 'Activa'),
(34, 1, 'Unai.Bueno', 'Evento Pixel Studio', 2, CURDATE() + INTERVAL 0 DAY, '00:00:00', '23:59:59', 'Activa');

-- 9) HISTORIAL DE OCUPACIONES
-- Ocupaciones de los tres dias anteriores, todas con Fecha_Fin (finalizadas).
INSERT INTO tbl_ocupacion
(ID_Modulo, Nombre_Modulo, ID_Gamemaster, Username_Gamemaster, Nombre_Cliente, Cantidad_Personas, Fecha_Ini, Fecha_Fin)
VALUES
(1, 'Windvane', 1, 'Unai.Bueno', 'Equipo Dracs', 5, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '10:00:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '12:00:00')),
(2, 'Lake_Kolomo', 1, 'Unai.Bueno', 'Marc Ferrer', 2, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '11:00:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '12:15:00')),
(5, 'Sondin_Park', 1, 'Unai.Bueno', 'Laia Puig', 2, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '10:30:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '12:00:00')),
(1, 'Windvane', 2, 'Oscar.Sanchez', 'Pau Roca', 3, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '16:00:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '17:30:00')),
(4, 'Nima_Plain', 2, 'Oscar.Sanchez', 'Els Llops', 5, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '17:00:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '20:00:00')),
(12, 'Quarry_Ruins', 2, 'Oscar.Sanchez', 'Nuria Vidal', 4, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '18:00:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '21:00:00')),
(17, 'Hebra_Falls', 3, 'Santi.Giraldo', 'Jordi Soler', 4, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '12:00:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '13:00:00')),
(24, 'Lobegrinth', 3, 'Santi.Giraldo', 'Marta Costa', 1, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '17:30:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '19:00:00')),
(23, 'Pikida_Stonegrove', 3, 'Santi.Giraldo', 'Alex Serra', 2, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '19:00:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '21:00:00')),
(32, 'Crater', 5, 'Raul.Castro', 'Carla Mas', 4, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '17:00:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '19:00:00')),
(29, 'Goro_Cove', 4, 'Mahyen.Qaiser', 'David Ortega', 5, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '19:00:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '22:00:00')),

(9, 'Coloma', 1, 'Unai.Bueno', 'Club Escacs Sant Boi', 5, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '10:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '11:00:00')),
(1, 'Windvane', 1, 'Unai.Bueno', 'Irene Navarro', 2, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '10:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '11:15:00')),
(3, 'Whistling_Hill', 1, 'Unai.Bueno', 'Hugo Medina', 2, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '11:30:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '13:00:00')),
(13, 'Romani_Plains', 1, 'Unai.Bueno', 'Sara Pons', 2, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '12:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '13:30:00')),
(3, 'Whistling_Hill', 2, 'Oscar.Sanchez', 'Biel Roig', 2, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '17:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:15:00')),
(10, 'Tabahl_Woods', 2, 'Oscar.Sanchez', 'Alba Font', 2, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '20:00:00')),
(11, 'Ja_Abu_Ridge', 2, 'Oscar.Sanchez', 'Adria Vila', 2, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '22:00:00')),
(26, 'Coldsnap', 3, 'Santi.Giraldo', 'Ona Casals', 2, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '15:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '16:30:00')),
(27, 'Talonto', 3, 'Santi.Giraldo', 'Joan Ribas', 2, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '16:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '17:15:00')),
(28, 'Corvash', 3, 'Santi.Giraldo', 'Mireia Bosch', 1, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '20:00:00')),
(33, 'Lake_Darmian', 5, 'Raul.Castro', 'Pol Camps', 2, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '16:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '17:30:00')),
(30, 'Hot_Springs', 5, 'Raul.Castro', 'Eva Molina', 2, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '20:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '22:00:00')),
(31, 'Gorko_Tunnel', 4, 'Mahyen.Qaiser', 'Xavi Gil', 2, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '21:00:00')),
(29, 'Goro_Cove', 4, 'Mahyen.Qaiser', 'Cumple de Lucia', 5, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '20:00:00')),

(8, 'Dalite_Forest', 1, 'Unai.Bueno', 'Ivan Cano', 1, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '10:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:00:00')),
(7, 'Safula', 1, 'Unai.Bueno', 'Berta Prat', 1, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '11:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:30:00')),
(6, 'Washa_Bliff', 1, 'Unai.Bueno', 'Oriol Sala', 2, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '13:15:00')),
(4, 'Nima_Plain', 1, 'Unai.Bueno', 'Equipo Pixel', 5, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '10:30:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:30:00')),
(12, 'Quarry_Ruins', 2, 'Oscar.Sanchez', 'Julia Rubio y amigos', 5, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '17:30:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '19:30:00')),
(16, 'Hyrille_Castle', 2, 'Oscar.Sanchez', 'Nil Vega', 1, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '18:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '19:30:00')),
(14, 'Wale_Praire', 2, 'Oscar.Sanchez', 'Clara Lozano', 2, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '20:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '22:00:00')),
(20, 'Snowfield_Stable', 3, 'Santi.Giraldo', 'Dani Ibanez', 1, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '11:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:30:00')),
(18, 'Tabantha_Hillls', 3, 'Santi.Giraldo', 'Paula Cruz', 2, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '17:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '18:00:00')),
(21, 'North_Tabatah', 3, 'Santi.Giraldo', 'Aitor Prieto', 4, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '18:30:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '20:30:00')),
(25, 'East_Summit', 3, 'Santi.Giraldo', 'Noa Herrera', 3, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '19:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '20:30:00')),
(29, 'Goro_Cove', 4, 'Mahyen.Qaiser', 'Sergi Mora', 5, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '17:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '19:00:00')),
(34, 'Rabac_Island', 5, 'Raul.Castro', 'Anna Ferrer', 2, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '19:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '22:00:00'));

-- 10) REGISTROS DE ENTRADA Y SALIDA
INSERT INTO tbl_log (ID_Usuario, Username, Accion, Duracion, Fecha)
VALUES
(1, 'Unai.Bueno', 'LOGIN', 0, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '09:45:00')),
(1, 'Unai.Bueno', 'LOGOUT', 255, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '14:00:00')),
(2, 'Oscar.Sanchez', 'LOGIN', 0, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '15:45:00')),
(2, 'Oscar.Sanchez', 'LOGOUT', 390, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '22:15:00')),
(3, 'Santi.Giraldo', 'LOGIN', 0, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '11:30:00')),
(3, 'Santi.Giraldo', 'LOGOUT', 585, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '21:15:00')),
(4, 'Mahyen.Qaiser', 'LOGIN', 0, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '18:30:00')),
(4, 'Mahyen.Qaiser', 'LOGOUT', 240, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '22:30:00')),
(5, 'Raul.Castro', 'LOGIN', 0, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '16:30:00')),
(5, 'Raul.Castro', 'LOGOUT', 330, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '22:00:00')),
(8, 'Marc.Soler', 'LOGIN', 0, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '08:45:00')),
(8, 'Marc.Soler', 'LOGOUT', 255, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '13:00:00')),

(1, 'Unai.Bueno', 'LOGIN', 0, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '09:50:00')),
(1, 'Unai.Bueno', 'LOGOUT', 250, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '14:00:00')),
(2, 'Oscar.Sanchez', 'LOGIN', 0, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '16:30:00')),
(2, 'Oscar.Sanchez', 'LOGOUT', 345, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '22:15:00')),
(3, 'Santi.Giraldo', 'LOGIN', 0, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '14:30:00')),
(3, 'Santi.Giraldo', 'LOGOUT', 390, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '21:00:00')),
(4, 'Mahyen.Qaiser', 'LOGIN', 0, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '17:30:00')),
(4, 'Mahyen.Qaiser', 'LOGOUT', 270, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '22:00:00')),
(5, 'Raul.Castro', 'LOGIN', 0, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '15:45:00')),
(5, 'Raul.Castro', 'LOGOUT', 390, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '22:15:00')),
(7, 'Elena.Martin', 'LOGIN', 0, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '10:00:00')),
(7, 'Elena.Martin', 'LOGOUT', 120, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '12:00:00')),
(8, 'Marc.Soler', 'LOGIN', 0, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '08:45:00')),
(8, 'Marc.Soler', 'LOGOUT', 255, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '13:00:00')),

(1, 'Unai.Bueno', 'LOGIN', 0, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '09:45:00')),
(1, 'Unai.Bueno', 'LOGOUT', 225, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '13:30:00')),
(2, 'Oscar.Sanchez', 'LOGIN', 0, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '17:00:00')),
(2, 'Oscar.Sanchez', 'LOGOUT', 315, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '22:15:00')),
(3, 'Santi.Giraldo', 'LOGIN', 0, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '10:45:00')),
(3, 'Santi.Giraldo', 'LOGOUT', 600, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '20:45:00')),
(4, 'Mahyen.Qaiser', 'LOGIN', 0, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '16:45:00')),
(4, 'Mahyen.Qaiser', 'LOGOUT', 270, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '21:15:00')),
(5, 'Raul.Castro', 'LOGIN', 0, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '18:45:00')),
(5, 'Raul.Castro', 'LOGOUT', 210, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '22:15:00')),
(6, 'Admin.Gaming', 'LOGIN', 0, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '09:00:00')),
(6, 'Admin.Gaming', 'LOGOUT', 120, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '11:00:00')),
(8, 'Marc.Soler', 'LOGIN', 0, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '08:45:00')),
(8, 'Marc.Soler', 'LOGOUT', 210, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:15:00'));

-- 11) HISTORIAL DE LUGARES DE JUEGO (averias, reparaciones y reasignaciones hechas por Marc.Soler)
INSERT INTO tbl_historial_lugar
(ID_Lugar, Codigo_Lugar, Evento, ID_Modulo_Origen, Modulo_Origen, ID_Modulo_Destino, Modulo_Destino, ID_Usuario, Username_Usuario, Fecha)
VALUES
(85, 'PC-042', 'AVERIADO', 13, 'Romani_Plains', NULL, NULL, 8, 'Marc.Soler', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '09:00:00')),
(36, 'PC-036', 'ASIGNADO', NULL, NULL, 13, 'Romani_Plains', 8, 'Marc.Soler', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '09:15:00')),
(86, 'PC-043', 'AVERIADO', 1, 'Windvane', NULL, NULL, 8, 'Marc.Soler', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '09:30:00')),
(5, 'PC-005', 'ASIGNADO', NULL, NULL, 1, 'Windvane', 8, 'Marc.Soler', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '09:45:00')),
(89, 'SIM-029', 'AVERIADO', 17, 'Hebra_Falls', NULL, NULL, 8, 'Marc.Soler', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '10:00:00')),
(44, 'SIM-004', 'ASIGNADO', NULL, NULL, 17, 'Hebra_Falls', 8, 'Marc.Soler', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '10:15:00')),
(85, 'PC-042', 'REPARADO', NULL, NULL, NULL, NULL, 8, 'Marc.Soler', TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:00:00'));