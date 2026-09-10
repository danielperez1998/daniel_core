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
            --letraColor2: #555d66;
            --letraColor3: #d7dbe0;
            --letraColor4: #626a73;

            --bordeColor: #c7ccd2;

            --focoColor: rgb(174, 202, 230);

            --bgFondoCarga: #dfe3e8;

            --autoComplete-bg: #f8f9fa;
            --autoComplete-hover: #e4e7eb;
            --autoComplete-borde: #c2c7ce;

            --autoComplete-activo: #1967D2;
            --autoComplete-letra-activo: #ffffff;



            .btn-darkcustom {
                --bs-btn-color: #fff;
                --bs-btn-bg: #212529;
                --bs-btn-border-color: #212529;
                --bs-btn-hover-color: #fff;
                --bs-btn-hover-bg: #424649;
                --bs-btn-hover-border-color: #373b3e;
                --bs-btn-focus-shadow-rgb: 66, 70, 73;
                --bs-btn-active-color: #fff;
                --bs-btn-active-bg: #4d5154;
                --bs-btn-active-border-color: #373b3e;
                --bs-btn-active-shadow: inset 0 3px 5px rgba(0, 0, 0, 0.125);
                --bs-btn-disabled-color: #fff;
                --bs-btn-disabled-bg: #212529;
                --bs-btn-disabled-border-color: #212529;
            }

        }

        body[data-bs-theme="dark"] {
            --letraColor2: #a8a8a8;
            --letraColor3: #cfcfcf;
            --letraColor4: #cfcfcf;

            --bordeColor: #666666;

            --focoColor: rgb(52, 77, 128);

            --bgFondoCarga: #b1b1b1;

            --autoComplete-bg: var(--bs-body-bg);
            --autoComplete-hover: rgb(65, 74, 83);
            --autoComplete-borde: #7a7a7a;

            --autoComplete-activo: #99C8FF;
            --autoComplete-letra-activo: #000000;


            .btn-darkcustom {
                --bs-btn-color: #fff;
                --bs-btn-bg: #6c757d;
                --bs-btn-border-color: #6c757d;
                --bs-btn-hover-color: #fff;
                --bs-btn-hover-bg: #5c636a;
                --bs-btn-hover-border-color: #565e64;
                --bs-btn-focus-shadow-rgb: 130, 138, 145;
                --bs-btn-active-color: #fff;
                --bs-btn-active-bg: #565e64;
                --bs-btn-active-border-color: #51585e;
                --bs-btn-active-shadow: inset 0 3px 5px rgba(0, 0, 0, 0.125);
                --bs-btn-disabled-color: #fff;
                --bs-btn-disabled-bg: #6c757d;
                --bs-btn-disabled-border-color: #6c757d;
            }
            
        }

        .capaFondocarga {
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

        .modal-fullheight .modal-content {
            height: 100%;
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

        .input-group-text{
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


        .overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            
            background: transparent; /* fondo transparente */
            
            z-index: 10; /* encima de todo */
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
<body data-app="core" data-view="usuarios" data-bs-theme="light" class="bg-body-secondary text-body">
   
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

                    <div class="border-top border-secondary" style="padding: 0px 15px 10px 15px;">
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
            <div class="modal-content bg-dark">
                <div class="modal-header text-white">
                    <h1 style="margin-left: 10px;" class="modal-title fs-5">
                        Editar
                    </h1>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body d-flex flex-column bg-body-secondary">



                    <div class="cardDetalle card shadow border-1 mb-3">
                        <div class="card-header text-body-secondary">
                            <h5 class="mb-0">Usuario</h5>
                        </div>

                        <div class="card-body text-body-secondary">
                            <div class="row">
                                <div class="col-4 fw-bold">
                                    Origen
                                </div>
                                <div class="viewOrigen col-8">...</div>
                            </div>
                            <div class="row">
                                <div class="col-4 fw-bold">
                                    Login
                                </div>
                                <div class="viewLogin col-8">...</div>
                            </div>

                            <div class="row">
                                <div class="col-4 fw-bold">
                                    Nombre
                                </div>
                                <div class="viewNombre col-8 text-primary">...</div>
                            </div>

                            <div class="row">
                                <div class="col-4 fw-bold">
                                    Email
                                </div>
                                <div class="viewEmail col-8 text-primary">...</div>
                            </div>                          
                            <div class="row">
                                <div class="col-4 fw-bold">
                                    Grupo
                                </div>
                                <div class="viewGrupo col-8">...</div>
                            </div>                       
                        </div>
                    </div>

                    <div class="mt-3 grupoUserView" >

                        <div class="d-flex gap-2">
                            <div class="input-group mb-2" style="max-width: 350px">
                                <input type="text" class="inpSearch form-control"  placeholder="Buscar grupo">
                                <div class="btnSearch btn btn-outline-secondary input-group-text">
                                    <i class="bi bi-search"></i>
                                </div>
                            </div>
                            <div>
                                <button class="btnFiltro btn btn-secondary d-none">
                                    <i class="bi bi-funnel"></i>
                                </button>
                            </div>
                        </div>

                        <div class="contenedorRadioButton shadow" 
                            style="
                            max-width: none !important;
                            height:250px;
                            display:flex;
                            flex-direction:column;
                            overflow:hidden;
                        ">
                            <div class="checkContainer p-3" style="flex:1; overflow:auto;">

                            </div>
                        </div>
                    </div>
                    <div class="mt-3 actionView" >

                        <div class="d-flex gap-2">
                            <div class="input-group mb-2" style="max-width: 350px">
                                <input type="text" class="inpSearch form-control"  placeholder="Buscar Accion">
                                <div class="btnSearch btn btn-outline-secondary input-group-text">
                                    <i class="bi bi-search"></i>
                                </div>
                            </div>
                            <div>
                                <button class="btnFiltro btn btn-secondary d-none">
                                    <i class="bi bi-funnel"></i>
                                </button>
                            </div>
                        </div>

                        <div class="contenedorRadioButton shadow" 
                            style="
                            max-width: none !important;
                            height:400px;
                            display:flex;
                            flex-direction:column;
                            overflow:hidden;
                        ">
                            <div class="checkContainer p-3" style="flex:1; overflow:auto;">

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

    <div class="modal fade" id="modalSelectOrigen" tabindex="-1" aria-labelledby="modalSelectOrigenLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-md">
            <div class="modal-content bg-dark">
                <div class="modal-header text-white">
                    <h1 style="margin-left: 10px;" class="modal-title fs-5">
                        Crear usuario
                    </h1>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 bg-body-secondary">

                    <div class="mb-4">
                        <h6 class="fw-semibold mb-1">
                            Selecciona el origen
                        </h6>

                        <small class="text-body-secondary">
                            Indica desde dónde se originará el usuario.
                        </small>
                    </div>

                    <div class="mb-3 pb-4">
                        <label for="origen_usuario" class="form-label fw-semibold">
                            Origen
                        </label>

                        <select tabindex="1"
                                id="origen_usuario"
                                class="userOrigin form-select">
                            <option value="" selected disabled>
                                Selecciona un origen...
                            </option>
                        </select>
                    </div>

                </div>               
                <div class="modal-footer d-flex justify-content-between">
                    <div class="d-flex justify-content-start align-items-end">
                        <button class="btn btn-secondary" data-bs-dismiss="modal">
                            Cerrar
                        </button>                
                    </div>
                    <div>
                        <button class="btnCrear btn btn-primary">
                            <i class="bi bi-plus-circle"></i>
                            Crear
                        </button>
                    </div>                    
                </div>

            </div>
        </div>
    </div>
    
    <div class="modal fade" id="modalCrearUserMaestro" tabindex="-1" aria-labelledby="modalAgregarUsuarioLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-lg modal-fullheight">
            <div class="modal-content bg-dark">
                <div class="modal-header text-white">
                    <h1 style="margin-left: 10px;" class="modal-title fs-5">
                        Nuevo usuario
                    </h1>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body d-flex flex-column bg-body-secondary">

                    <div class="mb-1 p-1">
                        <h6 class="fw-semibold mb-1">
                            Selecciona el usuario
                        </h6>

                        <small class="text-body-secondary">
                            Busca y selecciona el usuario que deseas incorporar.
                            Sus credenciales provienen de la base de datos maestros. <br>
                        </small>
                    </div>

                    <div class="userSearchContainer mb-3 mt-2" style="max-width: 466px;">

                    </div>

                    <div class="cardDetalle card shadow border-1 mb-3">
                        <div class="card-header text-body-secondary">
                            <h5 class="mb-0">Datos del usuario</h5>
                        </div>

                        <div class="card-body text-body-secondary">
                            <div class="row">
                                <div class="col-4 fw-bold">
                                    Login
                                </div>
                                <div class="viewLogin col-8">dperez</div>
                            </div>

                            <div class="row">
                                <div class="col-4 fw-bold">
                                    Nombre
                                </div>
                                <div class="viewNombre col-8 text-primary">Daniel Perez</div>
                            </div>

                            <div class="row">
                                <div class="col-4 fw-bold">
                                    Email
                                </div>
                                <div class="viewEmail col-8 text-primary">dperez@grupovaldivieso.cl</div>
                            </div>                          
                            <div class="row">
                                <div class="col-4 fw-bold">
                                    Centro costo
                                </div>
                                <div class="viewDep col-8">Informática</div>
                            </div>                       
                        </div>
                    </div>
                    
                    
                    <div class="mt-3 actionView" >

                        <div class="d-flex gap-2">
                            <div class="input-group mb-2" style="max-width: 350px">
                                <input type="text" class="inpSearch form-control"  placeholder="Buscar Accion">
                                <div class="btnSearch btn btn-outline-secondary input-group-text">
                                    <i class="bi bi-search"></i>
                                </div>
                            </div>
                            <div>
                                <button class="btnFiltro btn btn-secondary d-none">
                                    <i class="bi bi-funnel"></i>
                                </button>
                            </div>
                        </div>

                        <div class="contenedorRadioButton shadow" 
                            style="
                            max-width: none !important;
                            height:400px;
                            display:flex;
                            flex-direction:column;
                            overflow:hidden;
                        ">
                            <div class="checkContainer p-3" style="flex:1; overflow:auto;">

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
                        <button class="btnGuardar btn btn-primary">
                            <i class="bi bi-plus-circle-dotted me-2"></i>
                            Agregar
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
        <div id="content" class="flex-grow-1 p-4">

		            <div id="barraBuscador" class="d-flex flex-wrap gap-2" style="padding: 20px 5px 20px 5px;">
                        <div class="" style="max-width: 450px; min-width: 150px; width: 100%;">
                            <div class="containerSearch">

                                <section style="width: 100%;" class="autocompleteHtml ">
                                    <input class="form-control" type="text" autocomplete="off" placeholder="Buscar usuario">
                                    <input type="hidden" value="">
                                    <div class="autocompleteHtml-listcontainer abajo shadow" style="display:none;">
                                        <div class="autocompleteHtml-scroll" tabindex="-1">
                                            <div class="autocompleteHtml-list"></div>
                                        </div>
                                    </div>
                                </section>

                            </div>
                        </div>
                        <div class="">
                            <button class="btnSearch btn btn-darkcustom">Buscar</button>
                        </div>
                        <div>
                            <button class="btnFiltro btn btn-darkcustom d-none">
                                <i class="bi bi-funnel"></i>
                            </button>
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
                                <button id="btnAgregarUsuario" class="btn btn-darkcustom btn-sm">
                                    <i class="bi bi-person-fill-add"></i>
                                    Crear usuario
                                </button>                                
                            </div>

                        </div>
                        <table id="tablaFileResult" class="table table-hover shadow">
                            <thead class="">
                                <tr class="Encabezado">
                                    <th scope="col" class="text-body-secondary">
                                        Usuario
                                        <div id="spinnerExplore" class="spinner-border spinner-border-sm d-none" role="status">
                                            <span class="visually-hidden">Loading...</span>
                                        </div>
                                    </th>
                                    <th class="text-body-secondary" scope="col">Correo</th>
                                    <th class="text-body-secondary" scope="col">Grupo</th>
                                    <th class="text-body-secondary" scope="col" style="width: 20px;"></th>
                                </tr>
                            </thead>
                            <tbody id="bodyDocs" class="fade show">
                                <tr class="emptyRow" >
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
  

    <div style="display: none;" id="plantillas">
        <div>
            <table class="table table-hover">
                <thead class="">
                    <tr class="Encabezado">
                        <th scope="col" style="">
                            Usuario
                            <div id="spinnerExplore" class="spinner-border spinner-border-sm d-none" role="status">
                                <span class="visually-hidden">Loading...</span>
                            </div>
                        </th>
                        <th scope="col" style="">Correo</th>
                        <th scope="col" style="">Permisos</th>
                        <th scope="col" style="width: 20px;"></th>
                    </tr>
                </thead>
                <tbody class="">
                    <tr class="viewUserRow">
                        <td style="padding:0; vertical-align: middle; max-width: 400px;" class="text-body-secondary">
                            <span class="d-flex align-items-center" style="padding: 10px; -webkit-user-drag: none; user-drag: none;">
                                <i style="font-size: 24px;" class="UserIcon bi bi-person-vcard"></i>
                                <!-- contenido -->
                                <div class="ms-2 d-flex flex-column">
                                    <!-- nombre -->
                                    <span class="nameUser fw-bold" style="line-height: 1.1;">Daniel Perez</span>
                                </div>
                            </span>
                        </td>

                        <td class="viewCorreo text-body-secondary" style="vertical-align: middle; white-space: nowrap;">
                            <i class="bi bi-inbox-fill"></i>
                            <span class="nameEmail">dperez@grupovaldivieso.cl</span>
                        </td>

                        <td class="viewGrupo text-body-secondary" style="vertical-align: middle; white-space: nowrap;">
                            <i class="iconGrupo bi bi-building-fill fs-5"></i>
                            <span class="txtGrupo">2</span>
                        </td>

                        <td class="noHover text-body-secondary" style="vertical-align: middle; white-space: nowrap;">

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
                                        <li>
                                            <hr class="dropdown-divider">
                                        </li>

                                        <li>
                                            <button class="btnBloquear dropdown-item text-danger">
                                                <i class="bi bi-lock me-2" style="display: inline-block; transform: scaleX(1.35) scaleY(1.1);"></i>
                                                Bloquear
                                            </button>
                                        </li>                                                                            
                                        <li>
                                            <button class="btnDesbloquear dropdown-item text-primary">
                                                <i class="bi bi-unlock me-2" style="display: inline-block; transform: scaleX(1.35) scaleY(1.1);"></i>
                                                Desbloquear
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
                <div class="autocompleteHtml-listcontainer shadow-lg" style="display:none;">
                    <div class="autocompleteHtml-scroll" tabindex="-1">
                        <div class="autocompleteHtml-list">
    
                        </div>
                    </div>
                </div>
            </section>
        </div> 



        <div class="toastTemplate toast d-none mb-3 bg-body" role="alert" aria-live="assertive" aria-atomic="true" style="width: 100%;">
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


    <div id="capaFondocarga" class="capaFondocarga">
        <div style="display: flex; align-items: center; justify-content: center; height: 100%; width: 100%;"> 
            <div class="d-flex align-items-center">
                <strong class="noSelect">Cargando...</strong>
                <div style="margin-left: 5px;" class="spinner-border ml-auto" role="status" aria-hidden="true"></div>
            </div>
        </div>
    </div>

    <div class="modalAlerta modal fade" id="modalAlerta" tabindex="-1" aria-labelledby="modalAlertaLabel" aria-hidden="true">
        
        <div class="modal-dialog modal-md ">
        
            <div class="modal-content bg-dark">
                   
                <div class="modal-header bg-dark text-white p-2 ps-3 pe-3">
                    <h1 class="viewTitulo modal-title fs-5" >Modal title</h1>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
    
                <div class="modal-body bg-body" style="overflow: auto; min-height: 90px;">
                    <span class="alertaMsg"></span>
                </div>
    
                <div class="modal-footer bg-body p-1 pe-2 ps-2 border-0 d-flex justify-content-between">
                    <div>
                        <button type="button" class="btnCancelar btn btn-outline-danger">Cancelar</button>
                    </div>
                    <div>
                        <button type="button" class="btnOk btn btn-primary">Aceptar</button>
                    </div>
                </div>
            </div>
        
        </div>
    </div>

    <div id="toast-container" class="position-absolute top-0 end-0 p-2" style="z-index: 1100; width: 100%; max-width: 450px;">
 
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
    <script id="arrOrigin-data" type="application/json">
        @json($arrOrigin)
    </script>

    <input type="hidden" id="csrf_token" value="{{ csrf_token() }}">

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])    

</body>



</html>