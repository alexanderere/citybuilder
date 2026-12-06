<?php
// renombrar.php: procesa el formulario "Renombrar" de edificios.php (la U del CRUD).
// Qué hace: valida el nombre nuevo, comprueba que el edificio sea de la
// ciudad indicada y actualiza su nombre.
// Por qué: el jugador solo puede cambiar el nombre de SUS edificios. Si el
// nombre no es válido, no se toca la base y se conserva el nombre anterior.

require_once __DIR__ . '/funciones.php';

// Vuelve a la lista de edificios de la ciudad con un código de mensaje.
// Solo se llama con un id_ciudad ya validado (un entero).
function volver_a_edificios(int $id_ciudad, string $codigo): void
{
    redirigir('../edificios.php?id=' . $id_ciudad . '&msg=' . $codigo);
}

// ===== Paso 1: solo POST =====
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('../index.php');
}

// ===== Paso 2: validar los datos =====
$id_ciudad   = leer_entero_post('id_ciudad', 1);
$id_edificio = leer_entero_post('id_edificio', 1);

// Sin id_ciudad válido no hay página de ciudad a la cual volver.
if ($id_ciudad === null) {
    redirigir('../index.php?msg=ciudad_no_existe');
}

if ($id_edificio === null) {
    volver_a_edificios($id_ciudad, 'datos_invalidos');
}

// Nombre: is_string descarta arreglos (nombre[]=x); trim quita espacios
// al inicio y al final, así que "   " cuenta como vacío.
$nombre = (isset($_POST['nombre']) && is_string($_POST['nombre']))
    ? trim($_POST['nombre'])
    : '';

if ($nombre === '') {
    volver_a_edificios($id_ciudad, 'nombre_edificio_vacio');
}

// mb_strlen cuenta letras reales ("ñ" y "é" cuentan 1, no 2).
if (mb_strlen($nombre, 'UTF-8') > 40) {
    volver_a_edificios($id_ciudad, 'nombre_invalido');
}

// Solo con datos válidos nos conectamos a la base de datos.
require_once __DIR__ . '/conexion.php';

$codigo_final = 'renombrado';

try {
    // ===== Paso 3: ¿el edificio pertenece a esta ciudad? =====
    // Si alguien cambia el id_ciudad desde F12, esta consulta no encuentra nada.
    $consulta = $conexion->prepare(
        'SELECT id_edificio FROM edificios WHERE id_edificio = ? AND id_ciudad = ?'
    );
    $consulta->bind_param('ii', $id_edificio, $id_ciudad);
    $consulta->execute();
    $existe = $consulta->get_result()->fetch_assoc();
    $consulta->close();

    if ($existe === null) {
        // No se distingue "no existe" de "es de otra ciudad".
        volver_a_edificios($id_ciudad, 'accion_no_permitida');
    }

    // ===== Paso 4: actualizar el nombre =====
    // El nombre va como parámetro (?), nunca pegado al SQL.
    // El WHERE repite la pertenencia: doble protección.
    $consulta = $conexion->prepare(
        'UPDATE edificios SET nombre = ? WHERE id_edificio = ? AND id_ciudad = ?'
    );
    $consulta->bind_param('sii', $nombre, $id_edificio, $id_ciudad);
    $consulta->execute();
    $consulta->close();

} catch (mysqli_sql_exception $excepcion) {
    error_log('CITYbuilder - renombrar: ' . $excepcion->getMessage());
    $codigo_final = 'error_servidor';
}

// ===== Redirect final (303) =====
volver_a_edificios($id_ciudad, $codigo_final);