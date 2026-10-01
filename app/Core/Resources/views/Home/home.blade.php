    <!-- resources/views/auth/login.blade.php -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Home</title>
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

        .system-card {
            transition: transform .15s ease, box-shadow .15s ease;
            cursor: pointer;
        }


        .system-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--bs-box-shadow) !important;
        }


    </style>
    <script src="https://code.jquery.com/jquery-4.0.0.min.js"></script>

</head> 
<body data-view="home" data-bs-theme="light" class="bg-body-secondary text-body vh-100 d-flex flex-column">
   
    <script>
        oldTheme();
        function oldTheme (){
            var savedTheme = localStorage.getItem('theme') || 'light';
            document.body.setAttribute('data-bs-theme', savedTheme);
        } 
    </script>

    <nav class="navbar navbar-dark bg-dark sticky-top">
        <div class="container-fluid">
            <div class="d-flex flex-wrap justify-content-between p-1" style="width: 100%; overflow: auto;">
                <div class="col-auto">
                    <div class="d-flex align-items-center gap-2 p-2">
                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center" style="min-width:40px; width: 40px; height: 40px;">
                            D
                        </div>

                        <div class="lh-sm ">
                            <div id="nombreUsuario" class="fw-semibold text-white">Juan Pérez</div>
                            <small id="correoUsuario" class="text-white-50">juan@ejemplo.com</small>
                        </div>
                        
                        <button id="btnLogout" type="button" class="btn btn-outline-danger ms-2">
                            <i class="bi bi-box-arrow-left me-2"></i>
                            <span>Salir</span>
                        </button>                      
                    </div>
                </div>
                <div class="col-auto d-flex align-items-center">
                   
                    <div class="form-check form-switch text-white m-2">
                        <input class="form-check-input" type="checkbox" role="switch" id="checkViewMode">
                        <label class="form-check-label" for="checkViewMode">Modo oscuro</label>
                    </div>                        
                    
                </div>        
            </div>

            
        </div>
    </nav>  
         
    
   

        <!-- Contenido principal -->

    <div id="content" class="flex-grow-1 overflow-y-auto p-4">

        <div class="container-fluid pt-4">

            <div class="mb-4">
                <h2 class="fw-semibold mb-1">Sistemas</h2>
                <div class="text-body-secondary">
                    Seleccione el sistema al que desea ingresar.
                </div>
            </div>

            <div class="row g-4" id="systemContainer">

                <!-- Sistema -->




            </div>

        </div>

    </div>




  

    <div style="display: none;" id="plantillas">

        <div>
            <div class="viewSistema col-12 col-sm-6 col-lg-4 col-xl-3">

                <div class="card h-100 shadow-sm system-card">

                    <div class="card-body d-flex flex-column">

                        <div class="d-flex align-items-center gap-3">

                            <div class="viewIcon bg-primary-subtle text-primary rounded p-3">
                                <i class="bi bi-pc-display fs-3"></i>
                            </div>

                            <div>
                                <h5 class="viewTitle card-title mb-1">
                                    Nuevo sistema
                                </h5>

                                <p class="viewText card-text text-body-secondary small mb-0">
                                    no configurado
                                </p>
                            </div>

                        </div>

                        <div class="mt-auto pt-4">

                            <div class="d-flex justify-content-between align-items-center">

                                <span class="text-body-secondary small">
                                    Acceder al sistema
                                </span>

                                <i class="bi bi-arrow-right text-body-secondary"></i>

                            </div>

                        </div>

                    </div>

                </div>

            </div>            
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

    <script id="systems-data" type="application/json">
        @json($systems)
    </script>
    <script id="user-data" type="application/json">
        @json($usuario)
    </script>    

    <input type="hidden" id="csrf_token" value="{{ csrf_token() }}">

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
    @vite('app/Core/Resources/js/app.js') 

</body>



</html>
    
    
