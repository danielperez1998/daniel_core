import './bootstrap';



const viewJs = document.body.dataset.view;



import('./lib/session');
if(viewJs == "login"){
    import('./login/login');
}else if(viewJs == "usuarios"){
    import('./usuario/usuario');
}else if(viewJs == "home"){
    import('./home/home');
}

