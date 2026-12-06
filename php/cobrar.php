<?php
// cobrar.php: procesa el botón "Cobrar" de un edificio.
// Qué hace: dentro de UNA transacción calcula el ingreso acumulado del
// edificio, se lo suma al dinero de la ciudad, reinicia su contador de
// cobro y guarda una transacción de tipo 'ingreso'.
// Por qué: el monto lo calcula SOLO el servidor. Si el formulario trae un
// campo "monto" (por ejemplo, manipulado desde F12), este script no lo lee.

require_once __DIR__ . '/funciones.php';

// Páginas a las que se puede volver (lista fija: nunca se usa texto del usuario).
const PAGINAS_ORIGEN = [
    'mapa'      => 'mapa.php',
    'edificios' => 'edificios.php',
];

// Redirige a la página de origen de la ciudad con un código de mensaje.
// Solo se llama con un id_ciudad ya validado y una página de la lista fija.
function volver(int $id_ciudad, string $pagina, string $codigo): void
{
    redirigir('../' . $pagina . '?id=' . $id_ciudad . '&msg=' . $codigo);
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

// Página de origen: solo vale lo que esté en la lista fija; si no, edificios.php.
$origen = $_POST['origen'] ?? '';
$pagina = (is_string($origen) && isset(PAGINAS_ORIGEN[$origen]))
    ? PAGINAS_ORIGEN[$origen]
    : PAGINAS_ORIGEN['edificios'];

if ($id_edificio === null) {
    volver($id_ciudad, $pagina, 'datos_invalidos');
}

require_once __DIR__ . '/conexion.php';
$meta_lograda = false; // ¿este cobro hizo cruzar la meta?
$codigo_final = 'cobrado';

try {
    // ===== Paso 3: iniciar la transacción =====
    $conexion->begin_transaction();

    // ===== Paso 4: leer el edificio con su tipo y BLOQUEARLO =====
    // WHERE id_edificio = ? AND id_ciudad = ? comprueba que el edificio es de
    // ESTA ciudad. Si alguien cambia el id_ciudad, la consulta no encuentra nada.
    // TIMESTAMPDIFF usa el reloj de MySQL (el mismo que guardó ultimo_cobro),
    // igual que edificios.php, para que lo que ves coincida con lo que se cobra.
    // FOR UPDATE: una segunda petición simultánea espera aquí hasta que esta termine.
    $consulta = $conexion->prepare(
        'SELECT t.ingreso_por_min,
                TIMESTAMPDIFF(SECOND, e.ultimo_cobro, NOW()) AS segundos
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
        $conexion->rollback();
        volver($id_ciudad, $pagina, 'accion_no_permitida');
    }

    // ===== Paso 5: calcular el monto (solo en el servidor) =====
    // calcular_pendiente() ya aplica el tope de 30 minutos y el floor().
    $monto = calcular_pendiente((int) $fila['segundos'], (float) $fila['ingreso_por_min']);

    // ===== Paso 6: ¿hay algo que cobrar? =====
    // Cubre los edificios de relleno (ingreso 0) y los cobros hechos hace segundos.
    if ($monto <= 0) {
        $conexion->rollback();
        volver($id_ciudad, $pagina, 'nada_que_cobrar');
    }

    // ===== Paso 7: sumar el dinero a la ciudad =====
    $consulta = $conexion->prepare(
        'UPDATE ciudades SET dinero = dinero + ? WHERE id_ciudad = ?'
    );
    $consulta->bind_param('di', $monto, $id_ciudad);
    $consulta->execute();
    $consulta->close();

    // ===== Paso 7B: ¿con este dinero se alcanzó la meta? =====
// Misma transacción: si algo falla después, también se deshace.
$meta_lograda = marcar_meta_si_corresponde($conexion, $id_ciudad);

    // ===== Paso 8: reiniciar el contador de cobro del edificio =====
    $consulta = $conexion->prepare(
        'UPDATE edificios SET ultimo_cobro = NOW() WHERE id_edificio = ? AND id_ciudad = ?'
    );
    $consulta->bind_param('ii', $id_edificio, $id_ciudad);
    $consulta->execute();
    $consulta->close();

    // ===== Paso 9: registrar la transacción de ingreso =====
    $consulta = $conexion->prepare(
        "INSERT INTO transacciones (id_ciudad, id_edificio, tipo, monto)
         VALUES (?, ?, 'ingreso', ?)"
    );
    $consulta->bind_param('iid', $id_ciudad, $id_edificio, $monto);
    $consulta->execute();
    $consulta->close();

    // ===== Paso 10: guardar todo de forma definitiva =====
    $conexion->commit();
    if ($meta_lograda) {
    $codigo_final = 'meta_alcanzada';
}

} catch (mysqli_sql_exception $excepcion) {
    try {
        $conexion->rollback();
    } catch (mysqli_sql_exception $otra) {
        error_log('CITYbuilder - cobrar (rollback): ' . $otra->getMessage());
    }
    error_log('CITYbuilder - cobrar: ' . $excepcion->getMessage());
    $codigo_final = 'error_servidor';
}

// ===== Redirect final (303): el F5 repite un GET, nunca el POST =====
volver($id_ciudad, $pagina, $codigo_final);

