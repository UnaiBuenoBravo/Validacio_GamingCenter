function formulario(e) {
    const boton = e.currentTarget;
    const modulo = boton.dataset.modulo;
    const capacidad = parseInt(boton.dataset.capacidad, 10) || 1;

    Swal.fire({
        title: "Ocupar",
        html: `
            <form id="form-registro" action="../controladores/ocupar.php" method="POST">
                <label for="nombre">Nombre cliente/grupo</label><br>
                <input id="nombre" name="nombre_cliente" class="swal2-input" maxlength="50" placeholder="Nombre cliente/grupo"><br>
                <label for="personas">Número de puestos/personas (máx. ${capacidad})</label><br>
                <input id="personas" name="jugadores" class="swal2-input" type="number" min="1" max="${capacidad}" step="1" value="1">
                <input type="hidden" name="id_modulo" value="${modulo}">
            </form>
        `,
        showCancelButton: true,
        confirmButtonText: "Enviar",
        cancelButtonText: "Cancelar",
        focusConfirm: false,
        // preConfirm se ejecuta al pulsar 'Enviar'. Si hay error, showValidationMessage lo enseña dentro del SweetAlert
        // y return false deja la ventana abierta. Si está bien, se envía el <form> que hay dentro del html del SweetAlert.
        preConfirm: () => {
            const nombre = document.getElementById("nombre").value.trim();
            const personasRaw = document.getElementById("personas").value.trim();
            const personas = parseInt(personasRaw, 10);

            if (nombre === "" || personasRaw === "") {
                Swal.showValidationMessage("Completa el nombre y la cantidad de personas");
                return false;
            }
            if (Number.isNaN(personas) || personas < 1) {
                Swal.showValidationMessage("La cantidad de personas debe ser al menos 1");
                return false;
            }
            if (personas > capacidad) {
                Swal.showValidationMessage("Este módulo admite como máximo " + capacidad + " personas");
                return false;
            }

            document.getElementById("form-registro").submit();
        }
    });
}

document.querySelectorAll('.ocupar').forEach(el => {
    el.onclick = formulario;
});