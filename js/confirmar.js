// confirmar.js
// Qué hace: antes de enviar un formulario que tenga data-mensaje, pregunta
// "¿Aceptar o Cancelar?". Si el jugador cancela, el envío se detiene.
// Por qué: cobrar y vender cambian datos; una pregunta evita errores por un
// clic accidental. Esto es solo comodidad: la seguridad real la pone PHP.

// Se ejecuta cuando el formulario intenta enviarse.
function pedirConfirmacion(evento) {
  var mensaje = evento.currentTarget.dataset.mensaje;
  if (!window.confirm(mensaje)) {
    evento.preventDefault(); // cancela el envío
  }
}

// Busca todos los formularios con data-mensaje y les agrega el evento "submit".
function activarConfirmaciones() {
  var formularios = document.querySelectorAll("form[data-mensaje]");
  for (var i = 0; i < formularios.length; i++) {
    formularios[i].addEventListener("submit", pedirConfirmacion);
  }
}

// El <script> está al final del <body>, así que el HTML ya existe aquí.
activarConfirmaciones();