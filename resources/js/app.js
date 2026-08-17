import './bootstrap';


const app = document.body.dataset.app;
const viewJs = document.body.dataset.view;


if (app === "core") {

    import('./DanielCore/lib/session');
    if(viewJs == "login"){
        import('./DanielCore/Login/login');
    }else if(viewJs == "usuarios"){
        import('./DanielCore/usuario/usuario');
    }else if(viewJs == "sin_permisos"){
        import('./DanielCore/Error/sin_permisos');
    }
}

if (app === "sistema"){


}