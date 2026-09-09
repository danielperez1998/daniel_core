
import { autoFetch,PantallaCarga,showAlert,crearInpBuscadorHtml, showToast} from "../lib/general";
import {} from "../lib/session";


let globalUser = [];
let globalGroup = [];

const arrActions = JSON.parse(
    document.getElementById('arrActions-data').textContent
);


const ActView = {
    "userRow" : null,
}


let editorUser = null;
let userList = null;
let selectOrigin = null;
let createUserMaestro = null;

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

    }catch(e){

    }

    PantallaCarga(0,document.body);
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
    }else{
        showAlert({title : "Error", message : respuesta.message});  
    }

}


// para administar la creacion del usuario segun el origen maestro
// hay que definir en la vista como se administrara la creacion de los diferentes origenes
// visualmente hablando, donde estaran los accesos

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


    constructor({
        "modal" : modal
    }){
        this.modal = modal;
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


        //buscador de las acciones
        this.modal.querySelector(".inpSearchAction").addEventListener("input",(e)=>{

            var arrViewAction = this.modal.querySelector(".actionContainer").querySelectorAll(".actionLabel");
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

            var arrViewRol = this.modal.querySelector(".actionContainer").querySelectorAll(".rolLabel");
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

            var noView = this.modal.querySelector(".actionContainer").querySelectorAll(".d-none");
            if(noView.length > 0){
                this.modal.querySelector(".btnFiltroAction").classList.remove("d-none");
            }else{
                this.modal.querySelector(".btnFiltroAction").classList.add("d-none");
            }
        }); 

        this.modal.querySelector(".btnFiltroAction").addEventListener("click", () => {
            var arrViewAction = this.modal.querySelector(".actionContainer").querySelectorAll(".d-none");
            for(var a of arrViewAction){
                a.classList.remove("d-none");
            }
            this.modal.querySelector(".btnFiltroAction").classList.add("d-none");
            this.modal.querySelector(".inpSearchAction").focus();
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
        var respuesta = await autoFetch("api/agregarUserMaestro",{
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

        this.listarActionEdit();
    }

    async openForm() {
        if(this.arrSearch.length == 0){
            await this.getUserMaestro();
        }
        $(this.modal).modal("show");
    }

    async getUserMaestro(){
        PantallaCarga(1,document.body);
        var respuesta = await autoFetch("api/getUserMaestro",{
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


    listarActionEdit(){
        this.modal.querySelector(".actionContainer").innerHTML = "";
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
                this.modal.querySelector(".actionContainer").append(rolC);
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
                
                inpCheck.addEventListener("change", () => {
                  
                    var aForm = this.form.action.find(af => af.id == a.id);
                    if(aForm){
                        var index = this.form.action.indexOf(aForm);
                        this.form.action.splice(index,1);
                    }
                    //crea la action y cancela si es redundante
                    var aValue = structuredClone(a);
                    if(inpCheck.checked){
                        aValue.action = "add";
                    }else{
                        return;
                    }

                    this.form.action.push(aValue);             
                    console.log(this.form.action);
                });
                
                rolC.querySelector(".subActionContainer").append(d);
            }
            lastRol = a.nombre_rol;
        }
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

    /**
        * @type {(view: HTMLElement, user: Object) => void}
    */
    onUserUpdated = null;

    constructor({
        "modal": modal,
        "onUserUpdated": onUserUpdated,
    }){
        this.modal = modal;
        this.onUserUpdated = onUserUpdated;

        this.bindEvents();
    }


    async guardarCambios() {
        console.log(this.form.action);
        console.log(this.form.group);
        console.log(this.user);

        var val = true;

        if(this.form.action.length == 0 && this.form.group.length == 0){
            val = false;
        }

        if(!val){
            showToast("Formulario","no ha realizado ningun cambio", "bg-danger");
            return;
        }
        

        PantallaCarga(1,document.body);
        var respuesta = await autoFetch("api/updateUserEdit",{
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
        var respuesta = await autoFetch("api/bloquearUsuario",{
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
        var respuesta = await autoFetch("api/desbloquearUsuario",{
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
        var respuesta = await autoFetch("api/getDataUserEdit",{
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
        
        this.listarGroupEdit();
        this.listarActionEdit();
        $(this.modal).modal("show");
    }

    bindEvents() {

        //btn guardar cambios
        this.modal.querySelector(".btnGuardar").addEventListener("click",(e)=>{
            this.guardarCambios();
        });
        //buscador para los grupos
        this.modal.querySelector(".inpSearchGroup").addEventListener("input",(e)=>{
            var arrViewGroup = this.modal.querySelector(".groupContainer").querySelectorAll(".form-check");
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
                this.modal.querySelector(".btnFiltroGroup").classList.remove("d-none");
            }else{
                this.modal.querySelector(".btnFiltroGroup").classList.add("d-none");
            }
        });

        //quita filtro en el buscador de grupo
        this.modal.querySelector(".btnFiltroGroup").addEventListener("click", () => {
            var arrViewGroup = this.modal.querySelector(".groupContainer").querySelectorAll(".form-check");
            for(var v of arrViewGroup){
                v.classList.remove("d-none");
            }
            this.modal.querySelector(".btnFiltroGroup").classList.add("d-none");
            this.modal.querySelector(".inpSearchGroup").focus();
        });

        //buscador de las acciones
        this.modal.querySelector(".inpSearchAction").addEventListener("input",(e)=>{

            var arrViewAction = this.modal.querySelector(".actionContainer").querySelectorAll(".actionLabel");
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

            var arrViewRol = this.modal.querySelector(".actionContainer").querySelectorAll(".rolLabel");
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

            var noView = this.modal.querySelector(".actionContainer").querySelectorAll(".d-none");
            if(noView.length > 0){
                this.modal.querySelector(".btnFiltroAction").classList.remove("d-none");
            }else{
                this.modal.querySelector(".btnFiltroAction").classList.add("d-none");
            }

        }); 

        this.modal.querySelector(".btnFiltroAction").addEventListener("click", () => {
            var arrViewAction = this.modal.querySelector(".actionContainer").querySelectorAll(".d-none");
            for(var a of arrViewAction){
                a.classList.remove("d-none");
            }
            this.modal.querySelector(".btnFiltroAction").classList.add("d-none");
            this.modal.querySelector(".inpSearchAction").focus();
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



    listarGroupEdit(){
        this.modal.querySelector(".groupContainer").innerHTML = "";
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
            let gUser = this.user.groups.find(gu => gu.id == g.id);
            if(gUser){
                inpCheck.checked = true;
            }
            inpCheck.addEventListener("change", () => {
                //elimina el existente
                var gForm = this.form.group.find(gf => gf.id == g.id);
                if(gForm){
                    var index = this.form.group.indexOf(gForm);
                    this.form.group.splice(index,1); 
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
                this.form.group.push(gValue);
            });

            this.modal.querySelector(".groupContainer").append(d);
        }

    }

    listarActionEdit(){
        this.modal.querySelector(".actionContainer").innerHTML = "";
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
                  

                    <div class="">

                        <div class="rolLabel text-body-secondary">
                            [+] ${a.nombre_rol[0].toUpperCase() + a.nombre_rol.slice(1)}
                        </div>

                        <div class="subActionContainer ps-4">


                        </div>

                    </div>


                `;
                this.modal.querySelector(".actionContainer").append(rolC);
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

                let aUser = this.user.actions.find(au => au.id == a.id);
                if(aUser){
                    inpCheck.checked = true;
                }
                
                inpCheck.addEventListener("change", () => {
                  
                    var aForm = this.form.action.find(af => af.id == a.id);
                    if(aForm){
                        var index = this.form.action.indexOf(aForm);
                        this.form.action.splice(index,1);
                    }
                    //crea la action y cancela si es redundante
                    var aValue = structuredClone(a);
                    if(inpCheck.checked){
                        aValue.action = "add";
                        if(aUser){
                            console.log(this.form.action);
                            return;
                        }
                    }else{
                        aValue.action = "remove";
                        if(!aUser){
                            console.log(this.form.action);
                            return;
                        } 
                    }
                    this.form.action.push(aValue);             
                    console.log(this.form.action);
                });
                
                rolC.querySelector(".subActionContainer").append(d);
            }
            lastRol = a.nombre_rol;
        }
    }

    

}