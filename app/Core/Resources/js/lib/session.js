import { autoFetch,PantallaCarga,showAlert } from "./general";

if(document.getElementById("btnLogout")){
    document.getElementById("btnLogout").onclick = async function(){

        var olvidar = false;

        if (this.dataset.olvidar !== undefined) {
            olvidar = this.dataset.olvidar == "true";
        }

        var data = {
            "olvidar" : olvidar,
            "_token" : document.getElementById("csrf_token").value,
        }
        
        PantallaCarga(1,document.body);
        await autoFetch('/core/json/cerrarSesion',data);
    
        localStorage.setItem("logout", Date.now());
        window.location.href = "/core/login";
    }
}

let viewMode = document.getElementById("checkViewMode");

viewMode.addEventListener('click', () => {
    var newTheme = document.body.getAttribute('data-bs-theme') === 'light' ? 'dark' : 'light';
    document.body.setAttribute('data-bs-theme', newTheme);
    localStorage.setItem('theme', newTheme);
});

oldTheme();
function oldTheme (){
    var savedTheme = localStorage.getItem('theme') || 'light';
    if(savedTheme == "dark"){
        viewMode.checked = true;
    }
}

if(document.body.dataset.idPage != 'Auth-login'){
    window.addEventListener("storage",async function (event) {
        if (event.key === "logout") {
            await showAlert({title: "Sesion cerrada",message:"Tu sesión se cerró, debes recargar la pagina"});
        }
    });
}else{
    window.addEventListener("storage",async function (event) {
        if (event.key === "logout") {
            location.reload();
        }
    });
}