
-- BASE DE DATOS: Gaming Center "Mario DAW World" (PJ2 - Ampliación)


DROP DATABASE IF EXISTS gamingcenter_pj2;
CREATE DATABASE gamingcenter_pj2 CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE gamingcenter_pj2;

-- TIPOS DE DATOS
-- INT: identificadores, claves foráneas y números enteros.
-- VARCHAR(n): textos, con un tamaño ajustado a cada uno: 10 para el código de módulo, 20 para el código
-- de puesto, 30 para el usuario, 50 para nombres, 80 para apellidos, 100 para el nombre de la imagen y 255
-- para el hash de la contraseña.
-- DATETIME: fecha y hora juntas, en las ocupaciones y las reservas, porque una reserva es un día y una franja
-- horaria.
-- TINYINT(1): valores sí/no (activo, averiado).


-- TABLAS
CREATE TABLE zonas (
  id_zona INT NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(50) NOT NULL,
  -- se usa para guardar campos de sí o no: 1 es sí y 0 es no. Aqui lo usaremos para archivar recursos y marcar puestos averiados.
  activo TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_zona)
) ENGINE=InnoDB;

-- NUEVO: imagen guarda el nombre del archivo subido a img/salas/ (NULL = sin imagen)
CREATE TABLE salas (
  id_sala INT NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(50) NOT NULL,
  id_zona INT NOT NULL,
  imagen VARCHAR(100) NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_sala)
) ENGINE=InnoDB;

-- La capacidad del tipo ahora es orientativa: las plazas reales de un módulo
-- son los puestos de juego que tiene asignados en cada momento.
CREATE TABLE tipos_modulo (
  id_tipo_modulo INT NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(40) NOT NULL,
  capacidad INT NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_tipo_modulo)
) ENGINE=InnoDB;

CREATE TABLE modulos (
  id_modulo INT NOT NULL AUTO_INCREMENT,
  codigo VARCHAR(10) NOT NULL,
  id_sala INT NOT NULL,
  id_tipo_modulo INT NOT NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (id_modulo)
) ENGINE=InnoDB;

-- NUEVO: inventario de puestos de juego.
-- id_modulo NULL  -> el puesto está en el almacén (inventario), sin módulo.
-- averiado = 1    -> mantenimiento lo ha retirado de producción (siempre está sin módulo).
CREATE TABLE puestos_juego (
  id_puesto INT NOT NULL AUTO_INCREMENT,
  codigo VARCHAR(20) NOT NULL,
  id_modulo INT NULL,
  averiado TINYINT(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (id_puesto),
  UNIQUE (codigo)
) ENGINE=InnoDB;

CREATE TABLE roles (
  id_rol INT NOT NULL AUTO_INCREMENT,
  nombre VARCHAR(30) NOT NULL,
  PRIMARY KEY (id_rol)
) ENGINE=InnoDB;

-- CAMBIA: la tabla gamemasters pasa a llamarse usuarios porque ahora guarda a todo
-- el personal (admin, gerente, gamemasters y mantenimiento). Ya no tiene "activo":
-- los usuarios no se deshabilitan, se eliminan.
CREATE TABLE usuarios (
  id_usuario INT NOT NULL AUTO_INCREMENT,
  username VARCHAR(30) NOT NULL,
  password VARCHAR(255) NOT NULL,
  nombre VARCHAR(50) NOT NULL,
  apellido VARCHAR(80) NOT NULL,
  id_rol INT NOT NULL,
  PRIMARY KEY (id_usuario),
  UNIQUE (username)
) ENGINE=InnoDB;

-- Ocupaciones (igual que en el proyecto 1): fecha_fin NULL = el módulo sigue ocupado
CREATE TABLE ocupaciones (
  id_ocupacion INT NOT NULL AUTO_INCREMENT,
  id_modulo INT NOT NULL,
  id_gamemaster INT NOT NULL,
  num_jugadores INT NOT NULL,
  fecha_inicio DATETIME NOT NULL,
  fecha_fin DATETIME NULL,
  PRIMARY KEY (id_ocupacion)
) ENGINE=InnoDB;

-- NUEVO: reservas de un módulo para un día y una franja horaria.
-- Mientras NOW() está entre fecha_inicio y fecha_fin, el módulo se muestra como ocupado.
CREATE TABLE reservas (
  id_reserva INT NOT NULL AUTO_INCREMENT,
  id_modulo INT NOT NULL,
  id_gamemaster INT NOT NULL,
  num_jugadores INT NOT NULL,
  fecha_inicio DATETIME NOT NULL,
  fecha_fin DATETIME NOT NULL,
  PRIMARY KEY (id_reserva)
) ENGINE=InnoDB;


-- RESTRICCIONES
-- PRIMARY KEY y AUTO_INCREMENT en todos los identificadores.
-- NOT NULL en todos los campos obligatorios: nombres, códigos, claves foráneas, jugadores, fechas de
-- inicio.
-- NULL permitido en solo tres campos, porque tienen un significado: salas.imagen (sin imagen),
-- puestos_juego.id_modulo (en el almacén) y ocupaciones.fecha_fin (sigue ocupado).
-- DEFAULT: activo = 1, porque lo que se crea empieza activo; y averiado = 0, porque un puesto nuevo
-- funciona.
-- UNIQUE en usuarios.username y en puestos_juego.codigo, contra duplicados.
-- FOREIGN KEY en las 9 relaciones.

-- CLAVES FORÁNEAS 

-- Cada sala pertenece a una zona existente.
ALTER TABLE salas
  ADD CONSTRAINT fk_salas_zona FOREIGN KEY (id_zona) REFERENCES zonas (id_zona);

-- Cada módulo pertenece a una sala existente.
ALTER TABLE modulos
  ADD CONSTRAINT fk_modulos_sala FOREIGN KEY (id_sala) REFERENCES salas (id_sala);

-- Cada módulo tiene un tipo registrado.
ALTER TABLE modulos
  ADD CONSTRAINT fk_modulos_tipo FOREIGN KEY (id_tipo_modulo) REFERENCES tipos_modulo (id_tipo_modulo);

-- Cada puesto de juego pertenece a un módulo existente.
ALTER TABLE puestos_juego
  ADD CONSTRAINT fk_puestos_modulo FOREIGN KEY (id_modulo) REFERENCES modulos (id_modulo);

-- Cada usuario tiene un rol registrado.
ALTER TABLE usuarios
  ADD CONSTRAINT fk_usuarios_rol FOREIGN KEY (id_rol) REFERENCES roles (id_rol);

-- Cada ocupación está asociada a un módulo existente.
ALTER TABLE ocupaciones
  ADD CONSTRAINT fk_ocupaciones_modulo FOREIGN KEY (id_modulo) REFERENCES modulos (id_modulo);

-- Cada ocupación está asociada a un Game Master existente.
ALTER TABLE ocupaciones
  ADD CONSTRAINT fk_ocupaciones_usuario FOREIGN KEY (id_gamemaster) REFERENCES usuarios (id_usuario);

-- Cada reserva está asociada a un módulo existente.
ALTER TABLE reservas
  ADD CONSTRAINT fk_reservas_modulo FOREIGN KEY (id_modulo) REFERENCES modulos (id_modulo);

-- Cada reserva está asociada a un Game Master existente.
ALTER TABLE reservas
  ADD CONSTRAINT fk_reservas_usuario FOREIGN KEY (id_gamemaster) REFERENCES usuarios (id_usuario);





INSERT INTO zonas (id_zona, nombre) VALUES
  (1, 'PC Standard'),
  (2, 'Simuladores/Consolas'),
  (3, 'VIP');

-- Cada sala ya trae su imagen (archivos en img/salas/). El admin la puede cambiar desde Salas.
INSERT INTO salas (id_sala, nombre, id_zona, imagen) VALUES
  (1, 'Sala 1', 1, 'sala_1.png'),
  (2, 'Sala 2', 1, 'sala_2.png'),
  (3, 'Sala 3', 1, 'sala_3.png'),
  (4, 'Sala 4', 1, 'sala_4.png'),
  (5, 'Sala 5', 2, 'sala_5.png'),
  (6, 'Sala 6', 2, 'sala_6.png'),
  (7, 'Sala 7', 2, 'sala_7.png'),
  (8, 'Sala 8', 3, 'sala_8.png'),
  (9, 'Sala 9', 3, 'sala_9.png');

INSERT INTO tipos_modulo (id_tipo_modulo, nombre, capacidad) VALUES
  (1, 'Solo', 1),
  (2, 'Duo', 2),
  (3, 'Squad/eSports', 5),
  (4, 'Party/Consola', 4),
  (5, 'Duo Sim', 2),
  (6, 'Solo Sim', 1),
  (7, 'Duo VR', 2),
  (8, 'Solo VR', 1),
  (9, 'Squad VIP', 5),
  (10, 'Duo VIP', 2);

INSERT INTO roles (id_rol, nombre) VALUES
  (1, 'admin'),
  (2, 'gamemaster'),
  (3, 'gerente'),
  (4, 'mantenimiento');

INSERT INTO modulos (id_modulo, codigo, id_sala, id_tipo_modulo) VALUES
  (1,  'S1-T3',    1, 3),
  (2,  'S1-T2A',   1, 2),
  (3,  'S1-T2B',   1, 2),
  (4,  'S2-T3',    2, 3),
  (5,  'S2-T2A',   2, 2),
  (6,  'S2-T2B',   2, 2),
  (7,  'S3-T3',    3, 3),
  (8,  'S3-T2A',   3, 2),
  (9,  'S3-T2B',   3, 2),
  (10, 'S3-T1A',   3, 1),
  (11, 'S3-T1B',   3, 1),
  (12, 'S4-T3',    4, 3),
  (13, 'S4-T2A',   4, 2),
  (14, 'S4-T2B',   4, 2),
  (15, 'S4-T1A',   4, 1),
  (16, 'S4-T1B',   4, 1),
  (17, 'S5-T4',    5, 4),
  (18, 'S5-T5A',   5, 5),
  (19, 'S5-T5B',   5, 5),
  (20, 'S5-T6A',   5, 6),
  (21, 'S5-T6B',   5, 6),
  (22, 'S6-T4',    6, 4),
  (23, 'S6-T7A',   6, 7),
  (24, 'S6-T7B',   6, 7),
  (25, 'S6-T8A',   6, 8),
  (26, 'S6-T8B',   6, 8),
  (27, 'S7-T4',    7, 4),
  (28, 'S7-T5A',   7, 5),
  (29, 'S7-T5B',   7, 5),
  (30, 'S7-T6A',   7, 6),
  (31, 'S7-T6B',   7, 6),
  (32, 'S8-T9',    8, 9),
  (33, 'S8-T10A',  8, 10),
  (34, 'S8-T10B',  8, 10),
  (35, 'S9-T9',    9, 9),
  (36, 'S9-T10A',  9, 10),
  (37, 'S9-T10B',  9, 10);

-- Puestos asignados a módulos (los del proyecto 1)
INSERT INTO puestos_juego (id_puesto, codigo, id_modulo) VALUES
  (1, 'PC-01', 1), (2, 'PC-02', 1), (3, 'PC-03', 1), (4, 'PC-04', 1), (5, 'PC-05', 1),
  (6, 'PC-06', 2), (7, 'PC-07', 2),
  (8, 'PC-08', 3), (9, 'PC-09', 3),
  (10, 'PC-10', 4), (11, 'PC-11', 4), (12, 'PC-12', 4), (13, 'PC-13', 4), (14, 'PC-14', 4),
  (15, 'PC-15', 5), (16, 'PC-16', 5),
  (17, 'PC-17', 6), (18, 'PC-18', 6),
  (19, 'PC-19', 7), (20, 'PC-20', 7), (21, 'PC-21', 7), (22, 'PC-22', 7), (23, 'PC-23', 7),
  (24, 'PC-24', 8), (25, 'PC-25', 8),
  (26, 'PC-26', 9), (27, 'PC-27', 9),
  (28, 'PC-28', 10),
  (30, 'PC-30', 12), (31, 'PC-31', 12), (32, 'PC-32', 12), (33, 'PC-33', 12), (34, 'PC-34', 12),
  (35, 'PC-35', 13), (36, 'PC-36', 13),
  (37, 'PC-37', 14), (38, 'PC-38', 14),
  (39, 'PC-39', 15),
  (40, 'PC-40', 16),
  (41, 'MND-01', 17), (42, 'MND-02', 17), (43, 'MND-03', 17), (44, 'MND-04', 17),
  (45, 'SIM-01', 18), (46, 'SIM-02', 18),
  (47, 'SIM-03', 19), (48, 'SIM-04', 19),
  (49, 'SIM-05', 20),
  (50, 'SIM-06', 21),
  (51, 'MND-05', 22), (52, 'MND-06', 22), (53, 'MND-07', 22), (54, 'MND-08', 22),
  (55, 'VR-01', 23), (56, 'VR-02', 23),
  (57, 'VR-03', 24), (58, 'VR-04', 24),
  (59, 'VR-05', 25),
  (60, 'VR-06', 26),
  (61, 'MND-09', 27), (62, 'MND-10', 27), (63, 'MND-11', 27), (64, 'MND-12', 27),
  (65, 'SIM-07', 28), (66, 'SIM-08', 28),
  (67, 'SIM-09', 29), (68, 'SIM-10', 29),
  (69, 'SIM-11', 30),
  (70, 'SIM-12', 31),
  (71, 'VIP-01', 32), (72, 'VIP-02', 32), (73, 'VIP-03', 32), (74, 'VIP-04', 32), (75, 'VIP-05', 32),
  (76, 'VIP-06', 33), (77, 'VIP-07', 33),
  (78, 'VIP-08', 34), (79, 'VIP-09', 34),
  (80, 'VIP-10', 35), (81, 'VIP-11', 35), (82, 'VIP-12', 35), (83, 'VIP-13', 35), (84, 'VIP-14', 35),
  (85, 'VIP-15', 36), (86, 'VIP-16', 36),
  (87, 'VIP-17', 37), (88, 'VIP-18', 37);

-- Puestos en el almacén (inventario), listos para añadirlos a cualquier módulo
INSERT INTO puestos_juego (id_puesto, codigo, id_modulo) VALUES
  (89, 'PC-41', NULL), (90, 'PC-42', NULL), (91, 'PC-43', NULL), (92, 'PC-44', NULL),
  (93, 'MND-13', NULL), (94, 'SIM-13', NULL), (95, 'SIM-14', NULL),
  (96, 'VR-07', NULL), (97, 'VIP-19', NULL), (98, 'VIP-20', NULL);

-- Puestos averiados (retirados de producción por mantenimiento).
-- PC-29 era el único puesto del módulo S3-T1B: ese módulo se queda sin plazas.
INSERT INTO puestos_juego (id_puesto, codigo, id_modulo, averiado) VALUES
  (29, 'PC-29', NULL, 1),
  (99, 'PC-45', NULL, 1),
  (100, 'VR-08', NULL, 1);

-- Usuarios con los 4 roles (1 admin, 1 gerente, 5 gamemasters y 1 de mantenimiento)
INSERT INTO usuarios (id_usuario, username, password, nombre, apellido, id_rol) VALUES
  (1, 'admin', '$2y$10$P7AMudk3TS34vtv/mVYqjuuIDTgcIFwjIA5vxAigTCRQlhMpiZ3Wa', 'admin', 'admin', 1),
  (2, 'mariano', '$2y$10$TOS6ImOg2OAj4GclcXOKeehOS7FkWYB0bUz9OvnLKeVhePECXS3vi', 'Laura', 'Sanz Ortega', 2),
  (3, 'damian', '$2y$10$IY7HZcM07lNldlndhVDHh.w0UXNxKX2orcgcYTot8Ce.D34l2bt86', 'Jordi', 'Ferrer Camps', 2),
  (4, 'david', '$2y$10$bHKo5j3izajIcvm9TXU72e1phzeWmbmhZ2qTKa1TUjDdwfxWJHCAi', 'Aitana', 'Romero Gil', 2),
  (5, 'alejandro', '$2y$10$SBQrpfvQepXIfwHFjXmbt.5M9nw1Rvh02bh0ku66jzUWu/phOiNNW', 'Pau', 'Molina Serra', 2),
  (6, 'lucia', '$2y$10$tT4QbfeLC/at7Tq4wdPB6eu5VtYTjfqFiodQSkxMX.W8AzY6xe3V.', 'Irene', 'Castro Vega', 2),
  (7, 'gerente', '$2y$10$vWc5AdjsF/fRRTHp8E4La.ibErJf/S1iCRLq7twjn8c.dVs1b65y.', 'Marta', 'Vidal Soler', 3),
  (8, 'tecnico', '$2y$10$sMsBjQxemqQcwjqD.8GnauHc57C6WP604oUYzuAYn8j/k2kIa1kY6', 'Óscar', 'Prat Ruiz', 4);

-- ocupaciones cerradas (273 filas)
INSERT INTO ocupaciones (id_ocupacion, id_modulo, id_gamemaster, num_jugadores, fecha_inicio, fecha_fin) VALUES
  (1, 1, 6, 3, '2026-09-01 17:45:00', '2026-09-01 19:15:00'),
  (2, 4, 2, 5, '2026-09-02 13:30:00', '2026-09-02 16:30:00'),
  (3, 12, 5, 4, '2026-09-02 15:00:00', '2026-09-02 17:00:00'),
  (4, 22, 6, 4, '2026-09-02 18:00:00', '2026-09-02 20:00:00'),
  (5, 22, 3, 4, '2026-09-02 20:15:00', '2026-09-02 22:15:00'),
  (6, 36, 2, 2, '2026-09-03 12:45:00', '2026-09-03 14:45:00'),
  (7, 7, 4, 5, '2026-09-03 13:00:00', '2026-09-03 16:00:00'),
  (8, 27, 2, 3, '2026-09-03 15:00:00', '2026-09-03 16:30:00'),
  (9, 9, 2, 2, '2026-09-03 16:30:00', '2026-09-03 18:00:00'),
  (10, 4, 5, 5, '2026-09-03 17:30:00', '2026-09-03 21:30:00'),
  (11, 20, 3, 1, '2026-09-03 17:30:00', '2026-09-03 18:30:00'),
  (12, 24, 4, 1, '2026-09-03 17:30:00', '2026-09-03 18:30:00'),
  (13, 37, 4, 1, '2026-09-03 18:30:00', '2026-09-03 20:00:00'),
  (14, 22, 6, 4, '2026-09-04 14:30:00', '2026-09-04 16:00:00'),
  (15, 28, 3, 2, '2026-09-04 15:45:00', '2026-09-04 17:45:00'),
  (16, 18, 5, 1, '2026-09-04 19:15:00', '2026-09-04 20:15:00'),
  (17, 12, 3, 5, '2026-09-05 11:30:00', '2026-09-05 14:00:00'),
  (18, 15, 2, 1, '2026-09-05 16:45:00', '2026-09-05 18:45:00'),
  (19, 4, 3, 3, '2026-09-05 17:00:00', '2026-09-05 19:30:00'),
  (20, 1, 3, 4, '2026-09-05 17:45:00', '2026-09-05 19:15:00'),
  (21, 4, 5, 5, '2026-09-05 19:45:00', '2026-09-05 20:45:00'),
  (22, 27, 4, 4, '2026-09-05 20:00:00', '2026-09-05 22:00:00'),
  (23, 32, 5, 5, '2026-09-06 15:30:00', '2026-09-06 17:00:00'),
  (24, 27, 6, 3, '2026-09-06 17:15:00', '2026-09-06 19:15:00'),
  (25, 18, 5, 2, '2026-09-06 18:00:00', '2026-09-06 19:30:00'),
  (26, 7, 6, 5, '2026-09-06 19:00:00', '2026-09-06 23:00:00'),
  (27, 12, 5, 5, '2026-09-06 19:00:00', '2026-09-06 21:00:00'),
  (28, 27, 4, 3, '2026-09-06 20:45:00', '2026-09-06 22:45:00'),
  (29, 12, 6, 5, '2026-09-07 18:15:00', '2026-09-07 19:15:00'),
  (30, 35, 2, 5, '2026-09-08 12:45:00', '2026-09-08 14:15:00'),
  (31, 31, 2, 1, '2026-09-08 14:15:00', '2026-09-08 16:15:00'),
  (32, 6, 5, 1, '2026-09-08 17:45:00', '2026-09-08 19:45:00'),
  (33, 4, 3, 4, '2026-09-08 20:00:00', '2026-09-08 22:00:00'),
  (34, 20, 2, 1, '2026-09-09 16:30:00', '2026-09-09 17:30:00'),
  (35, 18, 3, 2, '2026-09-11 10:45:00', '2026-09-11 11:45:00'),
  (36, 14, 3, 1, '2026-09-11 14:15:00', '2026-09-11 15:45:00'),
  (37, 27, 4, 3, '2026-09-11 14:15:00', '2026-09-11 18:15:00'),
  (38, 12, 4, 4, '2026-09-11 17:45:00', '2026-09-11 20:15:00'),
  (39, 29, 3, 2, '2026-09-12 12:00:00', '2026-09-12 16:00:00'),
  (40, 3, 3, 2, '2026-09-12 12:30:00', '2026-09-12 15:00:00'),
  (41, 14, 2, 2, '2026-09-12 13:30:00', '2026-09-12 14:30:00'),
  (42, 28, 2, 1, '2026-09-12 15:15:00', '2026-09-12 16:15:00'),
  (43, 24, 5, 2, '2026-09-12 16:45:00', '2026-09-12 18:45:00'),
  (44, 15, 5, 1, '2026-09-12 17:45:00', '2026-09-12 19:45:00'),
  (45, 8, 5, 1, '2026-09-12 20:00:00', '2026-09-12 22:00:00'),
  (46, 27, 3, 4, '2026-09-13 12:00:00', '2026-09-13 14:30:00'),
  (47, 12, 2, 5, '2026-09-13 14:30:00', '2026-09-13 16:30:00'),
  (48, 27, 5, 2, '2026-09-13 15:15:00', '2026-09-13 16:15:00'),
  (49, 11, 3, 1, '2026-09-13 19:30:00', '2026-09-13 21:00:00'),
  (50, 19, 3, 2, '2026-09-14 12:30:00', '2026-09-14 15:00:00');
INSERT INTO ocupaciones (id_ocupacion, id_modulo, id_gamemaster, num_jugadores, fecha_inicio, fecha_fin) VALUES
  (51, 4, 2, 3, '2026-09-14 12:45:00', '2026-09-14 14:45:00'),
  (52, 17, 2, 3, '2026-09-14 14:00:00', '2026-09-14 16:30:00'),
  (53, 26, 2, 1, '2026-09-14 15:45:00', '2026-09-14 19:45:00'),
  (54, 7, 4, 4, '2026-09-14 17:45:00', '2026-09-14 19:45:00'),
  (55, 21, 5, 1, '2026-09-15 17:00:00', '2026-09-15 18:00:00'),
  (56, 17, 6, 4, '2026-09-15 17:15:00', '2026-09-15 18:45:00'),
  (57, 24, 4, 2, '2026-09-17 12:30:00', '2026-09-17 13:30:00'),
  (58, 12, 2, 5, '2026-09-17 16:45:00', '2026-09-17 18:15:00'),
  (59, 27, 6, 2, '2026-09-18 17:45:00', '2026-09-18 19:45:00'),
  (60, 27, 5, 3, '2026-09-18 20:15:00', '2026-09-18 21:15:00'),
  (61, 35, 3, 3, '2026-09-19 13:15:00', '2026-09-19 16:15:00'),
  (62, 12, 3, 4, '2026-09-19 14:00:00', '2026-09-19 16:00:00'),
  (63, 28, 2, 2, '2026-09-19 15:15:00', '2026-09-19 16:45:00'),
  (64, 13, 2, 2, '2026-09-19 15:30:00', '2026-09-19 18:30:00'),
  (65, 32, 3, 5, '2026-09-19 15:30:00', '2026-09-19 18:30:00'),
  (66, 1, 4, 5, '2026-09-19 18:00:00', '2026-09-19 20:00:00'),
  (67, 12, 6, 5, '2026-09-19 18:00:00', '2026-09-19 19:30:00'),
  (68, 1, 6, 4, '2026-09-19 20:45:00', '2026-09-19 22:45:00'),
  (69, 9, 3, 1, '2026-09-20 15:00:00', '2026-09-20 16:30:00'),
  (70, 28, 2, 2, '2026-09-20 16:45:00', '2026-09-20 18:45:00'),
  (71, 25, 4, 1, '2026-09-20 17:00:00', '2026-09-20 18:00:00'),
  (72, 12, 4, 4, '2026-09-20 18:15:00', '2026-09-20 19:15:00'),
  (73, 10, 6, 1, '2026-09-20 19:45:00', '2026-09-20 21:45:00'),
  (74, 4, 3, 5, '2026-09-20 20:00:00', '2026-09-20 22:00:00'),
  (75, 12, 2, 5, '2026-09-21 12:15:00', '2026-09-21 14:45:00'),
  (76, 2, 2, 2, '2026-09-21 15:00:00', '2026-09-21 16:30:00'),
  (77, 14, 2, 1, '2026-09-21 15:15:00', '2026-09-21 16:15:00'),
  (78, 35, 6, 4, '2026-09-21 17:15:00', '2026-09-21 19:15:00'),
  (79, 1, 5, 5, '2026-09-21 17:30:00', '2026-09-21 18:30:00'),
  (80, 19, 6, 2, '2026-09-21 18:30:00', '2026-09-21 20:30:00'),
  (81, 1, 4, 5, '2026-09-21 20:00:00', '2026-09-21 22:00:00'),
  (82, 4, 3, 3, '2026-09-22 20:15:00', '2026-09-22 22:15:00'),
  (83, 33, 2, 2, '2026-09-23 14:45:00', '2026-09-23 15:45:00'),
  (84, 13, 3, 2, '2026-09-24 11:45:00', '2026-09-24 13:45:00'),
  (85, 18, 2, 1, '2026-09-24 13:00:00', '2026-09-24 15:00:00'),
  (86, 6, 3, 2, '2026-09-24 16:30:00', '2026-09-24 19:00:00'),
  (87, 4, 3, 5, '2026-09-24 17:00:00', '2026-09-24 18:00:00'),
  (88, 1, 4, 4, '2026-09-24 18:15:00', '2026-09-24 19:45:00'),
  (89, 21, 4, 1, '2026-09-24 18:45:00', '2026-09-24 19:45:00'),
  (90, 32, 6, 3, '2026-09-24 19:00:00', '2026-09-24 20:00:00'),
  (91, 17, 3, 4, '2026-09-25 15:00:00', '2026-09-25 17:00:00'),
  (92, 12, 3, 4, '2026-09-25 16:30:00', '2026-09-25 19:30:00'),
  (93, 18, 5, 2, '2026-09-26 12:15:00', '2026-09-26 16:15:00'),
  (94, 20, 3, 1, '2026-09-26 13:15:00', '2026-09-26 14:15:00'),
  (95, 17, 3, 4, '2026-09-26 16:15:00', '2026-09-26 20:15:00'),
  (96, 12, 3, 5, '2026-09-26 16:45:00', '2026-09-26 19:45:00'),
  (97, 20, 4, 1, '2026-09-27 13:00:00', '2026-09-27 14:30:00'),
  (98, 23, 5, 2, '2026-09-27 13:45:00', '2026-09-27 14:45:00'),
  (99, 4, 2, 3, '2026-09-27 14:00:00', '2026-09-27 18:00:00'),
  (100, 14, 2, 2, '2026-09-27 14:00:00', '2026-09-27 17:00:00');
INSERT INTO ocupaciones (id_ocupacion, id_modulo, id_gamemaster, num_jugadores, fecha_inicio, fecha_fin) VALUES
  (101, 23, 3, 1, '2026-09-27 15:15:00', '2026-09-27 19:15:00'),
  (102, 30, 3, 1, '2026-09-27 16:45:00', '2026-09-27 19:45:00'),
  (103, 18, 4, 1, '2026-09-27 18:00:00', '2026-09-27 21:00:00'),
  (104, 4, 6, 5, '2026-09-27 18:15:00', '2026-09-27 19:15:00'),
  (105, 13, 3, 1, '2026-09-27 18:45:00', '2026-09-27 21:15:00'),
  (106, 18, 5, 1, '2026-09-27 21:45:00', '2026-09-27 23:15:00'),
  (107, 4, 2, 5, '2026-09-28 15:00:00', '2026-09-28 16:00:00'),
  (108, 22, 3, 4, '2026-09-28 17:15:00', '2026-09-28 18:45:00'),
  (109, 1, 6, 3, '2026-09-28 18:15:00', '2026-09-28 20:15:00'),
  (110, 22, 5, 4, '2026-09-28 19:30:00', '2026-09-28 21:30:00'),
  (111, 27, 3, 3, '2026-09-29 15:45:00', '2026-09-29 19:45:00'),
  (112, 7, 4, 5, '2026-09-29 16:00:00', '2026-09-29 17:00:00'),
  (113, 17, 6, 4, '2026-09-29 17:15:00', '2026-09-29 20:15:00'),
  (114, 13, 6, 2, '2026-09-29 17:45:00', '2026-09-29 19:45:00'),
  (115, 22, 4, 4, '2026-09-29 18:00:00', '2026-09-29 21:00:00'),
  (116, 21, 6, 1, '2026-09-29 18:15:00', '2026-09-29 20:15:00'),
  (117, 22, 6, 4, '2026-09-29 22:00:00', '2026-09-29 23:00:00'),
  (118, 32, 2, 4, '2026-10-01 14:15:00', '2026-10-01 15:15:00'),
  (119, 7, 2, 4, '2026-10-01 15:00:00', '2026-10-01 16:30:00'),
  (120, 17, 5, 4, '2026-10-01 18:45:00', '2026-10-01 19:45:00'),
  (121, 17, 3, 4, '2026-10-02 15:00:00', '2026-10-02 18:00:00'),
  (122, 1, 3, 5, '2026-10-02 15:15:00', '2026-10-02 17:15:00'),
  (123, 1, 3, 3, '2026-10-02 18:15:00', '2026-10-02 22:15:00'),
  (124, 4, 3, 3, '2026-10-03 15:00:00', '2026-10-03 18:00:00'),
  (125, 7, 2, 5, '2026-10-03 15:15:00', '2026-10-03 17:15:00'),
  (126, 6, 2, 2, '2026-10-03 15:45:00', '2026-10-03 17:15:00'),
  (127, 8, 6, 2, '2026-10-03 17:00:00', '2026-10-03 18:30:00'),
  (128, 27, 5, 2, '2026-10-03 18:00:00', '2026-10-03 21:00:00'),
  (129, 7, 6, 5, '2026-10-03 18:15:00', '2026-10-03 20:15:00'),
  (130, 7, 3, 3, '2026-10-03 21:00:00', '2026-10-03 22:30:00'),
  (131, 19, 3, 2, '2026-10-04 13:30:00', '2026-10-04 15:00:00'),
  (132, 32, 2, 5, '2026-10-04 15:30:00', '2026-10-04 19:30:00'),
  (133, 8, 2, 2, '2026-10-04 16:30:00', '2026-10-04 20:30:00'),
  (134, 21, 2, 1, '2026-10-04 16:30:00', '2026-10-04 18:30:00'),
  (135, 1, 5, 5, '2026-10-04 18:30:00', '2026-10-04 20:30:00'),
  (136, 14, 3, 2, '2026-10-05 12:45:00', '2026-10-05 13:45:00'),
  (137, 2, 2, 1, '2026-10-05 16:45:00', '2026-10-05 18:45:00'),
  (138, 33, 2, 1, '2026-10-06 14:15:00', '2026-10-06 15:15:00'),
  (139, 20, 4, 1, '2026-10-07 17:45:00', '2026-10-07 19:15:00'),
  (140, 4, 4, 5, '2026-10-07 18:15:00', '2026-10-07 21:15:00'),
  (141, 4, 3, 4, '2026-10-08 11:00:00', '2026-10-08 14:00:00'),
  (142, 14, 5, 1, '2026-10-08 18:00:00', '2026-10-08 19:00:00'),
  (143, 1, 5, 4, '2026-10-08 18:30:00', '2026-10-08 20:00:00'),
  (144, 19, 3, 2, '2026-10-08 20:15:00', '2026-10-08 23:15:00'),
  (145, 13, 2, 2, '2026-10-09 14:30:00', '2026-10-09 16:00:00'),
  (146, 17, 4, 4, '2026-10-09 17:30:00', '2026-10-09 19:30:00'),
  (147, 27, 3, 4, '2026-10-09 18:00:00', '2026-10-09 19:00:00'),
  (148, 1, 3, 3, '2026-10-10 13:00:00', '2026-10-10 14:30:00'),
  (149, 19, 2, 2, '2026-10-10 15:45:00', '2026-10-10 17:15:00'),
  (150, 33, 2, 2, '2026-10-10 16:00:00', '2026-10-10 18:00:00');
INSERT INTO ocupaciones (id_ocupacion, id_modulo, id_gamemaster, num_jugadores, fecha_inicio, fecha_fin) VALUES
  (151, 12, 3, 5, '2026-10-10 17:00:00', '2026-10-10 20:00:00'),
  (152, 17, 6, 3, '2026-10-10 17:00:00', '2026-10-10 18:00:00'),
  (153, 27, 3, 2, '2026-10-10 18:00:00', '2026-10-10 20:30:00'),
  (154, 4, 5, 3, '2026-10-10 19:30:00', '2026-10-10 20:30:00'),
  (155, 17, 6, 3, '2026-10-10 19:30:00', '2026-10-10 23:30:00'),
  (156, 1, 3, 5, '2026-10-11 14:00:00', '2026-10-11 15:30:00'),
  (157, 13, 2, 1, '2026-10-11 14:30:00', '2026-10-11 17:00:00'),
  (158, 7, 3, 4, '2026-10-11 18:00:00', '2026-10-11 20:00:00'),
  (159, 4, 6, 3, '2026-10-11 18:30:00', '2026-10-11 20:00:00'),
  (160, 25, 4, 1, '2026-10-11 19:30:00', '2026-10-11 20:30:00'),
  (161, 4, 4, 3, '2026-10-11 20:15:00', '2026-10-11 22:15:00'),
  (162, 7, 6, 3, '2026-10-11 20:30:00', '2026-10-11 22:30:00'),
  (163, 17, 5, 2, '2026-10-12 15:30:00', '2026-10-12 17:30:00'),
  (164, 22, 5, 4, '2026-10-12 18:15:00', '2026-10-12 19:15:00'),
  (165, 28, 2, 2, '2026-10-13 16:00:00', '2026-10-13 19:00:00'),
  (166, 2, 2, 2, '2026-10-13 16:15:00', '2026-10-13 18:15:00'),
  (167, 12, 2, 4, '2026-10-13 16:45:00', '2026-10-13 18:45:00'),
  (168, 27, 3, 3, '2026-10-13 19:00:00', '2026-10-13 21:00:00'),
  (169, 4, 6, 5, '2026-10-13 19:45:00', '2026-10-13 21:45:00'),
  (170, 3, 3, 2, '2026-10-14 11:45:00', '2026-10-14 14:45:00'),
  (171, 10, 3, 1, '2026-10-14 12:30:00', '2026-10-14 14:30:00'),
  (172, 1, 4, 4, '2026-10-14 14:30:00', '2026-10-14 16:00:00'),
  (173, 14, 2, 2, '2026-10-14 15:30:00', '2026-10-14 17:00:00'),
  (174, 37, 3, 1, '2026-10-14 20:15:00', '2026-10-14 23:15:00'),
  (175, 37, 3, 2, '2026-10-15 12:00:00', '2026-10-15 14:00:00'),
  (176, 27, 2, 4, '2026-10-15 14:45:00', '2026-10-15 18:45:00'),
  (177, 27, 5, 4, '2026-10-15 19:15:00', '2026-10-15 20:15:00'),
  (178, 30, 2, 1, '2026-10-17 14:00:00', '2026-10-17 15:00:00'),
  (179, 19, 3, 2, '2026-10-17 14:45:00', '2026-10-17 16:45:00'),
  (180, 12, 2, 4, '2026-10-17 15:15:00', '2026-10-17 16:15:00'),
  (181, 27, 4, 2, '2026-10-17 17:00:00', '2026-10-17 18:30:00'),
  (182, 1, 3, 3, '2026-10-17 18:45:00', '2026-10-17 21:45:00'),
  (183, 22, 3, 4, '2026-10-17 19:30:00', '2026-10-17 22:00:00'),
  (184, 17, 3, 4, '2026-10-17 20:30:00', '2026-10-17 22:00:00'),
  (185, 23, 2, 1, '2026-10-18 15:45:00', '2026-10-18 17:15:00'),
  (186, 5, 3, 2, '2026-10-18 16:15:00', '2026-10-18 19:15:00'),
  (187, 1, 3, 3, '2026-10-18 17:30:00', '2026-10-18 20:00:00'),
  (188, 2, 3, 2, '2026-10-18 17:45:00', '2026-10-18 18:45:00'),
  (189, 17, 4, 3, '2026-10-18 19:45:00', '2026-10-18 20:45:00'),
  (190, 1, 5, 5, '2026-10-18 20:15:00', '2026-10-18 23:15:00'),
  (191, 22, 6, 4, '2026-10-19 17:45:00', '2026-10-19 21:45:00'),
  (192, 6, 4, 1, '2026-10-19 18:00:00', '2026-10-19 19:00:00'),
  (193, 17, 5, 4, '2026-10-19 18:00:00', '2026-10-19 20:00:00'),
  (194, 19, 3, 2, '2026-10-19 18:00:00', '2026-10-19 22:00:00'),
  (195, 1, 4, 5, '2026-10-19 18:30:00', '2026-10-19 22:30:00'),
  (196, 6, 3, 2, '2026-10-20 17:45:00', '2026-10-20 19:45:00'),
  (197, 35, 2, 5, '2026-10-21 13:15:00', '2026-10-21 15:15:00'),
  (198, 28, 5, 1, '2026-10-22 16:15:00', '2026-10-22 20:15:00'),
  (199, 4, 5, 5, '2026-10-22 18:30:00', '2026-10-22 19:30:00'),
  (200, 16, 2, 1, '2026-10-23 11:00:00', '2026-10-23 12:00:00');
INSERT INTO ocupaciones (id_ocupacion, id_modulo, id_gamemaster, num_jugadores, fecha_inicio, fecha_fin) VALUES
  (201, 8, 2, 1, '2026-10-23 11:30:00', '2026-10-23 13:30:00'),
  (202, 1, 3, 5, '2026-10-23 15:00:00', '2026-10-23 17:00:00'),
  (203, 10, 2, 1, '2026-10-23 15:15:00', '2026-10-23 16:15:00'),
  (204, 30, 3, 1, '2026-10-23 15:15:00', '2026-10-23 16:45:00'),
  (205, 27, 2, 4, '2026-10-23 16:45:00', '2026-10-23 18:15:00'),
  (206, 10, 3, 1, '2026-10-23 17:45:00', '2026-10-23 19:45:00'),
  (207, 2, 3, 2, '2026-10-24 13:15:00', '2026-10-24 14:45:00'),
  (208, 1, 2, 5, '2026-10-24 13:45:00', '2026-10-24 14:45:00'),
  (209, 22, 6, 2, '2026-10-24 16:30:00', '2026-10-24 18:00:00'),
  (210, 12, 5, 5, '2026-10-24 18:00:00', '2026-10-24 21:00:00'),
  (211, 13, 3, 2, '2026-10-25 11:45:00', '2026-10-25 14:15:00'),
  (212, 4, 4, 5, '2026-10-25 12:15:00', '2026-10-25 14:15:00'),
  (213, 22, 3, 4, '2026-10-25 12:45:00', '2026-10-25 15:45:00'),
  (214, 1, 2, 5, '2026-10-25 13:00:00', '2026-10-25 14:00:00'),
  (215, 17, 6, 4, '2026-10-25 17:30:00', '2026-10-25 21:30:00'),
  (216, 19, 4, 2, '2026-10-25 17:30:00', '2026-10-25 19:00:00'),
  (217, 7, 3, 4, '2026-10-25 17:45:00', '2026-10-25 19:15:00'),
  (218, 12, 6, 5, '2026-10-25 18:30:00', '2026-10-25 20:30:00'),
  (219, 28, 3, 2, '2026-10-25 19:00:00', '2026-10-25 21:00:00'),
  (220, 13, 3, 2, '2026-10-26 12:30:00', '2026-10-26 13:30:00'),
  (221, 3, 4, 2, '2026-10-26 19:15:00', '2026-10-26 20:15:00'),
  (222, 27, 2, 3, '2026-10-27 15:00:00', '2026-10-27 16:30:00'),
  (223, 4, 3, 5, '2026-10-27 16:45:00', '2026-10-27 18:45:00'),
  (224, 25, 2, 1, '2026-10-28 16:00:00', '2026-10-28 18:00:00'),
  (225, 18, 2, 1, '2026-10-28 16:45:00', '2026-10-28 18:15:00'),
  (226, 17, 5, 3, '2026-10-28 17:00:00', '2026-10-28 19:30:00'),
  (227, 20, 6, 1, '2026-10-28 18:15:00', '2026-10-28 19:15:00'),
  (228, 7, 5, 3, '2026-10-30 14:30:00', '2026-10-30 16:30:00'),
  (229, 27, 2, 4, '2026-10-30 15:00:00', '2026-10-30 16:00:00'),
  (230, 1, 5, 4, '2026-10-30 17:45:00', '2026-10-30 19:15:00'),
  (231, 4, 3, 5, '2026-10-30 18:45:00', '2026-10-30 19:45:00'),
  (232, 18, 2, 2, '2026-10-31 12:15:00', '2026-10-31 16:15:00'),
  (233, 4, 5, 5, '2026-10-31 16:45:00', '2026-10-31 20:45:00'),
  (234, 1, 3, 3, '2026-10-31 19:30:00', '2026-10-31 21:00:00'),
  (235, 7, 4, 5, '2026-10-31 20:15:00', '2026-10-31 22:15:00'),
  (236, 17, 3, 4, '2026-11-01 14:30:00', '2026-11-01 18:30:00'),
  (237, 27, 2, 2, '2026-11-01 14:30:00', '2026-11-01 15:30:00'),
  (238, 1, 2, 3, '2026-11-01 15:00:00', '2026-11-01 16:00:00'),
  (239, 35, 3, 5, '2026-11-01 18:00:00', '2026-11-01 21:00:00'),
  (240, 3, 6, 2, '2026-11-01 19:15:00', '2026-11-01 22:15:00'),
  (241, 9, 4, 2, '2026-11-01 19:30:00', '2026-11-01 20:30:00'),
  (242, 22, 4, 4, '2026-11-02 17:15:00', '2026-11-02 18:15:00'),
  (243, 18, 4, 2, '2026-11-02 18:00:00', '2026-11-02 20:00:00'),
  (244, 22, 6, 4, '2026-11-03 15:00:00', '2026-11-03 16:00:00'),
  (245, 27, 3, 4, '2026-11-03 18:45:00', '2026-11-03 19:45:00'),
  (246, 4, 3, 4, '2026-11-04 16:45:00', '2026-11-04 17:45:00'),
  (247, 12, 4, 4, '2026-11-04 17:00:00', '2026-11-04 20:00:00'),
  (248, 17, 2, 2, '2026-11-05 14:30:00', '2026-11-05 15:30:00'),
  (249, 9, 2, 2, '2026-11-05 16:15:00', '2026-11-05 19:15:00'),
  (250, 28, 2, 2, '2026-11-05 16:30:00', '2026-11-05 17:30:00');

INSERT INTO ocupaciones (id_ocupacion, id_modulo, id_gamemaster, num_jugadores, fecha_inicio, fecha_fin) VALUES
  (251, 18, 5, 2, '2026-11-05 17:15:00', '2026-11-05 21:15:00'),
  (252, 18, 2, 2, '2026-11-06 13:30:00', '2026-11-06 16:30:00'),
  (253, 12, 3, 5, '2026-11-06 15:15:00', '2026-11-06 17:45:00'),
  (254, 4, 2, 3, '2026-11-06 16:45:00', '2026-11-06 17:45:00'),
  (255, 15, 2, 1, '2026-11-07 15:00:00', '2026-11-07 18:00:00'),
  (256, 28, 6, 2, '2026-11-07 18:00:00', '2026-11-07 19:00:00'),
  (257, 28, 4, 2, '2026-11-08 12:00:00', '2026-11-08 13:30:00'),
  (258, 22, 3, 2, '2026-11-08 12:30:00', '2026-11-08 16:30:00'),
  (259, 35, 2, 3, '2026-11-08 13:15:00', '2026-11-08 14:15:00'),
  (260, 36, 3, 2, '2026-11-08 14:30:00', '2026-11-08 16:30:00'),
  (261, 2, 2, 2, '2026-11-08 16:15:00', '2026-11-08 18:15:00'),
  (262, 17, 3, 4, '2026-11-08 17:15:00', '2026-11-08 18:15:00'),
  (263, 27, 6, 3, '2026-11-08 18:30:00', '2026-11-08 19:30:00'),
  (264, 22, 2, 4, '2026-11-09 10:00:00', '2026-11-09 10:30:00'),
  (265, 9, 2, 1, '2026-11-09 10:15:00', '2026-11-09 11:00:00'),
  (266, 1, 3, 5, '2026-11-09 12:10:00', '2026-11-09 13:00:00'),
  (267, 10, 2, 1, '2026-11-09 12:45:00', '2026-11-09 13:00:00'),
  (268, 12, 3, 4, '2026-11-09 13:30:00', '2026-11-09 14:00:00'),
  (269, 17, 6, 3, '2026-11-09 13:50:00', '2026-11-09 14:00:00'),
  (270, 23, 4, 2, '2026-11-09 14:20:00', '2026-11-09 16:00:00'),
  (271, 30, 5, 1, '2026-11-09 14:40:00', '2026-11-09 16:00:00'),
  (272, 32, 6, 5, '2026-11-09 15:05:00', '2026-11-09 17:00:00'),
  (273, 37, 4, 2, '2026-11-09 15:15:00', '2026-11-09 17:00:00');

-- Ocupaciones abiertas ahora mismo (horas relativas a cuando se importa el script)
INSERT INTO ocupaciones (id_ocupacion, id_modulo, id_gamemaster, num_jugadores, fecha_inicio, fecha_fin) VALUES
  (274, 5,  2, 2, NOW() - INTERVAL 40 MINUTE, NULL),
  (275, 18, 3, 2, NOW() - INTERVAL 25 MINUTE, NULL),
  (276, 24, 4, 2, NOW() - INTERVAL 70 MINUTE, NULL),
  (277, 32, 5, 4, NOW() - INTERVAL 15 MINUTE, NULL);

-- Reservas. Las fechas son relativas al día en que se importa el script,
-- así siempre hay reservas pasadas, en curso, próximas y futuras para la demo.
-- TIMESTAMP(fecha, hora) junta un día y una hora en un DATETIME.
INSERT INTO reservas (id_reserva, id_modulo, id_gamemaster, num_jugadores, fecha_inicio, fecha_fin) VALUES
  -- Pasadas (salen en el historial como "Reserva")
  (1,  4,  2, 5, TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '18:00:00'), TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '20:00:00')),
  (2,  17, 3, 4, TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '17:00:00'), TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '19:00:00')),
  (3,  35, 4, 5, TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '20:00:00'), TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '23:00:00')),
  (4,  23, 5, 2, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '16:00:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '17:00:00')),
  (5,  12, 6, 4, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '21:00:00')),
  (6,  28, 2, 2, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '14:00:00')),
  -- En curso ahora mismo: el panel las muestra como "Ocupado"
  (7,  1,  3, 5, NOW() - INTERVAL 30 MINUTE, NOW() + INTERVAL 90 MINUTE),
  (8,  33, 2, 2, NOW() - INTERVAL 10 MINUTE, NOW() + INTERVAL 50 MINUTE),
  -- Empiezan en las próximas horas: el panel las muestra como "Reservado"
  (9,  22, 4, 3, NOW() + INTERVAL 2 HOUR, NOW() + INTERVAL 4 HOUR),
  (10, 36, 2, 2, NOW() + INTERVAL 3 HOUR, NOW() + INTERVAL 5 HOUR),
  -- Futuras
  (11, 4,  2, 4, TIMESTAMP(CURDATE() + INTERVAL 1 DAY, '17:00:00'), TIMESTAMP(CURDATE() + INTERVAL 1 DAY, '19:00:00')),
  (12, 4,  3, 5, TIMESTAMP(CURDATE() + INTERVAL 1 DAY, '19:00:00'), TIMESTAMP(CURDATE() + INTERVAL 1 DAY, '22:00:00')),
  (13, 18, 5, 2, TIMESTAMP(CURDATE() + INTERVAL 2 DAY, '16:00:00'), TIMESTAMP(CURDATE() + INTERVAL 2 DAY, '18:00:00')),
  (14, 32, 6, 5, TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '20:00:00'), TIMESTAMP(CURDATE() + INTERVAL 3 DAY, '23:00:00')),
  (15, 25, 4, 1, TIMESTAMP(CURDATE() + INTERVAL 5 DAY, '11:00:00'), TIMESTAMP(CURDATE() + INTERVAL 5 DAY, '12:00:00')),
  (16, 13, 2, 2, TIMESTAMP(CURDATE() + INTERVAL 7 DAY, '18:00:00'), TIMESTAMP(CURDATE() + INTERVAL 7 DAY, '20:00:00'));
