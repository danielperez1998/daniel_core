<!-- resources/views/auth/login.blade.php -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editor de archivos</title>
    <link id="favIcon" rel="icon" type="image/png" href="{{ asset('images/iconoValdivieso.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    
    <style>
        body {
            --letraColor: #000000;
            --letraColor2: #666666;
            --letraColor3: #cfcfcf;
            --letraColor4: #535353;
            --img-filter: invert(1) grayscale(100%) brightness(0.9);
            --bordeColor: #adadad;
            --colorBg1: #e9ecef;
            --colorBg1Hover1: #daf0da;

            --bgBody1: #415880;
            --colorBg2: #777777;
            --fileOkBg: #4CAF5080;
            --fileErrorBg: #ff60609a;
            --fileErrorBgHover: #ff40409a;

            --chipBg: #ffffff;
            --chipBgHover: #d8d8d8;

            /* VARIABLES DE PRIORIDAD (tema claro) */


            --estrellaPuntuacion: rgb(228, 194, 0);

            --menuBg: #343a40;
            --menuBgHover: #252a30;
            --menuBgSelect: #292e33;
            --menuBgHoverSelect: #252a30;
            
            --focoColor: rgb(129, 178, 224);
            --parpadeo1: #c2cee6;

            --bgHover1: #dadada;

            --bgFondoCarga: #e6e6e6;

            --autoComplete-bg: #ffffff;
            --autoComplete-letra: #000000;
            --autoComplete-hover: #c1c1c1;
            --autoComplete-borde: #a9a9a9;

            --autoComplete-activo: #1967D2;
            --autoComplete-letra-activo: #ffffff;

            --bg-estado1: #e9ecef;
            --br-estado1: #adadad;

            --bg-estado2: #e5ffe5;
            --br-estado2: #4dff88;


            --color-alta: #f8d1d1;
            --borde-alta: #bb9d9d;
        }

        body[data-bs-theme="dark"] {
            --letraColor: #ffffff;
            --letraColor2: #a8a8a8;
            --letraColor3: #cfcfcf;
            --letraColor4: #cfcfcf;
            --img-filter: invert(1) grayscale(100%) brightness(0.9);
            --bordeColor: #666666;
            --colorBg1: #2b2f33;
            --colorBg1Hover1: #363c42;
            --bgBody1: #192336;
            --colorBg2: #7a7a7a;
            --fileOkBg: #006c2855;
            --fileErrorBg: #6d1d1dc0;
            --fileErrorBgHover: #941e1ec0;


            --chipBg: #212529;
            --chipBgHover: #272c30;


            /* PRIORIDADES MODO OSCURO (opcional) */


            --estrellaPuntuacion: rgb(214, 182, 0);

            --menuBg: #343a40;
            --menuBgHover: #252a30;
            --menuBgSelect: #292e33;
            --menuBgHoverSelect: #252a30;
            --focoColor: rgb(52, 77, 128);
            --parpadeo1: #434955;

            --bgHover1: #505050;

            --bgFondoCarga: #b1b1b1;

            --autoComplete-bg: var(--bs-body-bg);
            --autoComplete-letra: #ffffff;
            --autoComplete-hover: rgb(65, 74, 83);
            --autoComplete-borde: #7a7a7a;

            --autoComplete-activo: #99C8FF;
            --autoComplete-letra-activo: #000000;


            --bg-estado1: #2b2f33;
            --br-estado1: #666666;

            --bg-estado2: #2A5A3F;
            --br-estado2: #666666;

            --color-alta: #3d3434;
            --borde-alta: #666666;            
        }

        .capaFondocarga {
            display: none;
            position: fixed;
            padding: 0px;
            left: 0px;
            top: 0px;
            right: 0px;
            bottom: 0px;
            width: 100%;
            height: 100vh;
            margin: auto;
            z-index: 2000;
            Background-color: var(--bgFondoCarga);
            opacity: 0.5;
            color: #000000;
        }

        body {
            background-color: var(--bgBody1);
        }

        .imgTemaColor {
            filter: var(--img-filter);
        }

        html,
        body {
            height: 100%;
            margin: 0;
            overflow: hidden;
            /* Oculta el scroll del body */
        }

        /* Scroll independiente */
        .scrollable {
            height: 100vh;
            overflow-y: auto;
        }



        #content {
            overflow: auto;
            display: flex;
            flex-direction: column;
        }

        #panelTicketContainer {
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            overflow: auto;

            margin-left: 10px;
            margin-right: 10px;
            border-radius: 15px;
            box-shadow: 0px 5px 15px rgba(0, 0, 0, 0.5);
        }

        #panelHead {
            padding: 5px 10px 0px 10px;
            /*border-bottom: 1px solid var(--bordeColor);*/
            background-color: #2b2f33;
            border-radius: 15px 15px 0px 0px;
        }

        #panelBody {
            flex: 1;
            overflow: auto;
            padding: 10px 0px 10px 0px;
            background-color: var(--bs-body-bg);
            border-radius: 0px 0px 15px 15px;
        }

 

        /* Sidebar fijo en pantallas grandes */
        @media (min-width: 992px) {

            #content {
                overflow: auto;
                display: flex;
                flex-direction: column;
            }

            #panelTicketContainer {
                flex-grow: 1;
                display: flex;
                flex-direction: column;
                overflow: auto;

                margin-left: 20px;
                margin-right: 20px;

                border-radius: 15px;
                box-shadow: 0px 5px 15px rgba(0, 0, 0, 0.5);
            }

            #panelHead {
                padding: 5px 10px 0px 10px;
                /*border-bottom: 1px solid var(--bordeColor);*/
                background-color: #2b2f33;
                border-radius: 15px 15px 0px 0px;


            }

            #panelBody {
                flex: 1;
                overflow: auto;
                padding: 10px;
                background-color: var(--bs-body-bg);
                border-radius: 0px 0px 15px 15px;

            }
        }

        .imgLogo {
            width: 100%;
            height: auto;
            object-fit: contain;
            /* mantiene proporción y no recorta */
        }

        .menu-button {
            background-color: var(--menuBg);
            color: var(--letraColor3);
            text-decoration: none;
            font-size: 15px;
            text-align: left;
            transition-duration: 0.2s;
            padding: 10px 5px 10px 15px;
            border: 1px solid #666666;
            font-weight: 600;
            border-top: none;
            border-left: none;
            border-right: none;
        }

        .menu-button:first-child {
            border-top: 1px solid #666666;
            /* Solo el primero tiene borde arriba */
        }

        .menu-button:hover {
            background-color: var(--menuBgHover);
            /* Green */
        }


        .modal-fullheight {}

        .modal-fullheight .modal-content {
            height: 100%;
        }

        .modal-content {
            background-color: #2b2f33;
        }

        .modal-header {
            color: white;
        }


        /* conedor de archivo*/

        .form-control {
            border: 1px solid var(--bordeColor);
        }
        .form-select {
            border: 1px solid var(--bordeColor);
        }

        .contenedorRadioButton {
            width: 100%;
            max-width: 600px;
            background-color: var(--bs-body-bg);
            border-radius: 15px;
            border: 1px solid var(--bordeColor);
        }

        .form-check-input[type="radio"] {
            border: 1px solid var(--bordeColor);
        }

        .form-check-input[type="radio"] {
            border: 1px solid var(--bordeColor);
        }
        .form-check-input[type="checkbox"] {
            border: 1px solid var(--bordeColor);
        }


    



        .modalAlerta {
            z-index: 2005;
        }

        .modal-backdrop.session-expired {
            z-index: 2001;
        }

        .autocompleteHtml {
            position: relative;
            display: inline-block;
        }

        .autocompleteHtml-listcontainer{
            position: absolute;
            border: 1px solid var(--autoComplete-borde);
            z-index: 99;
            /*position the autocomplete items to be the same width as the container:*/
            left: 0;
            right: 0;
            overflow: hidden;
        }

        .autocompleteHtml-scroll {
            max-height: 400px;
            overflow: auto;
        }

        .autocompleteHtml-list{
            min-width: max-content;
            display: flex;
            flex-direction: column;
        }
        

        .autocompleteHtml-item {
            width: 100%;
            box-sizing: border-box;
            flex: 0 0 auto;            
            padding: 10px;
            cursor: pointer;
            background-color: var(--autoComplete-bg);
            border-bottom: 1px solid var(--autoComplete-borde);
            min-height: 34px;
        }

        .autocompleteHtml-item:last-child {
            border-bottom: none;
        }        
        .autocompleteHtml-item:hover {
            background-color: var(--autoComplete-hover);
        }



        .abajo {
            top: 100%;
            margin-bottom: 20px;
            border-top: none;
            border-radius: 0px 0px 13px 0px;
        }

        .arriba {
            border-bottom: none;
            bottom: 100%;
            border-radius: 13px 0px 0px 0px;
        }


        /*when navigating through the items using the arrow keys:*/
        .autocomplete-active {
            background-color: var(--autoComplete-activo) !important;
            color: var(--autoComplete-letra-activo) !important;
        }


        .highlight-once {
            animation: highlightSides 1s ease-out 1;
        }

        @keyframes highlightSides {
            0% {
                box-shadow: 
                inset 10px 0 30px -10px rgba(0, 0, 255, 0),
                inset -10px 0 30px -10px rgba(0, 0, 255, 0);
            }

            50% {
                box-shadow: 
                inset 10px 0 40px -5px rgba(5, 34, 116, 0.9),
                inset -10px 0 40px -5px rgba(5, 34, 116, 0.9);
            }

            100% {
                box-shadow: 
                inset 10px 0 30px -10px rgba(0, 0, 255, 0),
                inset -10px 0 30px -10px rgba(0, 0, 255, 0);
            }
        }        

        .liFC:not(:first-child)::before {
            color: #d3d3d3 !important; /* Cambia 'red' al color que desees */
            content: "/"; /* Asegúrate de mantener el contenido si quieres el "/" */
        }

        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            
            background: transparent; /* fondo transparente */
            
            z-index: 10; /* encima de todo */
        }

        
        .hover-bg:hover {
            background-color: rgba(0, 0, 0, 0.116);
        }

        .cursor-pointer {
            cursor: pointer;
        }

        .carpeta-item.active {
            background-color: rgba(13, 110, 253, 0.2);
        }

        .estiloLink {
            /*color: var(--bs-link-color);*/
            color: white;
            font-weight: 600;
            text-decoration: underline;
            cursor: pointer;
        }

        .estiloLink:hover {
            color: var(--bs-link-hover-color);
        }

        .dropdown-item-danger {
            color: var(--bs-danger);
        }

        .dropdown-item-danger:hover,
        .dropdown-item-danger:focus {
            color: var(--bs-white);
            background-color: var(--bs-danger);
        }

        .dropdown-item-danger:active,
        .dropdown-item-danger.active {
            color: var(--bs-white);
            background-color: var(--bs-danger);
        }

        .dropdown-item-danger i {
            color: inherit;
        }

        .custom-tooltip {
            --bs-tooltip-bg: var(--bs-purple);
            --bs-tooltip-color: var(--bs-white);
            opacity: 1 !important;
        }        

        /* Transición permanente en todas las celdas */
        .table tbody tr td,
        .table tbody tr th {
            transition: background-color 0.45s ease, color 0.45s ease;
        }


        /* Fila editada */
        .table tbody tr.fila-editada td,
        .table tbody tr.fila-editada th {
            background-color: var(--focoColor) !important;
            font-weight: 600;
        }

        mark{
            padding: 0px;
            color: var(--letraColor2)
        }

        .txtGrupo {
            display: inline-block;
            max-width: 200px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
            vertical-align: middle;
        }

    </style>
    <script src="https://code.jquery.com/jquery-4.0.0.min.js"></script>


</head> 
<body data-app="core" data-view="usuarios" data-bs-theme="dark">
   
    <script>
        oldTheme();
        function oldTheme (){
            var savedTheme = localStorage.getItem('theme') || 'light';
            document.body.setAttribute('data-bs-theme', savedTheme);

        }
    </script>

    <nav class="navbar navbar-dark bg-dark fixed-top">
        <div class="container-fluid">
            <div class="d-flex justify-content-between p-1" style="width: 100%; overflow: auto;">
                <div class="col-auto">
                    <div style="width: 160px; max-width: 160px">
                        <i class="bi bi-building-fill-gear" style="color:white; font-size: 29px"></i>
                    </div>
                </div>
                <button class="navbar-toggler" type="button" data-bs-toggle="offcanvas" data-bs-target="#offcanvasNavbar">
                    <i class="navbar-toggler-icon"></i>
                </button>
            </div>

            <div class="offcanvas offcanvas-end text-bg-dark" tabindex="-1" id="offcanvasNavbar" aria-labelledby="offcanvasNavbarLabel">
                <div class="d-flex flex-column" style="min-height: 100dvh">
                    <div style="padding: 20px 5px 10px 20px;" class="d-flex justify-content-between">
                        <div class="d-flex align-items-center ">
                            <div style="width: 180px; max-width: 180px">
                                <i class="bi bi-building-fill-gear" style="color:white; font-size: 29px"></i>
                                <span>Menu</span>
                            </div>
                        </div>
                        <div>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                        </div>
                    </div>
               
                    <div id="menuBtnContainer" class="flex-grow-1 overflow-auto">

                        
               
                            <button
                               
                                class="menu-button"
                                style="width: 100%; text-align: left;"
                            >
                                <span style="display:inline-block; width: 10px;">

                                    
                                </span>

                             
                            </button>
               
                    </div>

                    <div class="" style="padding: 0px 15px 10px 15px;   border-style: solid; border-color: var(--bordeColor); border-width: 1px 0px 0px 0px;">
                        <div class="">
                            <div class="row flex-nowrap" >
                                <div class="col-auto align-self-center">
                                    <i style="font-size: 25px;" class="bi bi-person-circle"></i>
                                </div>
                                <div class="col-auto align-self-center">
                                    <span id="correo" style="color: grey;">
                                    
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="">
                            <div class="row flex-nowrap">
                                <div class="col-auto align-self-center">
                                    <i style="font-size: 25px;" class="bi bi-envelope-at"></i>
                                </div>
                                <div class="col-auto align-self-center">
                                    <span id="correo" style="color: grey;">
                                       
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="" style="margin-top: 10px;">
                            <div class="form-check form-switch" style="margin-top: 10px;">
                                <input class="form-check-input" type="checkbox" role="switch" id="checkViewMode">
                                <label class="form-check-label" for="checkViewMode">Modo oscuro</label>
                            </div>
                        </div>

                        
                        <div id="logoutForm">
                            <input type="hidden" id="salir" value="salir" >
                            <input type="hidden" id="salir_token" value="{{ csrf_token() }}">
                        </div>

                        <button id="btnLogout" type="button" class="btn btn-outline-danger" style="width: 100%; margin: 10px 10px 10px 0px;">
                            <div class="row justify-content-center">
                                <div class="col-auto"><i class="bi bi-box-arrow-left"></i></div>
                                <div class="col-auto">Salir</div>
                            </div>
                        </button>
                    </div>

                </div>
            </div>
        </div>
    </nav>  
         
    
    <div class="modal fade" id="modalEditar" tabindex="-1" aria-labelledby="modalEditarLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-lg modal-fullheight">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 style="margin-left: 10px;" class="modal-title fs-5">
                        Editar
                    </h1>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body d-flex flex-column" style="background-color: var(--bs-secondary-bg);">



                    <div class="cardDetalle card shadow-sm border-0 mb-3">
                        <div class="card-header">
                            <h5 class="mb-0">Usuario</h5>
                        </div>

                        <div class="card-body">
                            <div class="row">
                                <div class="col-4 fw-bold text-secondary">
                                    Origen
                                </div>
                                <div class="viewOrigen col-8">...</div>
                            </div>
                            <div class="row">
                                <div class="col-4 fw-bold text-secondary">
                                    Login
                                </div>
                                <div class="viewLogin col-8">...</div>
                            </div>

                            <div class="row">
                                <div class="col-4 fw-bold text-secondary">
                                    Nombre
                                </div>
                                <div class="viewNombre col-8">...</div>
                            </div>

                            <div class="row">
                                <div class="col-4 fw-bold text-secondary">
                                    Email
                                </div>
                                <div class="viewEmail col-8">...</div>
                            </div>                          
                            <div class="row">
                                <div class="col-4 fw-bold text-secondary">
                                    Grupo
                                </div>
                                <div class="viewGrupo col-8">...</div>
                            </div>                       
                        </div>
                    </div>

                    <div class="mt-3" >

                        <div class="d-flex gap-2">
                            <div class="input-group mb-2" style="max-width: 350px">
                                <input type="text" class="inpSearchGroup form-control"  placeholder="Buscar Grupo">
                                <span class="input-group-text">
                                    <i class="bi bi-search"></i>
                                </span>
                            </div>
                            <div>
                                <button class="btnFiltroGroup btn btn-secondary d-none">
                                    <i class="bi bi-funnel"></i>
                                </button>
                            </div>
                        </div>

                        <div class="groupContainer contenedorRadioButton p-3" style="max-width: none !important; min-height: 150px ">
    
                        </div>
                    </div>
                    <div class="mt-3" >

                        <div class="d-flex gap-2">
                            <div class="input-group mb-2" style="max-width: 350px">
                                <input type="text" class="inpSearchAction form-control"  placeholder="Buscar Accion">
                                <span class="input-group-text">
                                    <i class="bi bi-search"></i>
                                </span>
                            </div>
                            <div>
                                <button class="btnFiltroAction btn btn-secondary d-none">
                                    <i class="bi bi-funnel"></i>
                                </button>
                            </div>
                        </div>

                        <div class="contenedorRadioButton" 
                            style="
                            max-width: none !important;
                            height:400px;
                            display:flex;
                            flex-direction:column;
                            overflow:hidden;
                        ">
                            <div class="actionContainer p-3" style="            flex:1;
            overflow:auto;">

                            </div>
                        </div>
                    </div>


                </div>                
                <div class="modal-footer d-flex justify-content-between">
                    <div class="d-flex justify-content-start align-items-end">
                        <button class="btn btn-secondary" data-bs-dismiss="modal">
                            Cerrar
                        </button>                
                    </div>
                    <div>
                        <button class="btnGuardar btn btn-success">
                            <i class="bi bi-floppy me-2"></i>
                            Guardar
                        </button>
                    </div>                    
                </div>

            </div>
        </div>
    </div> 

    <div class="modal fade" id="modalAgregarUsuario" tabindex="-1" aria-labelledby="modalAgregarUsuarioLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-lg modal-fullheight">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 style="margin-left: 10px;" class="modal-title fs-5">
                        Agregar Usuario
                    </h1>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body d-flex flex-column" style="background-color: var(--bs-secondary-bg);">

                    <div class="userSearchContainer mb-3 mt-2" style="max-width: 466px;">

                    </div>

                    <div class="cardDetalle card shadow-sm border-0 mb-3">
                        <div class="card-header">
                            <h5 class="mb-0">Usuario</h5>
                        </div>

                        <div class="card-body">
                            <div class="row">
                                <div class="col-4 fw-bold text-secondary">
                                    Login
                                </div>
                                <div class="viewLogin col-8">dperez</div>
                            </div>

                            <div class="row">
                                <div class="col-4 fw-bold text-secondary">
                                    Nombre
                                </div>
                                <div class="viewNombre col-8">Daniel Perez</div>
                            </div>

                            <div class="row">
                                <div class="col-4 fw-bold text-secondary">
                                    Email
                                </div>
                                <div class="viewEmail col-8">dperez@grupovaldivieso.cl</div>
                            </div>                          
                            <div class="row">
                                <div class="col-4 fw-bold text-secondary">
                                    Centro costo
                                </div>
                                <div class="viewDep col-8">Informática</div>
                            </div>                       
                        </div>
                    </div>                    
                    <div class="rolesContainer contenedorRadioButton" style="max-width: none !important; ">

                    </div>

                </div>                
                <div class="modal-footer d-flex justify-content-between">
                    <div class="d-flex justify-content-start align-items-end">
                        <button class="btn btn-secondary" data-bs-dismiss="modal">
                            Cerrar
                        </button>                
                    </div>
                    <div>
                        <button class="btnGuardar btn btn-success">
                            <i class="bi bi-floppy me-2"></i>
                            Guardar
                        </button>
                    </div>                    
                </div>

            </div>
        </div>
    </div> 



    <div class="h-100 d-flex flex-column">
        <div style="height: 65.45px; width: 100%; min-width: 100%; min-height:65.45px;">
        </div>
        <!-- Contenido principal -->
        <div id="content" class="flex-grow-1">

            <div id="panelTicketContainer" class="" style="margin-top: 20px;">
                <div id="panelHead" style="">
                    <div class="d-flex justify-content-between">

                        <div id="containerPreferences" class="p-2 d-flex align-items-center gap-3">
                            <span style="color: white;">Usuarios del sistema</span>
                        </div>
                        <div class="p-2 align-items-center">
                         
                        </div>

                    </div>
                </div>
                <div id="panelBody" style=""> 
                    
		            <div id="barraBuscador" class="d-flex flex-wrap gap-2" style="padding: 20px 5px 20px 5px;">
                        <div class="" style="max-width: 450px; min-width: 150px; width: 100%;">
                            <div class="containerSearch">

                                <section style="width: 100%;" class="autocompleteHtml">
                                    <input class="form-control" type="text" autocomplete="off" placeholder="Buscar usuario">
                                    <input type="hidden" value="">
                                    <div class="autocompleteHtml-listcontainer abajo" style="display:none;">
                                        <div class="autocompleteHtml-scroll" tabindex="-1">
                                            <div class="autocompleteHtml-list"></div>
                                        </div>
                                    </div>
                                </section>

                            </div>
                        </div>
                        <div class="">
                            <button class="btnSearch btn btn-secondary">Buscar</button>
                        </div>
                    </div>

                    <div>
                        <div class="ms-2 d-flex gap-2 justify-content-between p-2">
                            <div class="d-flex">
                                <div id="viewDepFiltro" class="d-none d-flex align-items-center gap-1">
                                    (
                                    <i class="bi bi-building-fill-gear" style=" font-size: 1rem;"></i>
                                    <span id="nameActiveDep">aasdasdasd</span>
                                    <button type="button" class="d-none btnCloseFav btn p-0 border-0 bg-transparent ms-1" style="color: white;">
                                        <i class="bi bi-arrow-clockwise text-secondary" style="font-size: 1rem;"></i>
                                    </button>
                                    <input type="hidden" id="idDepActualSearch">
                                    )
                                </div>
                            </div>
                            <div class="pe-1">
                                <button id="btnAgregarUsuario" class="d-none btn btn-primary btn-sm">
                                    Agregar Usuario
                                </button>                                
                            </div>

                        </div>
                        <table id="tablaFileResult" class="table table-hover">
                            <thead class="">
                                <tr class="Encabezado">
                                    <th scope="col" style="color: var(--letraColor4);">
                                        Usuario
                                        <div id="spinnerExplore" class="spinner-border spinner-border-sm d-none" role="status">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                                    </th>
                                    <th scope="col" style="color: var(--letraColor4);">Correo</th>
                                    <th scope="col" style="color: var(--letraColor4);">Grupo</th>
                                    <th scope="col" style="color: var(--letraColor4); width: 20px;"></th>
                                </tr>
                            </thead>
                            <tbody id="bodyDocs" class="fade">
                                <tr class="emptyRow">
                                    <td><br></td>
                                    <td></td>
                                    <td></td>
                                    <td></td>
                                </tr> 
                            </tbody>
                        </table>

                        
                    </div>


                </div>
            </div>

            <div  style="background-color: transparent; height: 20px; min-height: 20px;">
                
            </div>
        </div>
    </div>
  

    <div style="display: none;" id="plantillas">

        <div>
            <table class="table table-hover">
                <thead class="">
                    <tr class="Encabezado">
                        <th scope="col" style="color: var(--letraColor4);">
                            Usuario
                            <div id="spinnerExplore" class="spinner-border spinner-border-sm d-none" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </th>
                        <th scope="col" style="color: var(--letraColor4);">Correo</th>
                        <th scope="col" style="color: var(--letraColor4);">Permisos</th>
                        <th scope="col" style="color: var(--letraColor4); width: 20px;"></th>
                    </tr>
                </thead>
                <tbody class="">
                    <tr class="viewUserRow">
                        <td style="padding:0; vertical-align: middle; max-width: 400px;">
                            <span class="d-flex align-items-center" style="padding: 10px; -webkit-user-drag: none; user-drag: none;">
                                <i style="font-size: 24px;" class="UserIcon bi bi-person-vcard"></i>
                                <!-- contenido -->
                                <div class="ms-2 d-flex flex-column">
                                    <!-- nombre -->
                                    <span class="nameUser fw-bold" style="color: var(--letraColor2); line-height: 1.1;">Daniel Perez</span>
                                </div>
                            </span>
                        </td>

                        <td class="viewCorreo" style="vertical-align: middle; white-space: nowrap; color: var(--letraColor2);">
                            <i class="bi bi-inbox-fill"></i>
                            <span class="nameEmail">dperez@grupovaldivieso.cl</span>
                        </td>

                        <td class="viewGrupo" style="vertical-align: middle; white-space: nowrap; color: var(--letraColor2);">
                            <i class="bi bi-building-fill"></i>
                            <span class="txtGrupo">2</span>
                        </td>

                        <td class="noHover" style="vertical-align: middle; white-space: nowrap;">

                            <div class="d-flex justify-content-center align-items-center gap-1 flex-nowrap">

                                <div class="dropdown">
                                    <button class="btnOpenMenu btn btn-sm btn-secondary" type="button" data-bs-toggle="dropdown" aria-expanded="false">

                                        <i class="bi bi-three-dots-vertical"></i>
                                    </button>

                                    <ul class="dropdown-menu">
                                        <li>
                                            <button class="btnEditar dropdown-item">
                                                <i class="bi bi-pencil-square me-2"></i>
                                                Editar
                                            </button>
                                        </li>                                       
                                    </ul>
                                </div>

                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>        
        </div>

		<div>
            <section style="width: 100%;" id="autoCompletHtmlElement" class="autocompleteHtml">
                <input class="form-control" type="text" autocomplete="off" placeholder="Buscar">
                <input type="hidden" value="">
                <div class="autocompleteHtml-listcontainer" style="display:none;">
                    <div class="autocompleteHtml-scroll" tabindex="-1">
                        <div class="autocompleteHtml-list">
    
                        </div>
                    </div>
                </div>
            </section>
        </div> 


        <div id="capaFondocarga" class="capaFondocarga">
            <div style="display: flex; align-items: center; justify-content: center; height: 100%; width: 100%;"> 
                <div class="d-flex align-items-center">
                    <strong class="noSelect">Cargando...</strong>
                    <div style="margin-left: 5px;" class="spinner-border ml-auto" role="status" aria-hidden="true"></div>
                </div>
            </div>
        </div>

        <div class="chip chipFile" style="margin: 5px;">
            <i class="bi bi-file-earmark-arrow-down"></i>
            <div class="chip-text">
                asasASas.txt
            </div>
        </div>

        <div class="toastTemplate toast d-none mb-3" role="alert" aria-live="assertive" aria-atomic="true" style="width: 100%;">
            <div class="toast-header">
                <div class="colorAlert me-2 rounded-circle bg-primary" style="width: 15px; height: 15px">

                </div>
                <strong class="me-auto">Bootstrap</strong>
                <small>just now</small>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body">
                Hello, world! This is a toast message.
            </div>
        </div> 


    </div>

    <input type="hidden" id="newSesion" value="{{session('newSesion')}}">
    <input type="hidden" id="mode" value="{{session('mode')}}">


    <div class="modalAlerta modal fade" id="modalAlerta" tabindex="-1" aria-labelledby="modalAlertaLabel" aria-hidden="true">
        <div class="modal-dialog ">
            <div class="modal-content">
                <div class="modal-header">
                    <h1 class="viewTitulo modal-title fs-5" >Modal title</h1>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" style="overflow: auto; background-color: var(--bs-secondary-bg); min-height: 80px;">
                    <span class="alertaMsg"></span>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btnCancelar btn btn-secondary">Cancelar</button>
                    <button type="button" class="btnOk btn btn-primary">Aceptar</button>
                </div>
            </div>
        </div>
    </div>

    <div id="toast-container" class="position-fixed top-0 end-0 p-2" style="z-index: 1100; width: 100%; max-width: 450px;">
 
    </div> 

    <div id="overlay" class="overlay d-none"></div>
    <!--
        <div style="z-index: 3000; position: absolute; bottom: 10px;">
            <button class="btn btn-primary" id="btnAccion">Accion</button>
        </div>
    -->  
    <script id="arrActions-data" type="application/json">
        @json($actions)
    </script>
    <script id="arrMenu-data" type="application/json">
        @json($menu)
    </script>


    <input type="hidden" id="csrf_token" value="{{ csrf_token() }}">

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])    

</body>



</html>