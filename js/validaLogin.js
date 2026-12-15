user = false;
contra = false;

function valiUser(){
    const contenedor = document.getElementById('err_user');
    const input = document.getElementById('user');
    const nombre = input.value.trim();
    let error = "";

    if(!contenedor == ""){
        input.classList.remove('errorInput');
        contenedor.textContent = ""; 

    }

    if(nombre.length === 0 || nombre === null || /^\s+$/.test(nombre)){
        error = "El usuario no puede estar vacio";

        contenedor.textContent = error;
        input.classList.add('errorInput')
        user = false;
    } else {
        user = true;
    }

    validaSubmit();

return 
}


function valiCon(){
    const contenedor = document.getElementById('err_con');
    const input = document.getElementById('con');
    const nombre = input.value.trim();
    let error = "";

    if(!contenedor == ""){
        input.classList.remove('errorInput');
        contenedor.textContent = ""; 

    }

    if(nombre.length === 0 || nombre === null || /^\s+$/.test(nombre)){
        error = "La contaseña no puede estar vacio";

        contenedor.textContent = error;
        input.classList.add('errorInput')
        contra = false;
    } else {
        contra = true;
    }

    validaSubmit();

return
}

function validaSubmit(){
        document.getElementById('envi').disabled = !(user && contra);
}

document.getElementById("user").onblur = valiUser;
document.getElementById("con").onblur = valiCon;
document.getElementById("user").oninput = valiUser; //Para que el boton se active al momento que el usuario pone la primera letra sin tener que cambiar de campo (para los moviles)
document.getElementById("con").oninput = valiCon; // x2


