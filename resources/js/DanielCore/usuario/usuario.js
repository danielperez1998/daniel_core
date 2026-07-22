
import { autoFetch,PantallaCarga,showAlert,crearInpBuscadorHtml} from "../lib/general";
import {} from "../lib/session";


let globalUser = [];
let globalGroup = [];

const arrActions = JSON.parse(
    document.getElementById('arrActions-data').textContent
);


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

    console.log(arrActions);
    $(document.getElementById("modalEditar")).modal("show");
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
            var strGroup = u.groups.map(g => g.nombre).join(", ");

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
    tableBody.classList.remove("show");
    
    for(let user of globalUser){
        if(user.view == true){
            let view = template.cloneNode(true);
            renderUser(view,user);
            actionUser(view,user);
            tableBody.append(view);
        }
    }

    setTimeout(() =>{
        tableBody.classList.add("show");
    },200);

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


    let form = {

        "group" : [],
        "action" : [],
    }

    document.addEventListener("openEdit",async (e)=>{
        view = e.detail.view;
        user = e.detail.user;


        form.group.length = 0;
        form.action.length = 0;

        PantallaCarga(1,document.body);
        var respuesta = await autoFetch("api/getDataUserEdit",{
            "id" : user.id,
            "_token" : document.getElementById("csrf_token").value,
        });
        PantallaCarga(0,document.body);

        if(respuesta.success){
            
            Object.assign(user, respuesta.data);// conserva la referencia
            user.view = true;
            var strGrupo = user.groups.map(g => g.nombre).join(", ");
            user.strSearch = user.nombre + " " + user.email + " " + user.login + " " + strGrupo;

            renderUser(view,user);

            modal.querySelector(".viewOrigen").textContent = user.origin.nombre;
            modal.querySelector(".viewLogin").textContent = user.login;
            modal.querySelector(".viewNombre").textContent = user.nombre;
            modal.querySelector(".viewEmail").textContent = user.email;
            modal.querySelector(".viewGrupo").textContent = `[ ${strGrupo} ]`;
            

            listarGroupEdit();
            listarActionEdit();
            $(modal).modal("show");
        }else{

            await showAlert({title : "Error", message : respuesta.message});
            view.dispatchEvent(new CustomEvent("resaltarOff", 
                    {
                        detail : {}                 
                    }
                )
            );

        }
    });

    modal.querySelector(".inpSearchGroup").addEventListener("input",(e)=>{
        var arrViewGroup = modal.querySelector(".groupContainer").querySelectorAll(".form-check");
        var valFiltro = false;
        for(var v of arrViewGroup){
            var vTxt = v.innerText;
            var resultIndex = vTxt
                .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
                .toUpperCase()
                .indexOf(
                    e.target.value
                        .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
                        .toUpperCase()
                );
            v.classList.remove("d-none")
            if(resultIndex == -1){
                v.classList.add("d-none");
                valFiltro = true;
            }
        }

        if(valFiltro){
            modal.querySelector(".btnFiltroGroup").classList.remove("d-none");
        }else{
            modal.querySelector(".btnFiltroGroup").classList.add("d-none");
        }
    });

    modal.querySelector(".btnFiltroGroup").onclick = function(){
        var arrViewGroup = modal.querySelector(".groupContainer").querySelectorAll(".form-check");
        for(var v of arrViewGroup){
            v.classList.remove("d-none");
        }
        modal.querySelector(".btnFiltroGroup").classList.add("d-none");
        modal.querySelector(".inpSearchGroup").focus();
    }

    function listarGroupEdit(){
        modal.querySelector(".groupContainer").innerHTML = "";
        for(let g of globalGroup){
            let d = document.createElement("div");
            d.classList.add("form-check");
            d.innerHTML = `
                <label class="form-check-label">
                    <input class="inpGroup form-check-input" type="checkbox">
                    ${g.nombre}
                </label>
            `; 
            
            let inpCheck = d.querySelector(".inpGroup");
            let gUser = user.groups.find(gu => gu.id == g.id);
            if(gUser){
                inpCheck.checked = true;
            }
            inpCheck.onchange = function(){
                //elimina el existente
                var gForm = form.group.find(gf => gf.id == g.id);
                if(gForm){
                    var index = form.group.indexOf(gForm);
                    form.group.splice(index,1); 
                }
                //crea la action y cancela si es redundante
                var gValue = structuredClone(g);
                if(inpCheck.checked){
                    gValue.action = "add";
                    if(gUser){
                        return;
                    }
                }else{
                    gValue.action = "remove";
                    if(!gUser){
                        return;
                    } 
                }
                form.group.push(gValue);
            }

            modal.querySelector(".groupContainer").append(d);
        }

    }



    
    modal.querySelector(".inpSearchAction").addEventListener("input",(e)=>{

        var arrViewAction = modal.querySelector(".actionContainer").querySelectorAll(".actionLabel");
        for(var a of arrViewAction){
            var vTxt = a.innerText;
            var resultIndex = vTxt
                .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
                .toUpperCase()
                .indexOf(
                    e.target.value
                        .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
                        .toUpperCase()
                );
            a.parentElement.classList.remove("d-none")
            if(resultIndex == -1){
                a.parentElement.classList.add("d-none");
            }
        }

        var arrViewRol = modal.querySelector(".actionContainer").querySelectorAll(".rolLabel");
        for(var a of arrViewRol){
            var vTxt = a.innerText;
            var resultIndex2 = vTxt
                .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
                .toUpperCase()
                .indexOf(
                    e.target.value
                        .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
                        .toUpperCase()
                );
            if(resultIndex2 > -1){
                var arrSubAction = a.parentElement.querySelector(".subActionContainer").querySelectorAll(".form-check");
                Array.from(arrSubAction).forEach(vA => vA.classList.remove("d-none"));
            }
        }

        var noView = modal.querySelector(".actionContainer").querySelectorAll(".d-none");
        if(noView.length > 0){
            modal.querySelector(".btnFiltroAction").classList.remove("d-none");
        }else{
            modal.querySelector(".btnFiltroAction").classList.add("d-none");
        }
    }); 

    modal.querySelector(".btnFiltroAction").onclick = function(){
        var arrViewAction = modal.querySelector(".actionContainer").querySelectorAll(".d-none");
        for(var a of arrViewAction){
            a.classList.remove("d-none");
        }
        modal.querySelector(".btnFiltroGroup").classList.add("d-none");
        modal.querySelector(".inpSearchAction").focus();
    }
    

    function listarActionEdit(){

        modal.querySelector(".actionContainer").innerHTML = "";

        arrActions.sort((a, b) => 
            a.nombre_rol.localeCompare(b.nombre_rol) ||
            a.nombre.localeCompare(b.nombre)        
        );
       
        
        var lastRol = null;
        
        let rolC = null;                                               
        for(let a of arrActions){

            if(a.nombre_rol != lastRol){
                rolC = document.createElement("div");
                rolC.innerHTML = `
                    <div class="actionGroup">
                        <span>- </span>
                        <span data-tipo="groupAction" class="rolLabel">${a.nombre_rol[0].toUpperCase() + a.nombre_rol.slice(1)}</span>
                        <div class="subActionContainer mt-1 ps-2">
                        
                        </div>
                    </div> 
                `;
                modal.querySelector(".actionContainer").append(rolC);
            }

            if(rolC){
                let d = document.createElement("div");
                d.classList.add("form-check");
                d.innerHTML = `
                    <label data-tipo="action" class="actionLabel form-check-label">
                        <input class="inpAction form-check-input" type="checkbox">
                        ${a.nombre}
                    </label>
                `; 

                let inpCheck = d.querySelector(".inpAction");

                let aUser = user.actions.find(au => au.id == a.id);
                if(aUser){
                    inpCheck.checked = true;
                }
                
                inpCheck.onchange = function(){
                  
                    var aForm = form.action.find(af => af.id == a.id);
                    if(aForm){
                        var index = form.action.indexOf(aForm);
                        form.action.splice(index,1);
                    }
                    //crea la action y cancela si es redundante
                    var aValue = structuredClone(a);
                    if(inpCheck.checked){
                        aValue.action = "add";
                        if(aUser){
                            console.log(form.action);
                            return;
                        }
                    }else{
                        aValue.action = "remove";
                        if(!aUser){
                            console.log(form.action);
                            return;
                        } 
                    }
                    form.action.push(aValue);             
                    console.log(form.action);
                }
                rolC.querySelector(".subActionContainer").append(d);
            }
            lastRol = a.nombre_rol;
        }



    }    




}