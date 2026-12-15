// EDITAR UNA RESERVA (solo administrador)
// "reserva" llega desde PHP con todos sus datos y "modulosReserva" son los módulos que se pueden elegir.
function editarReserva(reserva) {

    // Opciones del select de módulos, con el actual seleccionado
    let opciones = "";
    modulosReserva.forEach(m => {
        const seleccionado = (m.ID_Modulo == reserva.ID_Modulo) ? "selected" : "";
        opciones += '<option value="' + m.ID_Modulo + '" ' + seleccionado + '>'
            + m.Tipo + ' · ' + m.Nombre_Sala + ' · ' + m.Nombre_Modulo + ' (' + m.Puestos + ' puestos)</option>';
    });

    Swal.fire({
        title: "Editar reserva",
        html: `
            <form id="form-reserva" action="../controladores/reservas.php" method="POST">
                <input type="hidden" name="accion" value="editar">
                <input type="hidden" name="id" value="${reserva.ID_Reserva}">

                <label for="r-modulo">Módulo</label><br>
                <select id="r-modulo" name="modulo" class="swal2-select">${opciones}</select><br>

                <label for="r-fecha">Día</label><br>
                <input id="r-fecha" name="fecha" type="date" class="swal2-input" value="${reserva.Fecha}"><br>

                <label for="r-ini">Hora inicio</label><br>
                <input id="r-ini" name="hora_ini" type="time" class="swal2-input" value="${reserva.Hora_Ini.substring(0, 5)}"><br>

                <label for="r-fin">Hora fin</label><br>
                <input id="r-fin" name="hora_fin" type="time" class="swal2-input" value="${reserva.Hora_Fin.substring(0, 5)}"><br>

                <label for="r-cliente">Cliente / grupo</label><br>
                <input id="r-cliente" name="cliente" class="swal2-input" maxlength="50"><br>

                <label for="r-personas">Personas</label><br>
                <input id="r-personas" name="personas" type="number" min="1" max="5" class="swal2-input" value="${reserva.Cantidad_Personas}">
            </form>
        `,
        showCancelButton: true,
        confirmButtonText: "Guardar cambios",
        cancelButtonText: "Cancelar",
        focusConfirm: false,
        // didOpen se ejecuta cuando el SweetAlert ya está pintado: aquí ya existen los inputs y les podemos dar valor.
        didOpen: () => {
            // El nombre se pone aquí para que no se rompa el HTML si lleva comillas
            document.getElementById("r-cliente").value = reserva.Nombre_Cliente;
        },
        preConfirm: () => {
            const cliente = document.getElementById("r-cliente").value.trim();
            const ini = document.getElementById("r-ini").value;
            const fin = document.getElementById("r-fin").value;
            const personas = parseInt(document.getElementById("r-personas").value, 10);

            if (cliente === "" || ini === "" || fin === "" || document.getElementById("r-fecha").value === "") {
                Swal.showValidationMessage("Rellena todos los campos");
                return false;
            }
            if (ini >= fin) {
                Swal.showValidationMessage("La hora de inicio tiene que ser anterior a la de fin");
                return false;
            }
            if (Number.isNaN(personas) || personas < 1) {
                Swal.showValidationMessage("Tiene que haber al menos 1 persona");
                return false;
            }
            // Se envía como en ocupar.js (el servidor vuelve a comprobar que sea viable)
            document.getElementById("form-reserva").submit();
        }
    });
}
