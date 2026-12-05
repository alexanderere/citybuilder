<?php
// crear_ciudad.php: procesa el formulario "Nueva ciudad" de index.php.
// Qué hace: valida el nombre, inserta la ciudad (el dinero toma el valor
// por defecto de $5,000 definido en la tabla) y redirige al mapa.
// Por qué: es un script que solo procesa y redirige; nunca imprime HTML.
// Así, si el jugador presiona F5 en el mapa, no se vuelve a crear otra ciudad.

require_once __DIR__ . '/funciones.php';

// 1) Solo se acepta POST. Si alguien abre este archivo escribiendo la
//    dirección en el navegador (GET), lo mandamos a la portada.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('../index.php');
}

// 2) Leer el nombre. is_string descarta casos raros como nombre[]=x
//    (un arreglo); trim quita espacios al inicio y al final.
$nombre = (isset($_POST['nombre']) && is_string($_POST['nombre']))
    ? trim($_POST['nombre'])
    : '';

// 3) Validar en el servidor (las reglas del HTML se pueden saltar).
if ($nombre === '') {
    redirigir('../index.php?msg=nombre_ciudad_vacio');
}

// mb_strlen cuenta letras reales; strlen contaría "ñ" y "é" como 2.
if (mb_strlen($nombre, 'UTF-8') > 40) {
    redirigir('../index.php?msg=nombre_invalido');
}

// 4) Solo si el nombre es válido nos conectamos a la base de datos.
require_once __DIR__ . '/conexion.php';

try {
    // Consulta preparada: el nombre va como parámetro (?), nunca pegado
    // al texto SQL. Así no hay inyección SQL aunque escriban comillas.
    // No se menciona "dinero": la tabla le pone 5000.00 por defecto.
    $consulta = $conexion->prepare('INSERT INTO ciudades (nombre) VALUES (?)');
    $consulta->bind_param('s', $nombre);
    $consulta->execute();

    // insert_id es el id_ciudad que MySQL acaba de asignar (AUTO_INCREMENT).
    $id_nueva = (int) $conexion->insert_id;
    $consulta->close();

} catch (mysqli_sql_exception $excepcion) {
    // El detalle técnico va al registro del servidor, no a la pantalla.
    error_log('CITYbuilder - crear_ciudad: ' . $excepcion->getMessage());
    redirigir('../index.php?msg=error_servidor');
}

// 5) Todo salió bien: redirect 303 al mapa con la ciudad nueva.
//    El "../" sale de la carpeta php/ hacia la raíz del proyecto.
redirigir('../mapa.php?id=' . $id_nueva . '&msg=ciudad_creada');