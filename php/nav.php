<?php
// nav.php: menú de navegación reutilizable.
// Qué hace: imprime el <nav> con los enlaces del juego. Los enlaces a las
// vistas de una ciudad llevan ?id=N (la ciudad activa).
// Por qué: sin sesiones de PHP, el id viaja en la URL. Así el menú se escribe
// una sola vez y todas las vistas lo reutilizan con include.

/**
 * Imprime el menú.
 *
 * @param int|null $id_ciudad     Id ya validado (entero positivo) o null si no hay ciudad.
 * @param string   $pagina_activa Clave de la página actual: inicio, mapa, edificios, catalogo, historial.
 */
function construir_menu(?int $id_ciudad, string $pagina_activa): void
{
    // Lista de páginas: clave => [archivo, texto, ¿necesita ciudad?]
    $paginas = [
        'inicio'    => ['index.php',     'Inicio',        false],
        'mapa'      => ['mapa.php',      'Mapa',          true],
        'edificios' => ['edificios.php', 'Mis edificios', true],
        'catalogo'  => ['catalogo.php',  'Catálogo',      true],
        'historial' => ['historial.php', 'Historial',     true],
    ];

    echo '<nav class="menu" aria-label="Menú principal">' . "\n";
    echo '  <ul>' . "\n";

    foreach ($paginas as $clave => $pagina) {
        list($archivo, $texto, $necesita_ciudad) = $pagina;

        // Sin ciudad activa solo se muestran las páginas que no la necesitan.
        if ($necesita_ciudad && $id_ciudad === null) {
            continue;
        }

        // El id es un entero ya validado, por eso es seguro ponerlo en el enlace.
        $enlace = $archivo;
        if ($necesita_ciudad) {
            $enlace .= '?id=' . $id_ciudad;
        }

        // aria-current marca la página actual; el CSS la resalta con ese atributo.
        $actual = ($clave === $pagina_activa) ? ' aria-current="page"' : '';

        echo '    <li><a href="' . $enlace . '"' . $actual . '>'
            . htmlspecialchars($texto) . '</a></li>' . "\n";
    }

    echo '  </ul>' . "\n";
    echo '</nav>' . "\n";
}