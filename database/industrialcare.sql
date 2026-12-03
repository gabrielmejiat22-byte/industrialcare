-- ============================================================================
-- BASE DE DATOS: IndustrialCare (Enfoque: Industria del Calzado)
-- Motor: MariaDB / MySQL (XAMPP)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS industrialcare
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_general_ci;

USE industrialcare;

-- Limpieza previa en orden inverso de dependencias (útil si necesitas reimportar)
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS mantenimientos;
DROP TABLE IF EXISTS equipos;
DROP TABLE IF EXISTS areas;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS roles;
SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================================
-- 1. TABLA: roles
-- Define los niveles de acceso (Administrador, Supervisor, Técnico)
-- ============================================================================
CREATE TABLE roles (
    id_rol INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(30) NOT NULL UNIQUE,
    descripcion VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

-- ============================================================================
-- 2. TABLA: usuarios
-- Almacena a los empleados que ingresan al sistema
-- ============================================================================
CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    id_rol INT NOT NULL,
    nombre_completo VARCHAR(100) NOT NULL,
    correo VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_usuarios_rol
        FOREIGN KEY (id_rol) REFERENCES roles(id_rol)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================================
-- 3. TABLA: areas
-- Áreas productivas de la fábrica de calzado
-- ============================================================================
CREATE TABLE areas (
    id_area INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(60) NOT NULL UNIQUE,
    descripcion VARCHAR(200)
) ENGINE=InnoDB;

-- ============================================================================
-- 4. TABLA: equipos
-- Maquinaria industrial con código QR único para consulta rápida
-- ============================================================================
CREATE TABLE equipos (
    id_equipo INT AUTO_INCREMENT PRIMARY KEY,
    id_area INT NOT NULL,
    codigo_interno VARCHAR(30) NOT NULL UNIQUE,
    codigo_qr VARCHAR(64) NOT NULL UNIQUE,
    nombre VARCHAR(100) NOT NULL,
    marca VARCHAR(60) NOT NULL,
    modelo VARCHAR(60) NOT NULL,
    numero_serie VARCHAR(80) NOT NULL UNIQUE,
    fecha_adquisicion DATE NOT NULL,
    estado ENUM('Operativo', 'En Mantenimiento', 'Fuera de Servicio') NOT NULL DEFAULT 'Operativo',
    descripcion TEXT,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_equipos_estado (estado),
    CONSTRAINT fk_equipos_area
        FOREIGN KEY (id_area) REFERENCES areas(id_area)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================================
-- 5. TABLA: mantenimientos
-- Historial y programación de mantenimientos preventivos y correctivos
-- ============================================================================
CREATE TABLE mantenimientos (
    id_mantenimiento INT AUTO_INCREMENT PRIMARY KEY,
    id_equipo INT NOT NULL,
    id_tecnico INT NOT NULL,
    tipo ENUM('Preventivo', 'Correctivo') NOT NULL,
    prioridad ENUM('Baja', 'Media', 'Alta', 'Crítica') NOT NULL DEFAULT 'Media',
    descripcion_falla TEXT NOT NULL,
    diagnostico TEXT,
    actividades_realizadas TEXT,
    costo DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    fecha_programada DATE NOT NULL,
    fecha_finalizacion DATE NULL,
    estado ENUM('Pendiente', 'En Proceso', 'Completado', 'Cancelado') NOT NULL DEFAULT 'Pendiente',
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_mant_estado_fecha (estado, fecha_programada),
    CONSTRAINT fk_mant_equipo
        FOREIGN KEY (id_equipo) REFERENCES equipos(id_equipo)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_mant_tecnico
        FOREIGN KEY (id_tecnico) REFERENCES usuarios(id_usuario)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ============================================================================
-- DATOS DE PRUEBA REALISTAS (FÁBRICA DE CALZADO)
-- ============================================================================

-- Roles iniciales
INSERT INTO roles (nombre, descripcion) VALUES
('Administrador', 'Control total del sistema, usuarios, maquinaria y reportes.'),
('Supervisor', 'Gestiona maquinaria, programa mantenimientos y consulta reportes.'),
('Técnico', 'Consulta equipos vía QR y registra trabajos de mantenimiento asignados.');

-- Usuarios de prueba
-- NOTA: Todos usan el hash bcrypt correspondiente a la contraseña: password
INSERT INTO usuarios (id_rol, nombre_completo, correo, password_hash) VALUES
(1, 'Carlos Mendoza', 'admin@industrialcare.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(2, 'Laura Gómez', 'supervisor@industrialcare.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(3, 'Roberto Sánchez', 'tecnico1@industrialcare.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
(3, 'Miguel Ángel Torres', 'tecnico2@industrialcare.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Áreas de producción de calzado
INSERT INTO areas (nombre, descripcion) VALUES
('Corte', 'Área de troquelado y corte de pieles y materiales sintéticos.'),
('Pespunte', 'Área de costura, unión de piezas y rebajado de cortes.'),
('Montado', 'Área de conformado del corte sobre la horma.'),
('Ensuelado', 'Área de pegado, prensado e inyección de suelas.'),
('Adorno y Empaque', 'Área de limpieza, pulido, control de calidad y empaque final.');

-- Maquinaria real de fábrica de calzado
INSERT INTO equipos (id_area, codigo_interno, codigo_qr, nombre, marca, modelo, numero_serie, fecha_adquisicion, estado, descripcion) VALUES
(1, 'COR-001', 'IC-QR-COR001', 'Troqueladora Hidráulica de Brazo', 'Atom', 'SE 20C', 'ATM-2021-8841', '2021-03-15', 'Operativo', 'Troqueladora de 20 toneladas para corte de piel vacuna.'),
(2, 'PES-001', 'IC-QR-PES001', 'Máquina de Pespunte de Poste', 'Juki', 'PLC-2760', 'JUK-2022-4510', '2022-06-10', 'Operativo', 'Máquina de costura de doble aguja para cortes de bota.'),
(3, 'MON-001', 'IC-QR-MON001', 'Montadora de Puntas Automática', 'Cerim', 'K78', 'CRM-2020-1192', '2020-11-02', 'En Mantenimiento', 'Montadora computarizada de puntas con inyección de termoplástico.'),
(4, 'ENS-001', 'IC-QR-ENS001', 'Prensa Hidráulica de Pegado', 'Ellegi', 'P-400', 'ELG-2019-7730', '2019-08-20', 'Fuera de Servicio', 'Prensa universal de membrana para pegado de suela.'),
(4, 'ENS-002', 'IC-QR-ENS002', 'Horno de Reactivado Infrarrojo', 'Anzani', 'HR-120', 'ANZ-2023-0912', '2023-01-18', 'Operativo', 'Túnel de reactivado de adhesivos para suela y corte.');

-- Mantenimientos (mezcla de completados, pendientes, atrasados y en proceso)
INSERT INTO mantenimientos (id_equipo, id_tecnico, tipo, prioridad, descripcion_falla, diagnostico, actividades_realizadas, costo, fecha_programada, fecha_finalizacion, estado) VALUES
(1, 3, 'Preventivo', 'Media', 'Cambio periódico de aceite hidráulico y revisión de presión.', 'Nivel de aceite bajo y filtro saturado.', 'Se reemplazó aceite ISO 68 y filtro hidráulico; presión calibrada.', 1850.00, '2026-10-15', '2026-10-15', 'Completado'),
(2, 4, 'Preventivo', 'Baja', 'Lubricación general, ajuste de tensión de hilo y limpieza de garfio.', 'Desgaste normal por uso.', 'Limpieza con aire comprimido, lubricación y ajuste de tensión.', 450.00, '2026-11-01', '2026-11-01', 'Completado'),
(3, 3, 'Correctivo', 'Alta', 'Fuga de adhesivo termoplástico en boquilla inyectora.', 'Empaque térmico dañado y sensor de temperatura descalibrado.', 'Desarmado de cabezal en curso, pendiente cambio de sello.', 3200.00, '2026-11-20', NULL, 'En Proceso'),
(4, 4, 'Correctivo', 'Crítica', 'La membrana neumática perdió presión y no sella el calzado.', 'Fisura en membrana principal de caucho.', NULL, 5400.00, '2026-11-18', NULL, 'Pendiente'),
(5, 3, 'Preventivo', 'Media', 'Revisión de resistencias infrarrojas y calibración de banda.', NULL, NULL, 900.00, '2026-12-10', NULL, 'Pendiente');