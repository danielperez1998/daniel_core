
import { autoFetch,PantallaCarga,showAlert,crearInpBuscadorHtml, showToast, consumirStream} from "../lib/general";
import {} from "../lib/session";
import { v4 as uuidv4 } from "uuid";

let globalUser = [];
let globalGroup = [];

const arrActions = JSON.parse(
    document.getElementById('arrActions-data').textContent
);
const arrMenu = JSON.parse(
    document.getElementById('arrMenu-data').textContent
);
const userData = JSON.parse(
    document.getElementById('user-data').textContent
);


const ActView = {
    "userRow" : null,
}


let editorUser = null;
let userList = null;
let selectOrigin = null;
let createUserMaestro = null;
let menu = null;

inicio();

async function inicio(){
    try{
        await getDataCrud();
        userList = new UserList(globalUser,globalGroup);
    
        editorUser = new UserEdit({
            modal: document.getElementById("modalEditar"),
            onUserUpdated: (view, user) => {
                userList.renderUser(view, user);
            }
        });
    
        userList.onEditUser((data) => {
            editorUser.openEdit(data);
        });
    
        userList.onlockUser(async (data) => {
            await editorUser.lockUser(data);
            userList.renderUser(data.view, data.user);
        });
        
        userList.onUnlockUser(async (data) => {
            await editorUser.unlockUser(data);
            userList.renderUser(data.view, data.user);
        });
    
        createUserMaestro = new CreateUserMaestro({
            modal : document.getElementById("modalCrearUserMaestro"),
        });

        createUserMaestro.onCreateUser((user)=>{
            globalUser.unshift(user);
            userList.buscarUsuario();
        });
    
        selectOrigin = new selectUserOrigin({
            modal : document.getElementById("modalSelectOrigen"),
            arrOrigin : JSON.parse(
                document.getElementById('arrOrigin-data').textContent
            ),
            onSelect: (origen) => {
                console.log(origen);
                if(origen.id == 1){
                    showAlert({
                        title: "Función no disponible",
                        message: "Esta función no se encuentra disponible actualmente."
                    });
                }else if(origen.id == 2){
                    createUserMaestro.openForm();
                }
            },
            btnOpen: document.getElementById("btnAgregarUsuario"),       
        });

        menu = new Menu({
            "arrMenu" : arrMenu,
            "container" : document.getElementById("menuBtnContainer"),
            "onNavigate" : (item)=>{
                console.log(item);
                navegar(item.route.substring(1));
            }
        });

        document.getElementById("nombreUsuario").textContent = userData.nombre;
        document.getElementById("correoUsuario").textContent = userData.email;
    }catch(e){
        console.log(e)
    }

    PantallaCarga(0,document.body);
}

async function navegar(url) {
    PantallaCarga(1,document.body);
    window.location.assign(url);
    setTimeout(() => {
        PantallaCarga(0,document.body);
    }, 8000);
}

async function getDataCrud(){

    PantallaCarga(1,document.body);
    var respuesta = await autoFetch("json/getDataUserCrud",{
        "_token" : document.getElementById("csrf_token").value,
    });
    PantallaCarga(0,document.body);
    if(respuesta.success){
        globalUser.length = 0;
        globalGroup.length = 0;
        globalUser = respuesta.data.usuarios;
        globalGroup = respuesta.data.groups;
        for(var u of globalUser){
            var strGroup = u.groups.map(g => g.nombre).join(", ");

            u.view = true;
            u.strSearch = u.nombre + " " + u.email + " " + u.login + " " + strGroup;
        }
    }else{
        showAlert({title : "Error", message : respuesta.message});  
    }

}

class Menu {

    arrMenu = null;
    container = null;

    onnavigate = null;

    expandTemplate = null;
    collapseTemplate = null;
    itemFinalTemplate = null;

    constructor({
        "arrMenu": arrMenu,
        "container": container,
        "onNavigate" : onNavigate = null,
    }) {
        this.arrMenu = arrMenu;
        this.container = container;

        this.expandTemplate = document.createElement("div");
        this.expandTemplate.className = "d-flex justify-content-between btn btn-menu align-items-center p-0";
        this.expandTemplate.innerHTML = `
            <button type="button" class="btnNavigate w-100 text-start border-0 bg-transparent btn text-white">
                <span class="txtItem">
                    Usuarios
                </span>
            </button>
            <button type="button" class="me-2 btnExpand border-0 bg-transparent btn text-white" data-bs-toggle="collapse" aria-expanded="true">
                <i class="bi bi-chevron-down"></i>
            </button>
        `;
        this.collapseTemplate = document.createElement("div");
        this.collapseTemplate.className = "collapse show";
        this.collapseTemplate.innerHTML = `
        
        `;

        this.itemFinalTemplate = document.createElement("button");
        this.itemFinalTemplate.type = "button";
        this.itemFinalTemplate.className = "btn btn-menu w-100 text-start text-white";
        

        this.listarMenu();

        this.onnavigate = onNavigate;
    }

    onNavigate(callback){
        this.onnavigate = callback;
    }

    listarMenu() {

        this.container.innerHTML = "";

        const menu = this.crearNivel(this.arrMenu);

        this.container.appendChild(menu);
    }

    crearNivel(items) {

        const container = document.createElement("div");

        items.forEach(item => {

            const tieneHijos = item.child && item.child.length > 0;

            if (tieneHijos) {

                const collapseId = `menu-${item.action_id}`;

                let viewItem = this.expandTemplate.cloneNode(true);
                viewItem.querySelector(".txtItem").textContent = item.label;
                viewItem.querySelector(".btnExpand").setAttribute("data-bs-target", `#${collapseId}`);
                viewItem.querySelector(".btnExpand").setAttribute("aria-controls", `${collapseId}`);
                viewItem.querySelector(".btnNavigate").disabled = !item.permiso;
                viewItem.querySelector(".btnNavigate").addEventListener("click", () => {
                    this.onnavigate?.(item);
                });
                if(item.current_id){
                    viewItem.classList.replace("btn-menu", "btn-menu-select");
                }
                let collapse = this.collapseTemplate.cloneNode(true);
                collapse.id = collapseId;
                collapse.addEventListener('show.bs.collapse', (e) => {
                    viewItem.querySelector(".btnExpand").classList.remove('rotated');
                });
                collapse.addEventListener('hide.bs.collapse', () => {
                    viewItem.querySelector(".btnExpand").classList.add('rotated');
                });
                collapse.addEventListener('show.bs.collapse', (e) => {
                    e.stopPropagation();
                });

                collapse.addEventListener('hide.bs.collapse', (e) => {
                    e.stopPropagation();
                });                

                const hijos = this.crearNivel(item.child);
                hijos.classList.add("ms-3");

                collapse.appendChild(hijos);
                container.appendChild(viewItem);
                container.appendChild(collapse);

            }else{
                let viewItem = this.itemFinalTemplate.cloneNode(true);
                viewItem.disabled = !item.permiso;
                viewItem.textContent = `${item.label}`;
                viewItem.addEventListener("click", () => {
                    this.onnavigate?.(item);
                });
                if(item.current_id){
                    viewItem.classList.replace("btn-menu", "btn-menu-select");
                }                
                container.appendChild(viewItem);
            }

        });

        return container;
    }
    

}

class selectUserOrigin{
    
    modal = null;
    onSelect = null;

    inpOrigin = null;
    arrOrigin = [];

    btnOpen = null;

    constructor({
        "modal" : modal,
        "onSelect" : onSelect,
        "arrOrigin" : arrOrigin,
        "btnOpen" : btnOpen,
    }){
        this.modal = modal;
        this.onSelect = onSelect;

        this.inpOrigin = this.modal.querySelector(".userOrigin");
        this.arrOrigin = arrOrigin;
        this.btnOpen = btnOpen;

        this.loadInp();
        this.bindEvents();
    }

    bindEvents(){
        this.btnOpen.addEventListener("click",()=>{
            $(this.modal).modal("show");
        });

        this.modal.querySelector(".btnCrear").addEventListener("click",()=>{

            if(this.inpOrigin.value != ""){
                $(this.modal).find(':focus').blur();
                $(this.modal).modal("hide");
                this.onSelect(JSON.parse(this.inpOrigin.value));
            }else{
                showToast("Origen","Seleccione un origen","bg-danger")
            }

        });
    }
    loadInp(){
        this.inpOrigin.innerHTML = "<option value=''>--seleccione--</option>";

        for(let origin of this.arrOrigin){
            let option = document.createElement("option");
            option.textContent = origin.nombre;
            option.value = JSON.stringify(origin);
            this.inpOrigin.append(option);
        }
    }


}

class CreateUserMaestro{

    modal = null;

    arrSearch = [];
    buscador = null;

    selectUser = null;
    form = {
        "group" : [],
        "action" : [],
    }

    onCreateUserCallBack = null;

    
    actionController = null;

    constructor({
        "modal" : modal
    }){
        this.modal = modal;


        this.actionController = new checkAccordeon({
            accordeon : this.modal.querySelector(".actionAccordion"),
            arrData : arrActions,
            keyTitle : "sistema",
            keySubTitle : "nombre_rol",
            keyCheck : "nombre",
        });        

        this.iniciarBuscador();
        this.bindEvents();
        this.renderView();
    }

    bindEvents(){
        this.buscador.saveId.addEventListener("change",(e)=>{
            if(e.target.value != ""){
                this.selectUser = JSON.parse(e.target.value);
            }else{
                this.selectUser = null;
            }
            this.renderView();
        });

        this.modal.querySelector(".btnGuardar").addEventListener("click",async ()=>{
            await this.guardarUsuario();
        });

    }

    async guardarUsuario(){

        var val = true;
        if(!this.selectUser){
            val = false;
        }

        if(!val){
            showToast("Formulario","Debe seleccionar un usuario","bg-danger");
            return;
        }

        PantallaCarga(1,document.body);
        var respuesta = await autoFetch("json/agregarUserMaestro",{
            "idUserMaestro" : this.selectUser.idusuario,
            "action" : this.form.action,
            "_token" : document.getElementById("csrf_token").value,
        });
        PantallaCarga(0,document.body);

        if(respuesta.success){
            if(respuesta.data.newUser){
                let newUser = respuesta.data.newUser;
                var existe = globalUser.some(user => user.id == newUser.id);
                if (!existe) {
                    this.onCreateUserCallBack(newUser);
                    $(this.modal).modal("hide");
                }
            }
        }else{
            showAlert({title : "Error", message : respuesta.message});  
        }        
    }

    onCreateUser(callback) {
        this.onCreateUserCallBack = callback;
    }

    renderView() {
        this.modal.querySelector(".viewLogin").textContent = this.selectUser?.login_usuario ?? "";
        this.modal.querySelector(".viewNombre").textContent = this.selectUser?.nombre_usuario ?? "";
        this.modal.querySelector(".viewEmail").textContent = this.selectUser?.mail_usuario ?? "";
        this.modal.querySelector(".viewDep").textContent = this.selectUser?.nombre_centrocosto ?? "";
    }

    async openForm() {
        if(this.arrSearch.length == 0){
            await this.getUserMaestro();
        }
        this.form.action.length = 0;
        this.form.group.length = 0;
        this.selectUser = null;

        this.actionController.init({
            onchange : (inpCheck,data)=>{
                var aForm = this.form.action.find(af => af.id == data.id);
                if(aForm){
                    var index = this.form.action.indexOf(aForm);
                    this.form.action.splice(index,1);
                }
                //crea la action y cancela si es redundante
                var aValue = structuredClone(data);
                if(inpCheck.checked){
                    aValue.action = "add";
                }else{
                    return;
                }

                this.form.action.push(aValue);             

            },
            onList : (inpCheck,data)=>{
                inpCheck.checked = false;
            }
        });
        if(this.buscador){
            this.buscador.saveId.value = "";
            this.buscador.saveId.dispatchEvent(new Event("change", { bubbles: true }));
            this.buscador.inpTexto.value = "";
        }
        $(this.modal).modal("show");
    }

    async getUserMaestro(){
        PantallaCarga(1,document.body);
        var respuesta = await autoFetch("json/getUserMaestro",{
            "_token" : document.getElementById("csrf_token").value,
        });
        PantallaCarga(0,document.body);
        if(respuesta.success){
            
            this.arrSearch.length = 0;
            for(var uss of respuesta.data){
                this.arrSearch.push({
                    "valor" : JSON.stringify(uss) ,
                    "nombre" : uss.nombre_usuario,
                    "HtmlNombre" : `
                        <div class="d-flex justify-content-between align-items-center p-0">
                            <div class="txtSearch">
                                ${uss.nombre_usuario}
                            </div>
                            <div>
                                <i class="bi bi-person-vcard text-body-secondary" style="font-size: 25px;"></i>
                            </div>
                        </div>`,
                });
            }

        }else{
            showAlert({title : "Error", message : respuesta.message});  
        }
    }

    iniciarBuscador(){
        this.buscador = crearInpBuscadorHtml({arrData : this.arrSearch,direccion : "abajo", autoExpand : true});
        this.buscador.inpTexto.placeholder = "Buscar usuario";
        this.modal.querySelector(".userSearchContainer").innerHTML = "";
        this.modal.querySelector(".userSearchContainer").append(this.buscador.elemento);
    }    

}

class UserList{

    arrSearch = [];
    globalUser = [];
    globalGroup = [];

    buscador = null;
    container = null;

    btnFiltro = null;

    onEditUserCallBack = null;

    onlockUserCallBack = null;
    
    onUnlockUserCallBack = null;

    constructor(globalUser,globalGroup){
        
        this.globalUser = globalUser;
        this.globalGroup = globalGroup;

        this.container = document.getElementById("barraBuscador");
        this.btnFiltro = this.container.querySelector(".btnFiltro");

        this.bindEvents();
        this.cargarBuscador();
        this.iniciarBuscador();

        this.buscarUsuario();
    }

    bindEvents() {
        this.container.querySelector(".btnSearch").addEventListener("click", () => {
            this.buscarUsuario();
        });
        this.btnFiltro.addEventListener("click", () => {
            this.quitarFiltro();
        });
    }

    quitarFiltro(){
        for(let user of this.globalUser){
            user.view = true
        }
        this.listarAllUser();
    }

    cargarBuscador() {
        this.arrSearch.length = 0;
        for(var uss of this.globalUser){
            this.arrSearch.push({
                "valor" : JSON.stringify({"id" : uss.id,"tipo" : "user"}) ,
                "nombre" : uss.nombre,
                "HtmlNombre" : `
                    <div class="d-flex justify-content-between align-items-center p-0">
                        <div class="txtSearch">
                            ${uss.nombre}
                        </div>
                        <div>
                            <i class="bi bi-person-vcard text-body-secondary" style="font-size: 25px;"></i>
                        </div>
                    </div>`,
            });
        }

        for(let group of this.globalGroup){
            this.arrSearch.push({
                "valor" : JSON.stringify({"id" : group.id,"tipo" : "group"}) ,
                "nombre" : group.nombre,
                "HtmlNombre" : `
                    <div class="d-flex justify-content-between align-items-center p-0">
                        <div class="txtSearch">
                            ${group.nombre}
                        </div>
                        <div>
                            <i class="bi bi-building-fill text-body-secondary" style="font-size: 25px;"></i>
                        </div>
                    </div>`,
            });
        }        
    }

    iniciarBuscador(){
        this.buscador = crearInpBuscadorHtml({arrData : this.arrSearch,direccion : "abajo", autoExpand : false});
        this.buscador.inpTexto.placeholder = "Buscar usuario";
        this.container.querySelector(".containerSearch").innerHTML = "";
        this.container.querySelector(".containerSearch").append(this.buscador.elemento);
    }

    buscarUsuario(){

        if(this.buscador.saveId.value != ""){
            //buscar por valor seleccionado
            var filtro = JSON.parse(this.buscador.saveId.value)
            
            for(var u of this.globalUser){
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
            for(var u of this.globalUser){
                u.view = false;
                if(this.buscador.inpTexto.value != ""){
                    var resultIndex = u.strSearch
                        .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
                        .toUpperCase()
                        .indexOf(
                            this.buscador.inpTexto.value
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

        this.listarAllUser();
    }
 
    async listarAllUser(){
        let template = document.getElementById("plantillas").querySelector(".viewUserRow");
        let tableBody = document.getElementById("bodyDocs");

        tableBody.classList.remove("show");
        
        await new Promise(resolve => setTimeout(resolve, 200)); // espera a que se oculte los resultados actuales

        tableBody.innerHTML = "";
        

        var valFiltro = false;
        for(let user of this.globalUser){
            if(user.view == true){
                let view = template.cloneNode(true);
                this.renderUser(view,user);
                this.actionUser(view,user);
                tableBody.append(view);
            }else{
                valFiltro = true;
            }
        }

        if(valFiltro){
            this.btnFiltro.classList.remove("d-none");
        }else{
            this.btnFiltro.classList.add("d-none");
        }

        tableBody.classList.add("show");


    }    

    renderUser(view,user){

        view.querySelector(".nameUser").textContent = user.nombre;
        view.querySelector(".nameEmail").textContent = user.email;


        var strGrupo = user.groups.map(g => g.nombre).join(", ");
        
        if(strGrupo != ""){
            view.querySelector(".txtGrupo").textContent = strGrupo;
            view.querySelector(".iconGrupo").classList.remove("bi-dash-lg");
            view.querySelector(".iconGrupo").classList.add("bi-building-fill");
        }else{
            view.querySelector(".iconGrupo").classList.remove("bi-building-fill");
            view.querySelector(".iconGrupo").classList.add("bi-dash-lg");
            view.querySelector(".txtGrupo").textContent = ``;
        }

        var menu = view.querySelector(".dropdown");
        menu.querySelector(".btnBloquear").classList.add("d-none");
        menu.querySelector(".btnDesbloquear").classList.add("d-none");

        if(user.activo){
            menu.querySelector(".btnBloquear").classList.remove("d-none");
        }else{
            menu.querySelector(".btnDesbloquear").classList.remove("d-none");
        }



        view.querySelector(".viewGrupo").title = strGrupo;

    }

    actionUser(view,user){

        let menu = view.querySelector(".dropdown");
        var modalActive = false;

        menu.querySelector(".btnOpenMenu").addEventListener("click", () => {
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
        }); 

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

        menu.querySelector(".btnEditar").addEventListener("click", () => {
            modalActive = true;
            this.onEditUserCallBack?.({ view, user });
        });

        menu.querySelector(".btnBloquear").addEventListener("click", () => {
            this.onlockUserCallBack?.({ view, user });
        });
        menu.querySelector(".btnDesbloquear").addEventListener("click", () => {
            this.onUnlockUserCallBack?.({ view, user });
        });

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

    onEditUser(callback) {
        this.onEditUserCallBack = callback;
    }

    onlockUser(callback){
        this.onlockUserCallBack = callback;
    }
    onUnlockUser(callback){
        this.onUnlockUserCallBack = callback;
    }

}

class UserEdit{

    modal = null;

    view = null;
    user = null;
    userData = null;

    form = {
        "group" : [],
        "action" : [],
    }

    grupoController = null;
    actionController = null;
    /**
        * @type {(view: HTMLElement, user: Object) => void}
    */
    onUserUpdated = null;

    constructor({
        "modal": modal,
        "onUserUpdated": onUserUpdated,
    }){
        this.modal = modal;
        this.actionController = new checkAccordeon({
            accordeon : this.modal.querySelector(".actionAccordion"),
            arrData : arrActions,
            keyTitle : "sistema",
            keySubTitle : "nombre_rol",
            keyCheck : "nombre",
        });

        this.grupoController = new checkExpandSearch({
            view : this.modal.querySelector(".grupoUserView"),
            arrData : globalGroup,
            keyGrupo : "nombre_origin",
            keycheck : "nombre",
            keyId : "id",
        });
        this.onUserUpdated = onUserUpdated;

        this.bindEvents();
    }


    async guardarCambios() {

        var val = true;

        if(this.form.action.length == 0 && this.form.group.length == 0){
            val = false;
        }

        if(!val){
            showToast("Formulario","no ha realizado ningun cambio", "bg-danger");
            return;
        }
        

        PantallaCarga(1,document.body);
        var respuesta = await autoFetch("json/updateUserEdit",{
            "userId" : this.user.id,
            "action" : this.form.action,
            "group" : this.form.group,
            "_token" : document.getElementById("csrf_token").value,
        });
        PantallaCarga(0,document.body);
        if(respuesta.success){
            
            if(respuesta.data.usuario){
                Object.assign(this.user, respuesta.data.usuario);
                this.user.view = true;
                this.renderView();

            }
            showToast("Cambios realizados", "Los cambios se guardaron correctamente.", "bg-success");
            // actualizar y renderizar todo
        }else{
            showAlert({title : "Error", message : respuesta.message});  
        }        
    }

    async openEdit({"view": view,"user":user}) {
        this.view = view;
        this.user = user;
        
        this.form.group.length = 0;
        this.form.action.length = 0;

        var val = await this.getDataUser();
        if(val){
            this.renderView();
            this.actionController.init({
                onchange : (inpCheck,data)=>{

                    // borra la instencion que existia antes para crear una nueva
                    var aForm = this.form.action.find(af => af.id == data.id);
                    if(aForm){
                        var index = this.form.action.indexOf(aForm);
                        this.form.action.splice(index,1);
                    }

                    let aUser = this.user.actions.find(au => au.id == data.id);
                    //crea la action y cancela si es redundante
                    var aValue = structuredClone(data);
                    if(inpCheck.checked){
                        aValue.action = "add";
                        if(aUser){
                            return;
                        }
                    }else{
                        aValue.action = "remove";
                        if(!aUser){
                            return;
                        } 
                    }
                    this.form.action.push(aValue);             

                },
                onList : (inpCheck,data)=>{
                    let aUser = this.user.actions.find(au => au.id == data.id);
                    if(aUser){
                        inpCheck.checked = true;
                    }
                }
            });

            this.grupoController.init({
                onchange : (inpCheck,data)=>{
                //elimina el existente                    
                    var gForm = this.form.group.find(gf => gf.id == data.id);
                    if(gForm){
                        var index = this.form.group.indexOf(gForm);
                        this.form.group.splice(index,1); 
                    }

                    let gUser = this.user.groups.find(gu => gu.id == data.id);

                    //crea la action y cancela si es redundante
                    var gValue = structuredClone(data);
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
                    this.form.group.push(gValue);
                },                
                onList : (inpCheck,data)=>{
                    let gUser = this.user.groups.find(gu => gu.id == data.id);
                    if(gUser){
                        inpCheck.checked = true;
                    }
                },
            });
        }else{
            this.view.dispatchEvent(new CustomEvent("resaltarOff", 
                    {
                        detail : {}                 
                    }
                )
            );
        }
    }
    
    async lockUser({"view": view,"user":user}) {

        if(!await showAlert({title : "Bloquear usuario", message : "¿Esta seguro de realizar esta operacion?",confirm: true})){
            return;
        }

        PantallaCarga(1,document.body);
        var respuesta = await autoFetch("json/bloquearUsuario",{
            "userId" : user.id,
            "_token" : document.getElementById("csrf_token").value,
        });
        PantallaCarga(0,document.body);
        if(respuesta.success){
            user.activo = false;
            showToast("Operación exitosa",respuesta.message,"bg-success")
        }else{
            await showAlert({title : "Error", message : respuesta.message});
        }

    }

    async unlockUser({"view": view,"user":user}) {

        if(!await showAlert({title : "Desbloquear usuario", message : "¿Esta seguro de realizar esta operacion?",confirm: true})){
            return;
        }

        PantallaCarga(1,document.body);
        var respuesta = await autoFetch("json/desbloquearUsuario",{
            "userId" : user.id,
            "_token" : document.getElementById("csrf_token").value,
        });
        PantallaCarga(0,document.body);
        if(respuesta.success){
            user.activo = true;
            showToast("Operación exitosa",respuesta.message,"bg-success")
        }else{
            await showAlert({title : "Error", message : respuesta.message});
        }

    } 

    async getDataUser(){
        var val = false;
        PantallaCarga(1,document.body);
        var respuesta = await autoFetch("json/getDataUserEdit",{
            "id" : this.user.id,
            "_token" : document.getElementById("csrf_token").value,
        });
        PantallaCarga(0,document.body);

        if(respuesta.success){
            Object.assign(this.user, respuesta.data);// conserva la referencia
            this.user.view = true;
            val = true;
        }else{
            await showAlert({title : "Error", message : respuesta.message});
        }
        return val;
    }

    renderView(){
        var strGrupo = this.user.groups.map(g => g.nombre).join(", ");
        this.user.strSearch = this.user.nombre + " " + this.user.email + " " + this.user.login + " " + strGrupo;
        this.modal.querySelector(".viewOrigen").textContent = this.user.origin.nombre;
        this.modal.querySelector(".viewLogin").textContent = this.user.login;
        this.modal.querySelector(".viewNombre").textContent = this.user.nombre;
        this.modal.querySelector(".viewEmail").textContent = this.user.email;
        this.modal.querySelector(".viewGrupo").textContent = `[ ${strGrupo} ]`;
        
        
        this.onUserUpdated(this.view, this.user);

        $(this.modal).modal("show");
    }

    bindEvents() {

        //btn guardar cambios
        this.modal.querySelector(".btnGuardar").addEventListener("click",(e)=>{
            this.guardarCambios();
        });

        // eventos del modal
        this.modal.addEventListener('hidden.bs.modal', function (event) {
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

        this.modal.addEventListener('show.bs.modal', function (event) {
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
    }
}

class checkAccordeon{

    arrData = [];
    accordeon = null;

    keyTitle = null;
    keySubTitle = null;
    keyCheck = null;

    itemTemplate = null;
    checkTemplate = null;
    subTitleTemplate = null;

    onchange = null;
    onList = null;

    constructor({
        "arrData" : arrData,
        "accordeon" : accordeon,
        "keyTitle" : keyTitle,
        "keySubTitle" : keySubTitle,
        "keyCheck" : keyCheck,        
    }){
        this.arrData = arrData;
        this.accordeon = accordeon; 
        this.keyTitle = keyTitle;
        this.keySubTitle = keySubTitle;
        this.keyCheck = keyCheck;        
    }

    init({
        "onchange": onchange,
        "onList": onList,
    }){

        this.onchange = onchange;
        this.onList = onList;

        this.itemTemplate = document.createElement("div");
        this.itemTemplate.classList.add("accordion-item");
        this.itemTemplate.innerHTML = `
            <h2 class="accordion-header">
                <button
                    style="background-color: transparent; color: inherit; box-shadow: none;"
                    class="accordion-button collapsed" type="button" data-bs-toggle="collapse">
                </button>
            </h2>

            <div class="accordion-collapse collapse">
                <div class="accordion-body bg-body-secondary">
                </div>
            </div>
        `;

        this.checkTemplate = document.createElement("div");
        this.checkTemplate.classList.add("ms-3");
        //${a.nombre}
        this.checkTemplate.innerHTML = `
            <div class="form-check">
                <label data-tipo="action" class="form-check-label">
                    <input class="inpCheck form-check-input" type="checkbox">
                    <span class="checkLabel"></span>
                </label>
            </div>
        `;

        this.subTitleTemplate = document.createElement("div");
        this.subTitleTemplate.classList.add("mb-2","mt-1", "border", "rounded", "p-2","shadow","bg-body");
        this.subTitleTemplate.innerHTML = `
            <div class="d-flex mb-2">
                <div class="subTitle pe-1 ps-1" style="font-family: monospace;" data-state="expanded">-</div>
                <span class="subTitleTxt"></span>
            </div>
            <div class="subTitleBody">

            </div>
        `;


        this.listarAccordeon();     
    }

    listarAccordeon() {

        this.accordeon.innerHTML = "";

        this.arrData.sort((a, b) => 
            a[this.keyTitle].localeCompare(b[this.keyTitle]) ||
            a[this.keySubTitle].localeCompare(b[this.keySubTitle]) ||
            a[this.keyCheck].localeCompare(b[this.keyCheck])
        );

        let currentTitle = null;
        let currentSubTitle = null;

        let item = null;
        let bodyItem = null;
        let subtitle = null;

        for (const data of this.arrData) {

            // Cambió el título principal
            if (data[this.keyTitle] !== currentTitle) {

                currentTitle = data[this.keyTitle];
                currentSubTitle = null;

                item = this.itemTemplate.cloneNode(true);

                const button = item.querySelector(".accordion-button");
                button.textContent = currentTitle;
                
                
                const id = `accordion-${uuidv4()}`;
                button.dataset.bsTarget = `#${id}`;
                button.setAttribute("aria-controls", id);
                item.querySelector(".accordion-collapse").id = id;

                bodyItem = item.querySelector(".accordion-body");

                this.accordeon.appendChild(item);
            }

            // Cambió el subtítulo
            if (data[this.keySubTitle] !== currentSubTitle) {
                currentSubTitle = data[this.keySubTitle];
                
                subtitle = this.subTitleTemplate.cloneNode(true);
                subtitle.querySelector(".subTitleTxt").textContent = currentSubTitle;

                bodyItem.appendChild(subtitle);
            }

            // Checkbox
            const check = this.checkTemplate.cloneNode(true);

            check.querySelector(".checkLabel").textContent = data[this.keyCheck];

            const inpCheck = check.querySelector(".inpCheck");
            this.onList?.(inpCheck, data);
            inpCheck.addEventListener("change", () => {
                this.onchange?.(inpCheck, data);
            });
            
            subtitle.querySelector(".subTitleBody").appendChild(check);
        }
    }

}

class checkExpandSearch{

    arrData = [];
    keyGrupo = null;
    keycheck = null;
    keyId = null;

    view = null;
    inpSearch = null;
    btnSearch = null;
    btnFiltro = null;
    
    container = null;

    expandTemplate = null;
    checkTemplate = null;

    onchange = null;
    onList = null;

    constructor({
        "arrData" : arrData,
        "view" : view,
        "keyGrupo" : keyGrupo,
        "keycheck" : keycheck,
        "keyId" : keyId
    }){
        
        this.arrData = arrData;

        this.view = view;

        this.inpSearch = view.querySelector(".inpSearch");
        this.btnSearch = view.querySelector(".btnSearch");
        this.btnFiltro = view.querySelector(".btnFiltro");
        this.container = view.querySelector(".checkContainer");

        this.keyGrupo = keyGrupo;
        this.keycheck = keycheck;
        this.keyId = keyId;
  
        this.bindEvents();
    }

    init({
        "onchange": onchange,
        "onList": onList,
    }){

        this.onchange = onchange;
        this.onList = onList;

        this.expandTemplate = document.createElement("div");
        this.checkTemplate = document.createElement("div");
        //${a.nombre_rol[0].toUpperCase() + a.nombre_rol.slice(1)}
        this.expandTemplate.innerHTML = `
            <div class="bloqueGrupo">

                <div class="d-flex">
                    <div class="expandGrupo btn p-0 border-0 bg-transparent" style="font-family: monospace;">[+]</div>
                    <div class="ms-2 grupoLabel"></div> 
                </div>

                <div class="expandArea ps-4">


                </div>

            </div>
        `;

        this.checkTemplate.classList.add("form-check");
        //${a.nombre}
        this.checkTemplate.innerHTML = `
            <label data-tipo="action" class="form-check-label">
                <input class="inpCheck form-check-input" type="checkbox">
                <span class="checkLabel"></span>
            </label>
        `;

        this.listarActionEdit();     
    }

    bindEvents(){
        this.btnFiltro.addEventListener("click",(e) => {
            this.filtrarCheck("");
            this.evaluateBtnFiltro();
            this.inpSearch.focus();            
        });
        this.btnSearch.addEventListener("click",(e) => {
            this.filtrarCheck(this.inpSearch.value);
            this.evaluateBtnFiltro();            
        });
        this.inpSearch.addEventListener("input",(e) => {
            this.filtrarCheck(e.target.value);
            this.evaluateBtnFiltro();            
        });
    }

    listarActionEdit(){
        this.container.innerHTML = "";
        this.arrData.sort((a, b) => 
            a[this.keyGrupo].localeCompare(b[this.keyGrupo]) ||
            a[this.keycheck].localeCompare(b[this.keycheck])     
        );

        var lastGrupo = null;
        let grupoC = null; 

        for(let data of this.arrData){

            if(data[this.keyGrupo] != lastGrupo){
                const nuevoGrupo = this.expandTemplate.cloneNode(true);
                nuevoGrupo.querySelector(".grupoLabel").textContent = data[this.keyGrupo];

                nuevoGrupo.querySelector(".expandGrupo").addEventListener("click",(e)=>{
                    this.expandAction(nuevoGrupo);
                });
                
                nuevoGrupo.querySelector(".expandGrupo").dataset.state = "expanded";
                nuevoGrupo.querySelector(".expandGrupo").innerText = "[-]";



                this.container.append(nuevoGrupo);

                grupoC = nuevoGrupo;
            }

            if(grupoC){
                let checkC = this.checkTemplate.cloneNode(true);
                checkC.querySelector(".checkLabel").textContent = data[this.keycheck];


                let inpCheck = checkC.querySelector(".inpCheck");
                this.onList?.(inpCheck,data);
                
                inpCheck.addEventListener("change", (e) => {
                    this.onchange?.(inpCheck,data);
                });
                
                grupoC.querySelector(".expandArea").append(checkC);
            }
            lastGrupo = data[this.keyGrupo];
        }
    }

    

    filtrarCheck(search){

        let arrBloqueGrupo = this.container.querySelectorAll(".bloqueGrupo");

        for(let bloqueView of arrBloqueGrupo){
            let grupoTxt = bloqueView.querySelector(".grupoLabel").innerText;
            let resultIndexGrupo = grupoTxt
                .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
                .toUpperCase()
                .indexOf(
                    search
                        .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
                        .toUpperCase()
                );

            let arrCheckView = bloqueView.querySelector(".expandArea").querySelectorAll(".form-check");
            
            if(resultIndexGrupo > -1){ // coincide con el rollabel y muestra todo
                for(let checkView of arrCheckView){
                    checkView.classList.remove("d-none");
                }
            }else{
                // evalua accion por accion
                for(let checkView of arrCheckView){
                    let checkTxt = checkView.querySelector(".checkLabel").innerText;
                    let resultIndexCheck = checkTxt
                        .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
                        .toUpperCase()
                        .indexOf(
                            search
                                .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
                                .toUpperCase()
                        );
                    if(resultIndexCheck == -1){
                        checkView.classList.add("d-none");

                    }else{
                        checkView.classList.remove("d-none")
                        // o puedes seguir evaluando subniveles ahi cosa tuya
                    }
                }

            } 
            
            this.expandEvaluate(bloqueView);
        }
    }

    expandEvaluate(bloqueView){
        
        let expandBtn = bloqueView.querySelector(".expandGrupo");

        let arrChecks = bloqueView
            .querySelector(".expandArea")
            .querySelectorAll(".form-check");

        let arrHidden = bloqueView
            .querySelector(".expandArea")
            .querySelectorAll(".form-check.d-none");

        if(arrHidden.length == 0){
            expandBtn.dataset.state = "expanded";
            expandBtn.innerText = "[-]";
            return;
        }

        if(arrHidden.length == arrChecks.length){
            expandBtn.dataset.state = "collapsed";
            expandBtn.innerText = "[+]";
            return;
        }

        if(arrHidden.length > 0 && arrHidden.length < arrChecks.length){
            expandBtn.dataset.state = "filtered";
            expandBtn.innerText = "[~]";
            return;
        }
    }

    expandAction(bloqueView){

        let expand = bloqueView.querySelector(".expandGrupo");
        let state = expand.dataset.state;

        let arrCheck = bloqueView
            .querySelector(".expandArea")
            .querySelectorAll(".form-check");

        if(state == "expanded"){
            //ocultar todo
            arrCheck.forEach(vA => vA.classList.add("d-none"));
        }else if(state == "collapsed"){
            //mostrar todo
            arrCheck.forEach(vA => vA.classList.remove("d-none"));
        }else if(state == "filtered"){
            //mostrar todo
            arrCheck.forEach(vA => vA.classList.remove("d-none"));
        }

        this.expandEvaluate(bloqueView);
        this.evaluateBtnFiltro();
    }

    evaluateBtnFiltro(){
        var noView = this.container.querySelectorAll(".d-none");
        if(noView.length > 0){
            this.btnFiltro.classList.remove("d-none");
        }else{
            this.btnFiltro.classList.add("d-none");
        }
    }

}