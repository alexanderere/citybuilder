<?php
// vender.php: procesa el botón "Vender" de un edificio (la D del CRUD).
// Qué hace: dentro de UNA transacción calcula el reembolso (50 % del costo),
// lo suma al dinero de la ciudad, guarda la transacción de tipo 'venta' y
// al final borra el edificio.
// Por qué: el reembolso lo calcula SOLO el servidor y sale del costo guardado
// en la base de datos. Si algo falla, rollback() deja todo como estaba.

require_once __DIR__ . '/funciones.php';

// Páginas a las que se puede volver (lista fija: nunca se usa texto del usuario).
const ORIGENES_VENTA = [
    'mapa'      => 'mapa.php',
    'edificios' => 'edificios.php',
];

// Redirige a la página de origen con un código de mensaje.
// Solo se llama con un id_ciudad ya validado y una página de la lista fija.
function volver_tras_vender(int $id_ciudad, string $pagina, string $codigo): void
{
    redirigir('../' . $pagina . '?id=' . $id_ciudad . '&msg=' . $codigo);
}

// ===== Paso 1: solo POST y validar los datos =====
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('../index.php');
}

$id_ciudad   = leer_entero_post('id_ciudad', 1);
$id_edificio = leer_entero_post('id_edificio', 1);

// Sin id_ciudad válido no hay página de ciudad a la cual volver.
if ($id_ciudad === null) {
    redirigir('../index.php?msg=ciudad_no_existe');
}

// Página de origen: solo vale lo que esté en la lista fija; si no, edificios.php.
$origen = $_POST['origen'] ?? '';
$pagina = (is_string($origen) && isset(ORIGENES_VENTA[$origen]))
    ? ORIGENES_VENTA[$origen]
    : ORIGENES_VENTA['edificios'];

if ($id_edificio === null) {
    volver_tras_vender($id_ciudad, $pagina, 'datos_invalidos');
}

require_once __DIR__ . '/conexion.php';

$codigo_final = 'vendido';

try {
    // ===== Paso 2: iniciar la transacción =====
    $conexion->begin_transaction();

    // ===== Paso 3: leer el edificio con su tipo y BLOQUEARLO =====
    // AND id_ciudad = ? comprueba que el edificio es de ESTA ciudad.
    // FOR UPDATE: si otra pestaña intenta vender el mismo edificio a la vez,
    // espera aquí; cuando entre, el edificio ya no existirá.
    $consulta = $conexion->prepare(
        'SELECT t.costo
         FROM edificios e
         INNER JOIN tipos_edificio t ON t.id_tipo = e.id_tipo
         WHERE e.id_edificio = ? AND e.id_ciudad = ?
         FOR UPDATE'
    );
    $consulta->bind_param('ii', $id_edificio, $id_ciudad);
    $consulta->execute();
    $fila = $consulta->get_result()->fetch_assoc();
    $consulta->close();

    if ($fila === null) {
        // No se distingue "no existe" de "es de otra ciudad" ni "ya se vendió".
        $conexion->rollback();
        volver_tras_vender($id_ciudad, $pagina, 'accion_no_permitida');
    }

    // ===== Paso 4: calcular el reembolso (solo en el servidor) =====
    // El costo sale de la base de datos; el porcentaje, de la constante.
    $reembolso = round((float) $fila['costo'] * PORCENTAJE_VENTA, 2);

    // ===== Paso 5: sumar el reembolso al dinero de la ciudad =====
    $consulta = $conexion->prepare(
        'UPDATE ciudades SET dinero = dinero + ? WHERE id_ciudad = ?'
    );
    $consulta->bind_param('di', $reembolso, $id_ciudad);
    $consulta->execute();
    $consulta->close();

    // ===== Paso 6: registrar la transacción de venta =====
    // Va ANTES del DELETE: mientras el edificio exista, id_edificio es una
    // llave foránea válida.
    $consulta = $conexion->prepare(
        "INSERT INTO transacciones (id_ciudad, id_edificio, tipo, monto)
         VALUES (?, ?, 'venta', ?)"
    );
    $consulta->bind_param('iid', $id_ciudad, $id_edificio, $reembolso);
    $consulta->execute();
    $consulta->close();

    // ===== Paso 7: borrar el edificio =====
    // La llave foránea ON DELETE SET NULL deja id_edificio = NULL en TODAS
    // sus transacciones (compra, ingresos y esta venta): el historial se conserva.
    $consulta = $conexion->prepare(
        'DELETE FROM edificios WHERE id_edificio = ? AND id_ciudad = ?'
    );
    $consulta->bind_param('ii', $id_edificio, $id_ciudad);
    $consulta->execute();
    $consulta->close();

    // ===== Paso 8: guardar todo de forma definitiva =====
    $conexion->commit();

} catch (mysqli_sql_exception $excepcion) {
    try {
        $conexion->rollback();
    } catch (mysqli_sql_exception $otra) {
        error_log('CITYbuilder - vender (rollback): ' . $otra->getMessage());
    }
    error_log('CITYbuilder - vender: ' . $excepcion->getMessage());
    $codigo_final = 'error_servidor';
}

// ===== Redirect final (303): el F5 repite un GET, nunca el POST =====
volver_tras_vender($id_ciudad, $pagina, $codigo_final);