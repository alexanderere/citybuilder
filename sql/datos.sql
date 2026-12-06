-- =====================================================
-- CITYbuilder - datos.sql
-- Catálogo inicial de tipos de edificio (según la planeación).
-- Importar DESPUÉS de schema.sql, en la misma base "citybuilder".
-- Los nombres de imagen deben coincidir con los archivos de la carpeta img/.
-- =====================================================

USE citybuilder;

INSERT INTO tipos_edificio (nombre, categoria, costo, ingreso_por_min, imagen) VALUES
  ('Puesto de tacos', 'negocio',  500.00,   30.00, 'tacos.png'),
  ('Pizzería',        'negocio', 1500.00,  100.00, 'pizzeria.png'),
  ('Tienda',          'negocio', 3000.00,  220.00, 'tienda.png'),
  ('Cine',            'negocio', 8000.00,  650.00, 'cine.png'),
  ('Banco',           'negocio', 15000.00, 1300.00, 'banco.png'),
  ('Casa',            'relleno',  300.00,    0.00, 'casa.png'),
  ('Parque',          'relleno',  200.00,    0.00, 'parque.png'),
  ('Árbol',           'relleno',   50.00,    0.00, 'arbol.png');

-- Ciudad de prueba (opcional): quita los "--" de la línea siguiente si la quieres.
-- INSERT INTO ciudades (nombre) VALUES ('Ciudad de Prueba');

