<?php
// cargar_ciudad.php: procesa los formularios "Continuar partida" y
// "Tengo un número de ciudad" de index.php.
// Qué hace: comprueba que el id sea válido y que la ciudad exista en la
// base de datos; si existe, manda al mapa; si no, regresa a la portada.
// Por qué: el id viene de localStorage o lo escribe el jugador, y ambos se
// pueden manipular. Solo la base de datos dice si una ciudad existe de verdad.

require_once __DIR__ . '/funciones.php';

// 1) Solo POST. Si alguien abre este archivo escribiendo la dirección (GET),
//    lo mandamos a la portada.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('../index.php');
}

// 2) Validar que id_ciudad sea un entero positivo (1, 2, 3...).
//    Si es "abc", "-3" o viene vacío, validar_id_ciudad devuelve null.
$id_ciudad = validar_id_ciudad($_POST['id_ciudad'] ?? null);

if ($id_ciudad === null) {
    // Un id con formato raro se trata igual que una ciudad inexistente.
    redirigir('../index.php?msg=ciudad_no_existe');
}

// 3) Solo con un id válido nos conectamos a la base de datos.
require_once __DIR__ . '/conexion.php';

try {
    // buscar_ciudad (de funciones.php) usa una consulta preparada.
    $ciudad = buscar_ciudad($conexion, $id_ciudad);
} catch (mysqli_sql_exception $excepcion) {
    error_log('CITYbuilder - cargar_ciudad: ' . $excepcion->getMessage());
    redirigir('../index.php?msg=error_servidor');
}

// 4) Decidir a dónde ir.
if ($ciudad === null) {
    redirigir('../index.php?msg=ciudad_no_existe');
}

// La ciudad existe: se usa $id_ciudad (entero ya validado), no el texto original.
redirigir('../mapa.php?id=' . $id_ciudad);