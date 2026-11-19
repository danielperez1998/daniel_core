<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rendición de gastos</title>
    <link id="favIcon" rel="icon" type="image/png" href="{{ asset('images/iconoValdivieso.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">

    <style>

        body {
            --letraColor2: #555d66;
            --bordeColor: #c7ccd2;
            --focoColor: rgb(174, 202, 230);
            --bgFondoCarga: #dfe3e8;
        }

        body[data-bs-theme="dark"] {
            --letraColor2: #a8a8a8;
            --bordeColor: #666666;
            --focoColor: rgb(52, 77, 128);
            --bgFondoCarga: #b1b1b1;
        }

        html,
        body {
            height: 100%;
            margin: 0;
            overflow: hidden;
        }

        .capaFondocarga {
            position: fixed;
            left: 0px;
            top: 0px;
            right: 0px;
            bottom: 0px;
            width: 100%;
            height: 100vh;
            z-index: 2000;
            background-color: var(--bgFondoCarga);
            opacity: 0.5;
            color: #000000;
        }

        .form-control,
        .form-select,
        .input-group-text,
        .form-check-input[type="checkbox"] {
            border: 1px solid var(--bordeColor);
        }

        .modalAlerta {
            z-index: 2005;
        }

        .btn-menu{
            background-color: #212529;
        }
        .btn-menu:hover{
            background-color: #2c3136;
        }

        .btn-menu-select{
            background-color: #30363b;
        }
        .btn-menu-select:hover{
            background-color: #373d42;
        }

        .btn-menu:disabled {
            opacity: 0.5;
            border: none;
            box-shadow: none;
        }

        .btnExpand {
            transition: transform 0.2s ease;
        }

        .btnExpand.rotated {
            transform: rotate(180deg);
        }

    </style>
    <script src="https://code.jquery.com/jquery-4.0.0.min.js"></script>

</head>
<body data-view="gastos" data-bs-theme="light" class="bg-body-secondary text-body vh-100 d-flex flex-column">

    <script>
        oldTheme();
        function oldTheme (){
            var savedTheme = localStorage.getItem('theme') || 'light';
            document.body.setAttribute('data-bs-theme', savedTheme);
        }
    </script>

    <nav class="navbar navbar-dark bg-dark sticky-top">
        <div class="container-fluid">
            <div class="d-flex justify-content-between p-1" style="width: 100%; overflow: auto;">
                <div class="col-auto">
                    <div style="width: 160px; max-width: 160px">
                        <i class="bi bi-receipt" style="color:white; font-size: 29px"></i>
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
                                <i class="bi bi-receipt" style="color:white; font-size: 29px"></i>
                                <span>Menu</span>
                            </div>
                        </div>
                        <div>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                        </div>
                    </div>

                    <div id="menuBtnContainer" class="flex-grow-1 overflow-auto">

                    </div>

                    <div class="border-top border-secondary border-opacity-25" style="padding: 0px 15px 10px 15px;">
                        <div class="">
                            <div class="row flex-nowrap" >
                                <div class="col-auto align-self-center">
                                    <i style="font-size: 25px;" class="bi bi-person-circle"></i>
                                </div>
                                <div class="col-auto align-self-center">
                                    <span id="nombreUsuario" class="text-body-secondary"></span>
                                </div>
                            </div>
                        </div>
                        <div class="">
                            <div class="row flex-nowrap">
                                <div class="col-auto align-self-center">
                                    <i style="font-size: 25px;" class="bi bi-envelope-at"></i>
                                </div>
                                <div class="col-auto align-self-center">
                                    <span id="correoUsuario" class="text-body-secondary"></span>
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

    <div id="content" class="flex-grow-1 overflow-y-auto p-4">
        <h3 class="text-body-secondary">Rendición de gastos</h3>
        <div id="gastosContainer"></div>
    </div>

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

    <script id="arrMenu-data" type="application/json">
        @json($menu)
    </script>
    <script id="user-data" type="application/json">
        @json($usuario)
    </script>

    <input type="hidden" id="csrf_token" value="{{ csrf_token() }}">

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
    @vite('app/App_gastos/Resources/js/app.js')

</body>
</html>
