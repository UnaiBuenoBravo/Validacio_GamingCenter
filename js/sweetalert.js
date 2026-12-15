function inicio(){
    if(!document.body.dataset.primerLogin){return;}

    Swal.mixin({
    toast: true,
    position: "top-end",
    showConfirmButton: false,
    timer: 2000,
    timerProgressBar: true,
    // didOpen: (toast) => {
    //     toast.onmouseenter = Swal.stopTimer;
    //     toast.onmouseleave = Swal.resumeTimer;
    // }
    }).fire({
    icon: "success",
    title: "Inicio successfully"
    });
}

window.onload = inicio;