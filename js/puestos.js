// GESTIÓN DE PUESTOS
// anadirPuesto / asignarPuesto: administrador, gamemaster, gerente y mantenimiento
// opcionesPuesto / averiarPuesto: administrador, gamemaster y mantenimiento
// repararPuesto: administrador y mantenimiento
// (el controlador mover_puesto.php vuelve a comprobar siempre el rol)
// Usa los datos que prepara PHP en la página:
//   modulosDestino -> módulos con ID_Modulo, Nombre_Modulo, Nombre_Sala, Tipo, Capacitat y Puestos
//   inventario     -> puestos operativos sin módulo (ID_Lugar, Codigo)
//   volver         -> página a la que vuelve el controlador ("detalles" o "puestos")

// Crea un formulario oculto y lo envía al controlador
// SIN AJAX: creamos un <form> invisible con inputs hidden y lo enviamos por POST. La página se recarga
// y el controlador nos devuelve con el mensaje de SweetAlert (igual que un formulario normal).
function enviarPuesto(accion, idLugar, idDestino) {
    const form = document.createElement("form");
    form.method = "POST";
    form.action = "../controladores/mover_puesto.php";
    form.innerHTML =
        '<input type="hidden" name="accion" value="' + accion + '">' +
        '<input type="hidden" name="id_lugar" value="' + idLugar + '">' +
        '<input type="hidden" name="id_destino" value="' + idDestino + '">' +
        '<input type="hidden" name="volver" value="' + volver + '">';
    document.body.appendChild(form);
    form.submit();
}

// Módulos donde puede ir el puesto: mismo tipo (PC, SIM, VIP) y con hueco libre
function destinosPosibles(codigo, idModuloActual) {
    const opciones = {};
    modulosDestino.forEach(m => {
        // startsWith: 'PC-012'.startsWith('PC-') es true -> el puesto es del mismo tipo que el módulo.
        const mismoTipo = codigo.startsWith(m.Tipo + "-");
        const hayHueco = parseInt(m.Puestos) < parseInt(m.Capacitat);
        if (mismoTipo && hayHueco && m.ID_Modulo != idModuloActual) {
            opciones["mover-" + m.ID_Modulo] = "Mover a " + m.Nombre_Sala + " · " + m.Nombre_Modulo + " (" + m.Puestos + "/" + m.Capacitat + ")";
        }
    });
    return opciones;
}

// Puesto que está en un módulo: mover, retirar al inventario o marcar averiado
function opcionesPuesto(idLugar, codigo, idModuloActual) {
    const opciones = destinosPosibles(codigo, idModuloActual);
    opciones["retirar"] = "Retirar al inventario";
    opciones["averiar"] = "Marcar como AVERIADO (fuera de producción)";

    Swal.fire({
        title: "Puesto " + codigo,
        text: "¿Qué quieres hacer con este puesto?",
        input: "select",
        inputOptions: opciones,
        inputPlaceholder: "Elige una opción",
        showCancelButton: true,
        confirmButtonText: "Confirmar",
        cancelButtonText: "Cancelar",
        inputValidator: (valor) => {
            if (!valor) {
                return "Tienes que elegir una opción";
            }
        }
    }).then((resultado) => {
        if (!resultado.isConfirmed) {
            return;
        }
        const valor = resultado.value;
        // Las opciones del select tienen valor 'mover-ID', 'retirar' o 'averiar'. replace quita 'mover-' y queda el ID del módulo.
        if (valor.startsWith("mover-")) {
            enviarPuesto("mover", idLugar, valor.replace("mover-", ""));
        } else {
            enviarPuesto(valor, idLugar, "");
        }
    });
}

// Añadir a un módulo un puesto que esté en el inventario
function anadirPuesto(idModulo, nombreModulo) {
    const opciones = {};
    inventario.forEach(p => {
        // solo los del mismo tipo que el módulo
        const modulo = modulosDestino.find(m => m.ID_Modulo == idModulo);
        if (!modulo || p.Codigo.startsWith(modulo.Tipo + "-")) {
            opciones[p.ID_Lugar] = p.Codigo;
        }
    });

    if (Object.keys(opciones).length === 0) {
        Swal.fire({
            icon: "info",
            title: "No hay puestos de este tipo en el inventario",
            text: "Los puestos no se crean de la nada: primero tiene que haber uno libre y operativo."
        });
        return;
    }

    Swal.fire({
        title: "Añadir puesto a " + nombreModulo,
        input: "select",
        inputOptions: opciones,
        inputPlaceholder: "Elige un puesto del inventario",
        showCancelButton: true,
        confirmButtonText: "Añadir",
        cancelButtonText: "Cancelar",
        inputValidator: (valor) => {
            if (!valor) {
                return "Tienes que elegir un puesto";
            }
        }
    }).then((resultado) => {
        if (resultado.isConfirmed) {
            enviarPuesto("asignar", resultado.value, idModulo);
        }
    });
}

// Puesto del inventario: asignarlo a un módulo
function asignarPuesto(idLugar, codigo) {
    const opciones = {};
    const destinos = destinosPosibles(codigo, 0);
    for (const clave in destinos) {
        opciones[clave.replace("mover-", "")] = destinos[clave].replace("Mover a ", "");
    }

    if (Object.keys(opciones).length === 0) {
        Swal.fire({
            icon: "info",
            title: "No hay ningún módulo de este tipo con hueco libre"
        });
        return;
    }

    Swal.fire({
        title: "Asignar " + codigo,
        input: "select",
        inputOptions: opciones,
        inputPlaceholder: "Elige el módulo",
        showCancelButton: true,
        confirmButtonText: "Asignar",
        cancelButtonText: "Cancelar",
        inputValidator: (valor) => {
            if (!valor) {
                return "Tienes que elegir un módulo";
            }
        }
    }).then((resultado) => {
        if (resultado.isConfirmed) {
            enviarPuesto("asignar", idLugar, resultado.value);
        }
    });
}

// Puesto del inventario operativo que se estropea
function averiarPuesto(idLugar, codigo) {
    Swal.fire({
        icon: "warning",
        title: "¿Marcar " + codigo + " como averiado?",
        showCancelButton: true,
        confirmButtonText: "Sí, está averiado",
        cancelButtonText: "Cancelar"
    }).then((resultado) => {
        if (resultado.isConfirmed) {
            enviarPuesto("averiar", idLugar, "");
        }
    });
}

// Puesto averiado que vuelve a estar operativo (queda en el inventario)
function repararPuesto(idLugar, codigo) {
    Swal.fire({
        icon: "question",
        title: "¿" + codigo + " vuelve a estar operativo?",
        text: "Quedará en el inventario para ponerlo en cualquier módulo que lo necesite.",
        showCancelButton: true,
        confirmButtonText: "Sí, reparado",
        cancelButtonText: "Cancelar"
    }).then((resultado) => {
        if (resultado.isConfirmed) {
            enviarPuesto("reparar", idLugar, "");
        }
    });
}
