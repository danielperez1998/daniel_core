import { autoFetch,PantallaCarga,showAlert,crearInpBuscadorHtml, showToast, consumirStream} from "../lib/general";

const arrSystem = JSON.parse(
    document.getElementById('systems-data').textContent
);
const userData = JSON.parse(
    document.getElementById('user-data').textContent
);


inicio();

async function inicio(){
    try{
        listarSistemas();
        document.getElementById("nombreUsuario").textContent = userData.nombre;
        document.getElementById("correoUsuario").textContent = userData.email;        
    }catch(e){
        console.log(e)
    }

    PantallaCarga(0,document.body);
}

 function listarSistemas(){
    const template = document.getElementById("plantillas").querySelector(".viewSistema");
    let container = document.getElementById("systemContainer");
    container.innerHTML = "";
    for(let system of arrSystem){
        let view = template.cloneNode(true);
        renderSystem(view,system);
        actionSystem(view,system);
        container.append(view);
    }

    if(arrSystem.length == 0){
        container.innerHTML = `
            <h3 class="text-body-secondary p-4" >No tienes permisos sobre ningun sistema</h3>
        `;
    }

 }

 function renderSystem(view,system){
    var viewIcon = view.querySelector(".viewIcon");
    var viewTitle = view.querySelector(".viewTitle");
    var viewText = view.querySelector(".viewText");

    if(system.id == 1){
        viewIcon.innerHTML = `<i class="bi bi-box-seam fs-3"></i>`;
        viewTitle.innerHTML = `Administración`;
        viewText.innerHTML = `Gestiona usuarios, roles y permisos de acceso del sistema`;
    }else if(system.id == 2){
        viewIcon.innerHTML = `<i class="bi bi-file-earmark-text fs-3"></i>`;
        viewTitle.innerHTML = `Ordenes de compra`;
        viewText.innerHTML = `Gestiona aprobaciones y rechazos de las ordenes de compra`;
    }

 }

 function actionSystem(view,system){
    console.log(system);
    if(system.id == 1){
        
        view.addEventListener("click",()=>{
            navigate("/core");
        });

    }else if(system.id == 2){
        
        view.addEventListener("click",(e)=>{
            navigate("/app-oc");
        });          

    }else{
        view.addEventListener("click",(e)=>{
            showAlert({title:"Error",message:"El sistema aun no esta configurado para su acceso"});
        });          
    }

 }

 function navigate(url){
    PantallaCarga(1,document.body);
    window.location.href = url;
    setTimeout(() => {
        PantallaCarga(0,document.body);
    }, 8000);
 }