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

    loginController();
}

function loginController(){
    let originInp = document.getElementById("origen_usuario");
    originInp.innerHTML = "";
    for(let origin of arrOrigin){
        let option = document.createElement("option");
        option.textContent = origin.nombre;
        option.value = origin.id;
        originInp.append(option);

        console.log("aaaaaaaaaa")
        console.log(origin.id)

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
            "origen_usuario" : document.getElementById("origen_usuario").value,
            "login_usuario" : document.getElementById("login_usuario").value,
            "password_usuario" : document.getElementById("password_usuario").value,
            "_token" : document.getElementById("_token").value,
        };
        await PantallaCarga(1,document.body);
        var respuesta = await autoFetch('core/api/loginValidate',data);
        if(respuesta.success){
            console.log(respuesta.data);
            return;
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





