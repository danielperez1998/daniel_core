import { autoFetch,PantallaCarga} from "../lib/general";

let viewMode = document.getElementById("checkViewMode");
let imgLogo = document.getElementById("imgLogo");
let imgLogoDark = document.getElementById("imgLogoDark");


let arrOrigin = JSON.parse(
    document.getElementById('arrOrigin-data').textContent
);
console.log(arrOrigin)
inicio();
function inicio(){
    try{
        loginController();
    }catch(e){

    }
    PantallaCarga(0,document.body);

}

function loginController(){
    let originInp = document.getElementById("origen_usuario");
    originInp.innerHTML = "";
    for(let origin of arrOrigin){
        let option = document.createElement("option");
        option.textContent = origin.nombre;
        option.value = origin.id;
        originInp.append(option);
    }

    window.addEventListener("storage", function (event) {
        if (event.key === "login") {
            setTimeout(() => {
                location.reload();
            }, 1000);
        }
    });
    document.getElementById("login_usuario").onkeypress = function(e){
        if(e.key == "Enter"){
            document.getElementById("password_usuario").select();
        }
    }    
    document.getElementById("password_usuario").onkeypress = function(e){
        if(e.key == "Enter"){
            document.getElementById("btnLogin").click();
        }
    }

    let valEyeNew = true;
    document.getElementById("eyeNew").onclick = function(e){
        if(valEyeNew){
            valEyeNew = false;
            document.getElementById("password_usuario").type = "text";
            this.querySelector(".eyeOn").style.display = "none";   
            this.querySelector(".eyeOff").style.display = "";   
        }else{
            valEyeNew = true;
            document.getElementById("password_usuario").type = "password";
            this.querySelector(".eyeOn").style.display = "";   
            this.querySelector(".eyeOff").style.display = "none";                 
        }      
    }        

    document.getElementById("btnLogin").onclick = async function (){
        var viewError = document.getElementById("errorView");
        var data = {
            "origen" : document.getElementById("origen_usuario").value,
            "login" : document.getElementById("login_usuario").value,
            "pass" : document.getElementById("password_usuario").value,
            "_token" : document.getElementById("_token").value,
        };
        await PantallaCarga(1,document.body);
        // solo porque esta vista es llamada desde la raiz fuera del modulo tiene la ruta especial con el prefijo
        var respuesta = await autoFetch('/core/json/loginValidate',data);
            console.log(respuesta);

        if(respuesta.success){
            localStorage.setItem("login", Date.now());
            viewError.style.display = "none";
            viewError.innerHTML = ``;
            if(respuesta.data.redirect){
                window.location.href = respuesta.data.redirect;
            }else{
                location.reload();
            }
            setTimeout(async () => {
                PantallaCarga(0,document.body);
            }, 8000);
        }else{
            await PantallaCarga(0,document.body);
            if(respuesta.status == 422){
                viewError.style.display = "";
                viewError.innerHTML = `<p>${respuesta.message}<p>`;
            }else{
                alert(respuesta.message);
            }
        }
    }
}





