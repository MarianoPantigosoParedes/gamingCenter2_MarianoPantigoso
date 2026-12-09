// =====================================================
// 1. VALIDACIONES DE FORMULARIOS (el servidor vuelve a validarlo todo)
// Cada función devuelve true si el formulario se puede enviar.
// En los listados hay un formulario por fila: los campos llevan el id del
// registro (ej: "nombre-zona-3") y la función lo recibe (ej: validarZona(3)).
// El formulario de crear usa el 0.
// =====================================================

// Campo vacío o solo con espacios
function campoVacio(valor) {
    return valor.length == 0 || /^\s+$/.test(valor);
}

// Escribe el mensaje en el <span> de error y pone el foco en el campo
function mostrarError(idError, campo, mensaje) {
    document.getElementById(idError).textContent = mensaje;
    campo.focus();
    return false;
}

function validarLogin() {
    var usuario = document.getElementById("username");
    var contrasena = document.getElementById("password");
    document.getElementById("error-username").textContent = "";
    document.getElementById("error-password").textContent = "";

    if (campoVacio(usuario.value)) {
        return mostrarError("error-username", usuario, "Introduce tu nombre de usuario.");
    }
    if (campoVacio(contrasena.value)) {
        return mostrarError("error-password", contrasena, "Introduce tu contraseña.");
    }
    return true;
}

function validarOcupacion(id, capacidad) {
    var campo = document.getElementById("jugadores-" + id);
    var idError = "error-jugadores-" + id;
    document.getElementById(idError).textContent = "";

    if (!/^\d+$/.test(campo.value)) {
        return mostrarError(idError, campo, "Introduce un número de jugadores.");
    }
    // .value es un texto: lo pasamos a número para comparar
    if (Number(campo.value) < 1 || Number(campo.value) > capacidad) {
        return mostrarError(idError, campo, "Debe estar entre 1 y " + capacidad + ".");
    }
    return true;
}

function validarZona(id) {
    var nombre = document.getElementById("nombre-zona-" + id);
    var idError = "error-zona-" + id;
    document.getElementById(idError).textContent = "";

    if (campoVacio(nombre.value)) {
        return mostrarError(idError, nombre, "El nombre de la zona es obligatorio.");
    }
    return true;
}

function validarSala(id) {
    var nombre = document.getElementById("nombre-sala-" + id);
    var zona = document.getElementById("zona-sala-" + id);
    var idError = "error-sala-" + id;
    document.getElementById(idError).textContent = "";

    if (campoVacio(nombre.value)) {
        return mostrarError(idError, nombre, "El nombre de la sala es obligatorio.");
    }
    // La opción 0 del desplegable es "- Selecciona una zona -"
    if (zona.selectedIndex == 0) {
        return mostrarError(idError, zona, "Selecciona una zona.");
    }
    return true;
}

function validarTipoModulo(id) {
    var nombre = document.getElementById("nombre-tipo-" + id);
    var capacidad = document.getElementById("capacidad-tipo-" + id);
    var idError = "error-tipo-" + id;
    document.getElementById(idError).textContent = "";

    if (campoVacio(nombre.value)) {
        return mostrarError(idError, nombre, "El nombre del tipo es obligatorio.");
    }
    if (!/^\d+$/.test(capacidad.value) || Number(capacidad.value) < 1 || Number(capacidad.value) > 20) {
        return mostrarError(idError, capacidad, "La capacidad debe ser un número entre 1 y 20.");
    }
    return true;
}

function validarModulo(id) {
    var codigo = document.getElementById("codigo-modulo-" + id);
    var sala = document.getElementById("sala-modulo-" + id);
    var tipo = document.getElementById("tipo-modulo-" + id);
    var idError = "error-modulo-" + id;
    document.getElementById(idError).textContent = "";

    if (!/^[A-Za-z0-9-]{1,10}$/.test(codigo.value)) {
        return mostrarError(idError, codigo, "Código: solo letras, números y guion (máximo 10).");
    }
    if (sala.selectedIndex == 0) {
        return mostrarError(idError, sala, "Selecciona una sala.");
    }
    if (tipo.selectedIndex == 0) {
        return mostrarError(idError, tipo, "Selecciona un tipo de módulo.");
    }
    return true;
}

function validarUsuario(id) {
    var usuario = document.getElementById("username-" + id);
    var nombre = document.getElementById("nombre-" + id);
    var apellido = document.getElementById("apellido-" + id);
    var contrasena = document.getElementById("password-" + id);
    var idError = "error-usuario-" + id;
    document.getElementById(idError).textContent = "";

    if (!/^[a-zA-Z0-9._-]{3,30}$/.test(usuario.value)) {
        return mostrarError(idError, usuario, "Usuario: de 3 a 30 letras, números, punto, guion o guion bajo.");
    }
    if (campoVacio(nombre.value)) {
        return mostrarError(idError, nombre, "El nombre es obligatorio.");
    }
    if (campoVacio(apellido.value)) {
        return mostrarError(idError, apellido, "Los apellidos son obligatorios.");
    }
    // Contraseña obligatoria al crear (id 0); al editar, solo si se ha escrito algo
    if ((id == 0 || contrasena.value.length > 0) && (contrasena.value.length < 12 || contrasena.value.length > 72)) {
        return mostrarError(idError, contrasena, "La contraseña debe tener entre 12 y 72 caracteres.");
    }
    return true;
}

function validarFechas() {
    var desde = document.getElementById("fecha-desde");
    var hasta = document.getElementById("fecha-hasta");
    document.getElementById("error-fechas").textContent = "";

    // Las fechas llegan como texto AAAA-MM-DD, así que se pueden comparar directamente
    if (desde.value != "" && hasta.value != "" && desde.value > hasta.value) {
        return mostrarError("error-fechas", hasta, "La fecha final no puede ser anterior a la inicial.");
    }
    return true;
}

// =====================================================
// 2. CONFIRMACIONES CON SWEETALERT2
// Uso: <form ... onsubmit="return confirmarEnvio(this, 'mensaje')">
// =====================================================
function confirmarEnvio(formulario, mensaje) {
    // Si SweetAlert no ha cargado (por ejemplo, sin Internet), usamos confirm()
    if (typeof Swal == "undefined") {
        return confirm(mensaje);
    }

    Swal.fire({
        title: "¿Continuar?",
        text: mensaje,
        icon: "question",
        showCancelButton: true,
        confirmButtonText: "Sí, continuar",
        cancelButtonText: "Cancelar",
        confirmButtonColor: "#18c8ff",
        background: "#0c1730",
        color: "#f4f7fb"
    }).then(function (resultado) {
        if (resultado.isConfirmed) {
            formulario.submit();
        }
    });
    // No se envía todavía: lo hará la función de arriba si el usuario confirma
    return false;
}

// =====================================================
// 3. FILTROS DEPENDIENTES (zona -> sala -> módulo)
// Cada <option> guarda su zona y su sala en data-zona y data-sala.
// =====================================================

// Muestra solo las opciones del desplegable que cumplen la condición.
// Empieza en 1 porque la opción 0 es "Todas..."
function filtrarOpciones(desplegable, condicion) {
    for (var i = 1; i < desplegable.options.length; i++) {
        var opcion = desplegable.options[i];
        if (condicion(opcion)) {
            opcion.style.display = "";
        } else {
            opcion.style.display = "none";
            // Si la opción elegida se ha ocultado, volvemos a "Todas..."
            if (opcion.selected) {
                desplegable.selectedIndex = 0;
            }
        }
    }
}

function actualizarFiltros() {
    var zona = document.getElementById("filtro-zona").value;
    filtrarOpciones(document.getElementById("filtro-sala"), function (opcion) {
        return zona == "" || opcion.getAttribute("data-zona") == zona;
    });

    // El filtro de módulo solo existe en el historial
    var desplegableModulo = document.getElementById("filtro-modulo");
    if (desplegableModulo) {
        var sala = document.getElementById("filtro-sala").value;
        filtrarOpciones(desplegableModulo, function (opcion) {
            return (zona == "" || opcion.getAttribute("data-zona") == zona)
                && (sala == "" || opcion.getAttribute("data-sala") == sala);
        });
    }
}

// =====================================================
// 4. ASIGNACIÓN DE EVENTOS (objDOM.evento = funcion)
// Cada elemento solo existe en algunas páginas: comprobamos antes que existe.
// =====================================================
if (document.getElementById("form-login")) {
    document.getElementById("form-login").onsubmit = validarLogin;
}
if (document.getElementById("form-historial")) {
    document.getElementById("form-historial").onsubmit = validarFechas;
}
if (document.getElementById("filtro-zona")) {
    document.getElementById("filtro-zona").onchange = actualizarFiltros;
    document.getElementById("filtro-sala").onchange = actualizarFiltros;
    actualizarFiltros(); // por si la página llega con una zona ya elegida
}
