
import { autoFetch,PantallaCarga,showAlert,crearInpBuscadorHtml} from "../lib/general";
import {} from "../lib/session";


let globalUser = [];
let globalGroup = [];

inicio();

async function inicio(){

    await getDataCrud();
    await searchController();
    document.dispatchEvent(new CustomEvent("loadUserSearch"));
    listarAllUser();
}


async function searchController(){
    let container = document.getElementById("barraBuscador");
    let arrUserSearch = [];

    document.addEventListener("loadUserSearch",(e)=>{
        arrUserSearch.length = 0;
        
        for(var uss of globalUser){
            arrUserSearch.push({
                "valor" : uss.id,
                "nombre" : uss.nombre,
                "HtmlNombre" : `<div class='txtSearch'>${uss.nombre}</div>`,
            });
        }

    });

    let buscador = crearInpBuscadorHtml({arrData : arrUserSearch,direccion : "abajo", autoExpand : false});
    buscador.inpTexto.placeholder = "Buscar usuario";

    container.querySelector(".containerSearch").append(buscador.elemento);
}

async function getDataCrud(){

    PantallaCarga(1,document.body);
    var respuesta = await autoFetch("api/getDataUserCrud",{
        "_token" : document.getElementById("csrf_token").value,
    });
    PantallaCarga(0,document.body);
    if(respuesta.success){
        globalUser = respuesta.data.usuarios;
        globalGroup = respuesta.data.groups;

        console.log(globalUser);
        console.log(globalGroup);
    }else{
        showAlert({title : "Error", message : respuesta.message});  
    }

}

function listarAllUser(){
    let template = document.getElementById("plantillas").querySelector(".viewUserRow");
    let tableBody = document.getElementById("bodyDocs");
    tableBody.innerHTML = "";
    for(let user of globalUser){
        let view = template.cloneNode(true);
        renderUser(view,user);
        actionUser(view,user);
        tableBody.append(view);
    }
}

function renderUser(view,user){
    view.querySelector(".nameUser").textContent = user.nombre;
    view.querySelector(".nameEmail").textContent = user.email;
}

function actionUser(view,user){

}