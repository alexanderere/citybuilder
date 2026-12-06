// reloj.js
// Qué hace: mueve el reloj "Tiempo de partida" de mapa.php, segundo a segundo.
// Por qué: es SOLO un adorno visual. El tiempo real lo calcula MySQL
// (TIMESTAMPDIFF) y PHP lo deja en data-segundos; este script solo lo lee
// y sigue contando desde ahí. Al recargar la página, el valor vuelve a salir
// del servidor, así que cualquier desfase se corrige solo.
// Va dentro de una función que se ejecuta sola para no chocar con mapa.js.

(function () {
  "use strict";

  // Mismo formato que formatear_duracion() de funciones.php:
  // "1 h 05 min 12 s", "7 min 30 s" o "45 s".
  function dosDigitos(numero) {
    return numero < 10 ? "0" + numero : String(numero);
  }

  function formatearDuracion(segundos) {
    segundos = Math.max(0, Math.floor(segundos));
    var horas = Math.floor(segundos / 3600);
    var minutos = Math.floor((segundos % 3600) / 60);
    var resto = segundos % 60;

    if (horas > 0) {
      return horas + " h " + dosDigitos(minutos) + " min " + dosDigitos(resto) + " s";
    }
    if (minutos > 0) {
      return minutos + " min " + dosDigitos(resto) + " s";
    }
    return resto + " s";
  }

  function iniciarReloj() {
    var reloj = document.getElementById("reloj-partida");

    // Sin reloj en la página (otra vista) no hay nada que hacer.
    if (reloj === null) {
      return;
    }

    // Meta lograda: el tiempo está congelado, el reloj no se mueve.
    if (reloj.dataset.congelado === "si") {
      return;
    }

    // Si el dato falta o no es un entero, se deja el texto que escribió PHP.
    var texto = reloj.dataset.segundos;
    if (typeof texto !== "string" || !/^[0-9]+$/.test(texto)) {
      return;
    }

    var segundosBase = parseInt(texto, 10);
    var inicio = performance.now();

    // Cada segundo se recalcula "base + tiempo transcurrido desde que cargó la
    // página". Así equivale a sumar 1 s por tick, pero no se atrasa si el
    // navegador pausa los temporizadores de una pestaña en segundo plano.
    function actualizar() {
      var transcurrido = Math.floor((performance.now() - inicio) / 1000);
      reloj.textContent = formatearDuracion(segundosBase + transcurrido);
    }

    window.setInterval(actualizar, 1000);
  }

  // El <script> está al final del <body>, así que el HTML ya existe aquí.
  // try/catch: si algo raro pasa, mapa.js (otro <script>) sigue funcionando.
  try {
    iniciarReloj();
  } catch (error) {
    // El reloj es decorativo: si falla, se queda el texto de PHP.
  }
})();

