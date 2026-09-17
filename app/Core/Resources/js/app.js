import './bootstrap';



const viewJs = document.body.dataset.view;



import('./lib/session');
if(viewJs == "login"){
    import('./Login/login');
}else if(viewJs == "usuarios"){
    import('./usuario/usuario');
}else if(viewJs == "sin_permisos"){
    import('./Error/sin_permisos');

}else if(viewJs == "home"){
    import('./home/home');
}

