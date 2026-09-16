import './bootstrap';


const app = document.body.dataset.app;
const viewJs = document.body.dataset.view;


if (app === "core") {
    import('./lib/session')
    import('./lib/session');
    if(viewJs == "login"){
        import('./Login/login');
    }else if(viewJs == "usuarios"){
        import('./usuario/usuario');
    }else if(viewJs == "sin_permisos"){
        import('./Error/sin_permisos');
    }
}

if (app === "sistema"){


}