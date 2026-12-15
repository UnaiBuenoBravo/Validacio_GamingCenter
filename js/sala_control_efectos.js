// Agranda el elemento. "escala" = cuánto zoom (1.05 = 5% más grande)
function zoom(e) {
    let elemento = e.currentTarget;
    let escala = elemento.dataset.escala;
    elemento.style.transition = "transform 0.2s";
    elemento.style.transform = "scale(" + escala + ")";
}

// Vuelve el elemento a su tamaño normal
function quitarZoom(e) {
    elemento = e.currentTarget;
    elemento.style.transition = "transform 0.2s";
    elemento.style.transform = "scale(1)";
}

//Enlace SalaControl
// document.getElementById('menu_sala').onmouseenter = zoom;
// document.getElementById('menu_sala').onmouseleave = quitarZoom;
 
//Enlace Historial
// document.getElementById('menu_historial').onmouseenter = zoom;
// document.getElementById('menu_historial').onmouseleave = quitarZoom;
 
//Enlace Salir
// document.getElementById('btn_salir').onmouseenter = zoom;
// document.getElementById('btn_salir').onmouseleave = quitarZoom;
 
//Enlace Volver Sala Control
document.getElementById('volver').onmouseenter = zoom;
document.getElementById('volver').onmouseleave = quitarZoom;
 
//Enlace Modulo
document.querySelectorAll('.modulo').forEach(el => {
    el.onmouseenter = zoom;
    el.onmouseleave = quitarZoom;
});
 
//Boton Ocupar Modulo
document.querySelectorAll('.btn-evento').forEach(el => {
    el.onmouseenter = zoom;
    el.onmouseleave = quitarZoom;
});
