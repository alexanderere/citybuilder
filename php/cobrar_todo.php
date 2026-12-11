<?php
// cobrar_todo.php: procesa el botón "Cobrar todo" de edificios.php.
// Qué hace: dentro de UNA transacción calcula el ingreso pendiente de cada
// edificio de la ciudad, suma el total al dinero, reinicia el contador de
// cobro de los que tenían algo y guarda un 'ingreso' por cada edificio.
// Por qué: el monto lo calcula SOLO el servidor, con la misma función
// calcular_pendiente() que usa cobrar.php. El formulario no manda ningún monto.

require_once __DIR__ . '/funciones.php';

// Páginas a las que se puede volver (lista fija: nunca se usa texto del usuario).
const ORIGENES_COBRO_TODO = [
    'mapa'      => 'mapa.php',
    'edificios' => 'edificios.php',
];

function volver_tras_cobrar_todo(int $id_ciudad, string $pagina, string $codigo): void
{
    redirigir('../' . $pagina . '?id=' . $id_ciudad . '&msg=' . $codigo);
}

// ===== Paso 1: solo POST y validar los datos =====
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('../index.php');
}

$id_ciudad = leer_entero_post('id_ciudad', 1);
if ($id_ciudad === null) {
    redirigir('../index.php?msg=ciudad_no_existe');
}

$origen = $_POST['origen'] ?? '';
$pagina = (is_string($origen) && isset(ORIGENES_COBRO_TODO[$origen]))
    ? ORIGENES_COBRO_TODO[$origen]
    : ORIGENES_COBRO_TODO['edificios'];

require_once __DIR__ . '/conexion.php';

$codigo_final = 'cobrado_todo';
$meta_lograda = false; // ¿este cobro hizo cruzar la meta de $250,000?

try {
    // ===== Paso 2: iniciar la transacción =====
    $conexion->begin_transaction();

    // ===== Paso 3: leer TODOS los edificios de la ciudad y bloquearlos =====
    // Si otra petición cobra al mismo tiempo, espera aquí y luego ve el
    // ultimo_cobro ya reiniciado (monto 0): no se cobra dos veces.
    $consulta = $conexion->prepare(
        'SELECT e.id_edificio, t.ingreso_por_min,
                TIMESTAMPDIFF(SECOND, e.ultimo_cobro, NOW()) AS segundos
         FROM edificios e
         INNER JOIN tipos_edificio t ON t.id_tipo = e.id_tipo
         WHERE e.id_ciudad = ?
         FOR UPDATE'
    );
    $consulta->bind_param('i', $id_ciudad);
    $consulta->execute();
    $edificios = $consulta->get_result()->fetch_all(MYSQLI_ASSOC);
    $consulta->close();

    // ===== Paso 4: calcular en PHP lo que se cobra de cada edificio =====
    $a_cobrar = [];   // id_edificio => monto (solo los que tienen algo)
    $total = 0.0;
    foreach ($edificios as $edificio) {
        $monto = calcular_pendiente((int) $edificio['segundos'], (float) $edificio['ingreso_por_min']);
        if ($monto > 0) {
            $a_cobrar[(int) $edificio['id_edificio']] = $monto;
            $total += $monto;
        }
    }

    // ===== Paso 5: ¿hay algo que cobrar? =====
    if ($total <= 0) {
        $conexion->rollback();
        volver_tras_cobrar_todo($id_ciudad, $pagina, 'nada_que_cobrar');
    }

    // ===== Paso 6: sumar el total al dinero de la ciudad =====
    $consulta = $conexion->prepare(
        'UPDATE ciudades SET dinero = dinero + ? WHERE id_ciudad = ?'
    );
    $consulta->bind_param('di', $total, $id_ciudad);
    $consulta->execute();
    $consulta->close();

    // ===== Paso 6B: ¿con este dinero se alcanzó la meta? =====
    // Misma transacción: si algo falla después, también se deshace la meta.
    // Devuelve true solo la PRIMERA vez (meta_alcanzada_en estaba en NULL).
    $meta_lograda = marcar_meta_si_corresponde($conexion, $id_ciudad);

    // ===== Paso 7: por cada edificio, reiniciar el cobro y guardar el ingreso =====
    $reiniciar = $conexion->prepare(
        'UPDATE edificios SET ultimo_cobro = NOW() WHERE id_edificio = ? AND id_ciudad = ?'
    );
    $historial = $conexion->prepare(
        "INSERT INTO transacciones (id_ciudad, id_edificio, tipo, monto)
         VALUES (?, ?, 'ingreso', ?)"
    );

    foreach ($a_cobrar as $id_edificio => $monto) {
        $reiniciar->bind_param('ii', $id_edificio, $id_ciudad);
        $reiniciar->execute();

        $historial->bind_param('iid', $id_ciudad, $id_edificio, $monto);
        $historial->execute();
    }
    $reiniciar->close();
    $historial->close();

    // ===== Paso 8: guardar todo de forma definitiva =====
    $conexion->commit();

    // Solo si todo se guardó bien se avisa la meta (el catch la anula si falla).
    if ($meta_lograda) {
        $codigo_final = 'meta_alcanzada';
    }

} catch (mysqli_sql_exception $excepcion) {
    try {
        $conexion->rollback();
    } catch (mysqli_sql_exception $otra) {
        error_log('CITYbuilder - cobrar_todo (rollback): ' . $otra->getMessage());
    }
    error_log('CITYbuilder - cobrar_todo: ' . $excepcion->getMessage());
    $codigo_final = 'error_servidor';
}

// ===== Redirect final (303): el F5 repite un GET, nunca el POST =====
volver_tras_cobrar_todo($id_ciudad, $pagina, $codigo_final);
