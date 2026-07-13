
import { autoFetch,PantallaCarga,showAlert,crearInpBuscadorHtml} from "../lib/general";
import {} from "../lib/session";


let globalUser = [];
let globalGroup = [];

const ActView = {
    "userRow" : null,

}

const modalEditar = document.getElementById('modalEditar');
modalEditar.addEventListener('hidden.bs.modal', function (event) {
    if(ActView.userRow){
        ActView.userRow.dispatchEvent(
            new CustomEvent(
                "resaltarOff", 
                {
                    detail : {}                 
                }
            )
        );

    }
});

modalEditar.addEventListener('show.bs.modal', function (event) {
    console.log("aaaaa")
    console.log(ActView.userRow)
    console.log("aaaaa")
    if(ActView.userRow){
        ActView.userRow.dispatchEvent(
            new CustomEvent(
                "resaltar", 
                {
                    detail : {
                        "permanente" : true,
                        "tiempo" : 1
                    },                       
                }
            )
        );

    }    
});



inicio();

async function inicio(){

    await getDataCrud();
    await searchController();
    await editarUserController();

    

    document.dispatchEvent(new CustomEvent("loadUserSearch"));
    listarAllUser();
}


async function searchController(){
    let container = document.getElementById("barraBuscador");
    let arrSearch = [];
    let buscador = null;
    document.addEventListener("loadUserSearch",(e)=>{
        arrSearch.length = 0;
        
        for(var uss of globalUser){
            arrSearch.push({
                "valor" : JSON.stringify({"id" : uss.id,"tipo" : "user"}) ,
                "nombre" : uss.nombre,
                "HtmlNombre" : `
                    <div class="d-flex justify-content-between align-items-center p-0">
                        <div class="txtSearch">
                            ${uss.nombre}
                        </div>
                        <div>
                            <i class="bi bi-person-vcard" style="font-size: 25px; color: var(--letraColor2)"></i>
                        </div>
                    </div>`,
            });
        }

        for(let group of globalGroup){
            arrSearch.push({
                "valor" : JSON.stringify({"id" : group.id,"tipo" : "group"}) ,
                "nombre" : group.nombre,
                "HtmlNombre" : `
                    <div class="d-flex justify-content-between align-items-center p-0">
                        <div class="txtSearch">
                            ${group.nombre}
                        </div>
                        <div>
                            <i class="bi bi-building-fill" style="font-size: 25px; color: var(--letraColor2)"></i>
                        </div>
                    </div>`,
            });
        }


    });


    container.querySelector(".btnSearch").onclick = function(){


        if(buscador.saveId.value != ""){
            //buscar por valor seleccionado
            var filtro = JSON.parse(buscador.saveId.value)
            
            for(var u of globalUser){
                u.view = false;
                if(filtro.tipo == "user"){
                    if(u.id == filtro.id){
                        u.view = true;
                    }
                }else if(filtro.tipo == "group"){
                    var g = u.groups.find(g => g.id == filtro.id);
                    if(g){
                        u.view = true;
                    }
                }
            }

        }else{
            //buscar por coincidencia de texto
            for(var u of globalUser){
                u.view = false;
                if(buscador.inpTexto.value != ""){
                    var resultIndex = u.strSearch
                        .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
                        .toUpperCase()
                        .indexOf(
                            buscador.inpTexto.value
                                .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
                                .toUpperCase()
                        );
                    if(resultIndex >= 0) {
                        u.view = true;
                    }
                }else{
                    u.view = true;
                }
            }
        }

        listarAllUser();

    }



    buscador = crearInpBuscadorHtml({arrData : arrSearch,direccion : "abajo", autoExpand : false});
    buscador.inpTexto.placeholder = "Buscar usuario";

    container.querySelector(".containerSearch").innerHTML = "";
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

        for(var u of globalUser){
            var strGroup = "";
            for(var g of u.groups){
                strGroup += g.nombre + " ";
            }
            u.view = true;
            u.strSearch = u.nombre + " " + u.email + " " + u.login + " " + strGroup;
        }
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

        if(user.view == true){
            let view = template.cloneNode(true);
            renderUser(view,user);
            actionUser(view,user);
            tableBody.append(view);
        }
    }
}

function renderUser(view,user){
    view.querySelector(".nameUser").textContent = user.nombre;
    view.querySelector(".nameEmail").textContent = user.email;


    var strGrupo = user.groups.map(g => g.nombre).join(", ");
    
    view.querySelector(".txtGrupo").textContent = strGrupo;
    view.querySelector(".viewGrupo").title = strGrupo;
}

function actionUser(view,user){

    let menu = view.querySelector(".dropdown");
    var modalActive = false;

    menu.querySelector(".btnOpenMenu").onclick = function(){
        modalActive = false;
        ActView.userRow = view;
        view.dispatchEvent(
            new CustomEvent(
                "resaltar", 
                {
                    detail : {
                        "permanente" : true,
                        "tiempo" : 1
                    },                  
                }
            )
        );
    } 

    menu.querySelector(".btnOpenMenu").addEventListener('hide.bs.dropdown', function () {
        if(!modalActive){
            view.dispatchEvent(
                new CustomEvent(
                    "resaltarOff", 
                    {
                        detail : {}                 
                    }
                )
            );
        }
    }); 

    menu.querySelector(".btnEditar").onclick = function(){
        modalActive = true;
        document.dispatchEvent(new CustomEvent("openEdit",
            {
                detail : {
                    "view" : view,
                    "user" : user,
                }                 
            }
        ));
    }


    view.addEventListener("resaltar",(e)=>{
        view.classList.add("fila-editada");
        if(e.detail.permanente){

        }else{
            setTimeout(() => {
                view.classList.remove("fila-editada");
            }, (e.detail.tiempo) * 1000);

        }
    });

    view.addEventListener("resaltarOff",()=>{
        view.classList.remove("fila-editada");
    });     

}


async function editarUserController(){
    let modal = document.getElementById("modalEditar");
    let view = null;
    let user = null;

    let userData = null;

    document.addEventListener("openEdit",async (e)=>{
        view = e.detail.view;
        user = e.detail.user;

        PantallaCarga(1,document.body);
        var respuesta = await autoFetch("api/getDataUserCrud",{
            "_token" : document.getElementById("csrf_token").value,
        });
        PantallaCarga(0,document.body);

        $(modal).modal("show");
    });
    
}