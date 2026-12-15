// CONFIRMACIONES CON SWEETALERT
// Los formularios con la clase "form-editar" piden confirmación antes de guardar (UPDATE)
// y los que tienen "form-eliminar" antes de borrar (DELETE).
// El texto de la pregunta sale del atributo data-texto del formulario.

// e.preventDefault() para el envío normal del formulario; solo se envía (form.submit()) si en el
// SweetAlert se pulsa 'Sí'. form.dataset.texto lee el atributo data-texto="..." del <form>.
function confirmarCambio(e) {
    e.preventDefault();
    const form = e.currentTarget;

    Swal.fire({
        icon: "question",
        title: "¿Guardar los cambios?",
        text: form.dataset.texto || "",
        showCancelButton: true,
        confirmButtonText: "Sí, guardar",
        cancelButtonText: "Cancelar"
    }).then((resultado) => {
        if (resultado.isConfirmed) {
            form.submit();
        }
    });
}

function confirmarEliminar(e) {
    e.preventDefault();
    const form = e.currentTarget;

    Swal.fire({
        icon: "warning",
        title: "¿Seguro que quieres eliminarlo?",
        text: form.dataset.texto || "Esta acción no se puede deshacer.",
        showCancelButton: true,
        confirmButtonText: "Sí, eliminar",
        cancelButtonText: "Cancelar",
        confirmButtonColor: "#e83bb4"
    }).then((resultado) => {
        if (resultado.isConfirmed) {
            form.submit();
        }
    });
}

document.querySelectorAll(".form-editar").forEach(form => {
    form.onsubmit = confirmarCambio;
});

document.querySelectorAll(".form-eliminar").forEach(form => {
    form.onsubmit = confirmarEliminar;
});
