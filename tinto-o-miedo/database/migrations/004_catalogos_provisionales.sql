-- 004: catálogos iniciales PROVISIONALES (D-041 y D-042).
-- Ciudades: muestra mínima de Colombia escrita a mano, no datos GeoNames.
-- Se reemplaza con bin/import-geonames.php cuando se apruebe la carga.
-- Intereses: lista propuesta para el piloto, editable antes de aprobar el MVP.

INSERT INTO cities (name, name_es, search_name, country_code, country_name, admin1_name, timezone, source) VALUES
('Bogotá', 'Bogotá', 'bogota', 'CO', 'Colombia', 'Bogotá D.C.', 'America/Bogota', 'seed'),
('Medellín', 'Medellín', 'medellin', 'CO', 'Colombia', 'Antioquia', 'America/Bogota', 'seed'),
('Cali', 'Cali', 'cali', 'CO', 'Colombia', 'Valle del Cauca', 'America/Bogota', 'seed'),
('Barranquilla', 'Barranquilla', 'barranquilla', 'CO', 'Colombia', 'Atlántico', 'America/Bogota', 'seed'),
('Cartagena', 'Cartagena', 'cartagena', 'CO', 'Colombia', 'Bolívar', 'America/Bogota', 'seed'),
('Cúcuta', 'Cúcuta', 'cucuta', 'CO', 'Colombia', 'Norte de Santander', 'America/Bogota', 'seed'),
('Bucaramanga', 'Bucaramanga', 'bucaramanga', 'CO', 'Colombia', 'Santander', 'America/Bogota', 'seed'),
('Pereira', 'Pereira', 'pereira', 'CO', 'Colombia', 'Risaralda', 'America/Bogota', 'seed'),
('Santa Marta', 'Santa Marta', 'santa marta', 'CO', 'Colombia', 'Magdalena', 'America/Bogota', 'seed'),
('Ibagué', 'Ibagué', 'ibague', 'CO', 'Colombia', 'Tolima', 'America/Bogota', 'seed'),
('Villavicencio', 'Villavicencio', 'villavicencio', 'CO', 'Colombia', 'Meta', 'America/Bogota', 'seed'),
('Pasto', 'Pasto', 'pasto', 'CO', 'Colombia', 'Nariño', 'America/Bogota', 'seed'),
('Manizales', 'Manizales', 'manizales', 'CO', 'Colombia', 'Caldas', 'America/Bogota', 'seed'),
('Neiva', 'Neiva', 'neiva', 'CO', 'Colombia', 'Huila', 'America/Bogota', 'seed'),
('Armenia', 'Armenia', 'armenia', 'CO', 'Colombia', 'Quindío', 'America/Bogota', 'seed'),
('Montería', 'Montería', 'monteria', 'CO', 'Colombia', 'Córdoba', 'America/Bogota', 'seed'),
('Popayán', 'Popayán', 'popayan', 'CO', 'Colombia', 'Cauca', 'America/Bogota', 'seed'),
('Valledupar', 'Valledupar', 'valledupar', 'CO', 'Colombia', 'Cesar', 'America/Bogota', 'seed'),
('Sincelejo', 'Sincelejo', 'sincelejo', 'CO', 'Colombia', 'Sucre', 'America/Bogota', 'seed'),
('Tunja', 'Tunja', 'tunja', 'CO', 'Colombia', 'Boyacá', 'America/Bogota', 'seed'),
('Riohacha', 'Riohacha', 'riohacha', 'CO', 'Colombia', 'La Guajira', 'America/Bogota', 'seed'),
('Florencia', 'Florencia', 'florencia', 'CO', 'Colombia', 'Caquetá', 'America/Bogota', 'seed'),
('Quibdó', 'Quibdó', 'quibdo', 'CO', 'Colombia', 'Chocó', 'America/Bogota', 'seed'),
('Yopal', 'Yopal', 'yopal', 'CO', 'Colombia', 'Casanare', 'America/Bogota', 'seed'),
('Envigado', 'Envigado', 'envigado', 'CO', 'Colombia', 'Antioquia', 'America/Bogota', 'seed'),
('Bello', 'Bello', 'bello', 'CO', 'Colombia', 'Antioquia', 'America/Bogota', 'seed'),
('Soacha', 'Soacha', 'soacha', 'CO', 'Colombia', 'Cundinamarca', 'America/Bogota', 'seed'),
('Chía', 'Chía', 'chia', 'CO', 'Colombia', 'Cundinamarca', 'America/Bogota', 'seed'),
('Zipaquirá', 'Zipaquirá', 'zipaquira', 'CO', 'Colombia', 'Cundinamarca', 'America/Bogota', 'seed'),
('Palmira', 'Palmira', 'palmira', 'CO', 'Colombia', 'Valle del Cauca', 'America/Bogota', 'seed');

INSERT INTO interests (slug, label, sort_order) VALUES
('cafe', 'Café de especialidad', 10),
('libros', 'Libros', 20),
('musica', 'Música', 30),
('cine', 'Cine y series', 40),
('deporte', 'Deporte', 50),
('caminar', 'Caminar', 60),
('viajes', 'Viajes', 70),
('idiomas', 'Idiomas', 80),
('tecnologia', 'Tecnología', 90),
('arte', 'Arte y diseño', 100),
('cocina', 'Cocina', 110),
('naturaleza', 'Naturaleza', 120),
('emprender', 'Emprendimiento', 130),
('juegos', 'Juegos de mesa', 140),
('fotografia', 'Fotografía', 150),
('historia', 'Historia', 160)
