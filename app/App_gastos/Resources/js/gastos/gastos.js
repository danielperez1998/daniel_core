import { autoFetch, PantallaCarga } from "../../../../Core/Resources/js/lib/general";
import {} from "../../../../Core/Resources/js/lib/session";
import { Menu } from "../lib/menu";

const arrMenu = JSON.parse(
    document.getElementById('arrMenu-data').textContent
);
const userData = JSON.parse(
    document.getElementById('user-data').textContent
);

inicio();

async function inicio(){
    try{
        new Menu({
            "arrMenu" : arrMenu,
            "container" : document.getElementById("menuBtnContainer"),
            "onNavigate" : (item)=>{
                navegar("/app-gastos" + item.route);
            }
        });

        document.getElementById("nombreUsuario").textContent = userData.nombre;
        document.getElementById("correoUsuario").textContent = userData.email;
    }catch(e){
        console.log(e)
    }

    PantallaCarga(0,document.body);
}

function navegar(url) {
    PantallaCarga(1,document.body);
    window.location.assign(url);
    setTimeout(() => {
        PantallaCarga(0,document.body);
    }, 8000);
}
