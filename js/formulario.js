// formularios.js
// Qué hace: (1) valida en el navegador los nombres y el número de ciudad
// antes de enviar y (2) bloquea el botón de envío para evitar el doble clic.
// Por qué: es solo comodidad para el jugador. PHP repite cada validación
// (crear_ciudad.php, cargar_ciudad.php, renombrar.php) y las transacciones
// protegen el dinero aunque llegaran dos envíos.
// Todo va dentro de una función que se ejecuta sola, para no chocar con
// las variables de mapa.js o partida.js.

(function () {
  var REGEX_ENTERO = /^[1-9][0-9]*$/; // entero positivo, igual que partida.js
  var MAX_NOMBRE = 40;

  // ===== 1. Avisos dentro de cada formulario (sin alert) =====
  // Crea (una sola vez) un <p> de aviso justo antes del botón de envío.
  function obtenerAviso(formulario) {
    var aviso = formulario.querySelector(".aviso-formulario");
    if (aviso === null) {
      aviso = document.createElement("p");
      aviso.className = "mensaje mensaje--error aviso-formulario";
      aviso.setAttribute("role", "alert");
      aviso.hidden = true;

      var boton = formulario.querySelector('button[type="submit"]');
      if (boton !== null) {
        boton.parentNode.insertBefore(aviso, boton);
      } else {
        formulario.appendChild(aviso);
      }
    }
    return aviso;
  }

  function mostrarError(formulario, texto, campo) {
    var aviso = obtenerAviso(formulario);
    aviso.textContent = texto; // textContent no interpreta HTML: es seguro
    aviso.hidden = false;
    if (campo) {
      campo.focus();
    }
  }

  function ocultarError(formulario) {
    var aviso = formulario.querySelector(".aviso-formulario");
    if (aviso !== null) {
      aviso.textContent = "";
      aviso.hidden = true;
    }
  }

  // ===== 2. Validaciones (devuelven un texto de error, o "" si todo bien) =====
  // Nombre de ciudad o de edificio: sin espacios sobrantes, no vacío, máximo 40.
  function revisarNombre(formulario, textoVacio) {
    var campo = formulario.elements["nombre"];
    if (!campo) {
      return "";
    }
    var valor = campo.value.trim(); // trim quita espacios al inicio y al final
    campo.value = valor;            // el servidor recibirá ya el nombre limpio

    if (valor === "") {
      return textoVacio;
    }
    if (valor.length > MAX_NOMBRE) {
      return "El nombre no puede pasar de 40 caracteres.";
    }
    return "";
  }

  // Número de ciudad: solo enteros positivos (rechaza 2.5, 1e3, 0, -4).
  function revisarNumeroCiudad(formulario) {
    var campo = formulario.elements["id_ciudad"];
    if (!campo) {
      return "";
    }
    if (!REGEX_ENTERO.test(campo.value.trim())) {
      return "Escribe un número de ciudad válido.";
    }
    return "";
  }

  // Cada formulario elige su validación con data-validar="..." en el HTML.
  var VALIDADORES = {
    "nombre-ciudad": function (formulario) {
      return revisarNombre(formulario, "El nombre es obligatorio.");
    },
    "nombre-edificio": function (formulario) {
      return revisarNombre(formulario, "El nombre del edificio no puede estar vacío.");
    },
    "numero-ciudad": revisarNumeroCiudad
  };

  // ===== 3. Bloqueo del botón (doble envío) =====
  function bloquearEnvio(formulario) {
    formulario.dataset.enviando = "si";

    var botones = formulario.querySelectorAll('button[type="submit"]');
    for (var i = 0; i < botones.length; i++) {
      var boton = botones[i];
      if (boton.disabled) {
        continue; // ya estaba deshabilitado por otra razón: no se toca
      }
      boton.dataset.textoOriginal = boton.textContent;
      boton.dataset.bloqueadoPorEnvio = "si"; // marca: este lo bloqueamos nosotros
      boton.textContent = "Enviando…";
      boton.disabled = true;
    }
  }

  // Vuelve todo a la normalidad (se usa al regresar con el botón "atrás").
  function restaurarFormularios() {
    var formularios = document.querySelectorAll("form");
    for (var i = 0; i < formularios.length; i++) {
      formularios[i].removeAttribute("data-enviando");
    }

    var botones = document.querySelectorAll('button[data-bloqueado-por-envio="si"]');
    for (var j = 0; j < botones.length; j++) {
      botones[j].disabled = false;
      botones[j].textContent = botones[j].dataset.textoOriginal;
      botones[j].removeAttribute("data-bloqueado-por-envio");
      botones[j].removeAttribute("data-texto-original");
    }
  }

  // ===== 4. Evento submit =====
  function alEnviar(evento) {
    var formulario = evento.currentTarget;

    // Segundo envío mientras el primero sigue en camino: se cancela.
    if (formulario.dataset.enviando === "si") {
      evento.preventDefault();
      return;
    }

    // Validación propia del formulario (si tiene data-validar).
    var clave = formulario.dataset.validar;
    if (clave && VALIDADORES[clave]) {
      var error = VALIDADORES[clave](formulario);
      if (error !== "") {
        evento.preventDefault();
        mostrarError(formulario, error, formulario.querySelector("input[type='text'], input[type='number']"));
        return; // no se bloquea el botón: el jugador debe poder corregir
      }
      ocultarError(formulario);
    }

    // El bloqueo se hace DESPUÉS de que terminen todos los oyentes de submit
    // (confirmar.js, mapa.js...). Si alguno canceló el envío (defaultPrevented),
    // el botón no se bloquea. Además, para entonces el navegador ya reunió los
    // datos del formulario, así que deshabilitar el botón no pierde su
    // name/value.
    window.setTimeout(function () {
      if (!evento.defaultPrevented) {
        bloquearEnvio(formulario);
      }
    }, 0);
  }

  // Al escribir en un campo, se quita el aviso anterior.
  function alEscribir(evento) {
    ocultarError(evento.currentTarget);
  }

  // ===== 5. Conectar los eventos =====
  function iniciarFormularios() {
    var formularios = document.querySelectorAll("form");
    for (var i = 0; i < formularios.length; i++) {
      var formulario = formularios[i];
      if (formulario.method.toLowerCase() !== "post") {
        continue; // solo los formularios POST del juego
      }
      formulario.addEventListener("submit", alEnviar);
      if (formulario.dataset.validar) {
        formulario.addEventListener("input", alEscribir);
      }
    }

    // pageshow ocurre al cargar la página y también al volver con "atrás".
    window.addEventListener("pageshow", restaurarFormularios);
  }

  // El <script> está al final del <body>, así que el HTML ya existe aquí.
  iniciarFormularios();
})();