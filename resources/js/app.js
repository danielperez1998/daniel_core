import './bootstrap';


const app = document.body.dataset.app;
const viewJs = document.body.dataset.view;


if (app === "core") {

    import('./DanielCore/lib/session');
    if(viewJs == "login"){
        import('./DanielCore/login/login');
    }
}

if (app === "sistema"){


}