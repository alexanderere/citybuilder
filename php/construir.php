<?php
// construir.php: procesa el formulario "Construir" de mapa.php.
// Qué hace: valida los datos, y dentro de UNA transacción compra el edificio:
// revisa saldo y casilla, inserta el edificio, descuenta el dinero y guarda
// la transacción de tipo 'compra'.
// Por qué: si cualquier paso falla, rollback() deshace todo. Nunca debe
// quedar un edificio sin cobrar ni un cobro sin edificio. El costo se lee
// SIEMPRE de la base de datos: el formulario podría haber sido manipulado.

require_once __DIR__ . '/funciones.php';

// Redirige al mapa de la ciudad con un código de mensaje.
// Se usa solo cuando ya tenemos un id_ciudad válido.
function volver_al_mapa(int $id_ciudad, string $codigo): void
{
    redirigir('../mapa.php?id=' . $id_ciudad . '&msg=' . $codigo);
}

// Lee un campo POST y lo convierte a entero. Devuelve null si no es un
// entero válido (letras, decimales, vacío, arreglos...).
// $minimo y $maximo son opcionales: limitan el rango permitido.
function leer_entero_post(string $campo, int $minimo, ?int $maximo = null): ?int
{
    $opciones = ['min_range' => $minimo];
    if ($maximo !== null) {
        $opciones['max_range'] = $maximo;
    }
    $valor = filter_var($_POST[$campo] ?? null, FILTER_VALIDATE_INT, ['options' => $opciones]);
    return ($valor === false) ? null : $valor;
}

// ===== Paso 1: solo POST =====
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirigir('../index.php');
}

// ===== Paso 2: validar los datos =====
// id_ciudad e id_tipo: enteros >= 1. x e y: enteros de 0 a 9.
$id_ciudad = leer_entero_post('id_ciudad', 1);
$id_tipo   = leer_entero_post('id_tipo', 1);
$x         = leer_entero_post('x', 0, 9);
$y         = leer_entero_post('y', 0, 9);

// Sin id_ciudad válido no hay mapa al cual volver: se va a la portada.
if ($id_ciudad === null) {
    redirigir('../index.php?msg=ciudad_no_existe');
}

// Con ciudad válida pero otro dato malo, se vuelve al mapa con el aviso.
if ($id_tipo === null || $x === null || $y === null) {
    volver_al_mapa($id_ciudad, 'datos_invalidos');
}

require_once __DIR__ . '/conexion.php';

// Código con el que terminará el script. Cada paso lo cambia si hay error.
$codigo_final = 'construido';

try {
    // ===== Paso 3: iniciar la transacción =====
    // Desde aquí, nada queda guardado de forma definitiva hasta commit().
    $conexion->begin_transaction();

    // ===== Paso 4: leer el dinero y BLOQUEAR la fila de la ciudad =====
    // FOR UPDATE hace que otra petición simultánea espere a que terminemos.
    // Sin esto, dos clics rápidos podrían gastar el mismo dinero dos veces.
    $consulta = $conexion->prepare(
        'SELECT dinero FROM ciudades WHERE id_ciudad = ? FOR UPDATE'
    );
    $consulta->bind_param('i', $id_ciudad);
    $consulta->execute();
    $fila_ciudad = $consulta->get_result()->fetch_assoc();
    $consulta->close();

    if ($fila_ciudad === null) {
        $conexion->rollback();
        redirigir('../index.php?msg=ciudad_no_existe');
    }
    $dinero = (float) $fila_ciudad['dinero'];

    // ===== Paso 5: leer el costo y el nombre DESDE LA BASE =====
    $consulta = $conexion->prepare(
        'SELECT costo, nombre FROM tipos_edificio WHERE id_tipo = ?'
    );
    $consulta->bind_param('i', $id_tipo);
    $consulta->execute();
    $fila_tipo = $consulta->get_result()->fetch_assoc();
    $consulta->close();

    if ($fila_tipo === null) {
        $conexion->rollback();
        volver_al_mapa($id_ciudad, 'tipo_invalido');
    }
    $costo  = (float) $fila_tipo['costo'];
    $nombre = $fila_tipo['nombre'];

    // ===== Paso 6: ¿alcanza el dinero? =====
    if ($dinero < $costo) {
        $conexion->rollback();
        volver_al_mapa($id_ciudad, 'saldo_insuficiente');
    }

    // ===== Paso 7: ¿la casilla está libre? =====
    $consulta = $conexion->prepare(
        'SELECT id_edificio FROM edificios
         WHERE id_ciudad = ? AND pos_x = ? AND pos_y = ?'
    );
    $consulta->bind_param('iii', $id_ciudad, $x, $y);
    $consulta->execute();
    $ocupada = $consulta->get_result()->fetch_assoc();
    $consulta->close();

    if ($ocupada !== null) {
        $conexion->rollback();
        volver_al_mapa($id_ciudad, 'casilla_ocupada');
    }

    // ===== Paso 8: insertar el edificio =====
    // El nombre inicial es el del tipo (luego se puede renombrar).
    $consulta = $conexion->prepare(
        'INSERT INTO edificios (id_ciudad, id_tipo, nombre, pos_x, pos_y, ultimo_cobro)
         VALUES (?, ?, ?, ?, ?, NOW())'
    );
    $consulta->bind_param('iisii', $id_ciudad, $id_tipo, $nombre, $x, $y);
    $consulta->execute();
    $id_edificio = (int) $conexion->insert_id; // id que MySQL acaba de asignar
    $consulta->close();

    // ===== Paso 9: descontar el dinero =====
    // "dinero = dinero - ?" lo calcula MySQL sobre la fila ya bloqueada.
    $consulta = $conexion->prepare(
        'UPDATE ciudades SET dinero = dinero - ? WHERE id_ciudad = ?'
    );
    $consulta->bind_param('di', $costo, $id_ciudad);
    $consulta->execute();
    $consulta->close();

    // ===== Paso 10: registrar la transacción de compra =====
    $consulta = $conexion->prepare(
        "INSERT INTO transacciones (id_ciudad, id_edificio, tipo, monto)
         VALUES (?, ?, 'compra', ?)"
    );
    $consulta->bind_param('iid', $id_ciudad, $id_edificio, $costo);
    $consulta->execute();
    $consulta->close();

    // ===== Paso 11: guardar todo de forma definitiva =====
    $conexion->commit();

} catch (mysqli_sql_exception $excepcion) {
    // Algo falló a la mitad: se deshace TODO lo hecho en esta transacción.
    try {
        $conexion->rollback();
    } catch (mysqli_sql_exception $otra) {
        // Si el rollback también falla (conexión perdida), MySQL ya descarta
        // la transacción abierta; solo se registra.
        error_log('CITYbuilder - construir (rollback): ' . $otra->getMessage());
    }
    error_log('CITYbuilder - construir: ' . $excepcion->getMessage());
    $codigo_final = 'error_servidor';
}

// ===== Redirect final =====
volver_al_mapa($id_ciudad, $codigo_final);