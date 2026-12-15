// LIBERAR UN GRUPO DE UN MÓDULO
// "ocupaciones" la prepara PHP en detalles_sala.php (grupos que ocupan cada módulo ahora mismo)
function liberar(idModulo) {
    const grupos = ocupaciones[idModulo] || [];

    if (grupos.length === 0) {
        Swal.fire({
            icon: "info",
            title: "No hay grupos ocupando este módulo"
        });
        return;
    }

    // Montamos las opciones del select: "Cliente (X personas) · GM"
    const opciones = {};
    grupos.forEach(grupo => {
        opciones[grupo.ID_Ocupacion] = grupo.Nombre_Cliente + " (" + grupo.Cantidad_Personas + " personas) · " + grupo.Username_Gamemaster;
    });

    Swal.fire({
        title: "¿Qué grupo quieres liberar?",
        input: "select",
        inputOptions: opciones,
        showCancelButton: true,
        confirmButtonText: "Liberar",
        cancelButtonText: "Cancelar"
    }).then((resultado) => {
        if (resultado.isConfirmed) {
            // Navegamos al controlador por GET con el ID elegido (como pulsar un enlace). El controlador libera y vuelve a la sala.
            window.location = "../controladores/liberar.php?id_ocupacion=" + resultado.value;
        }
    });
}
