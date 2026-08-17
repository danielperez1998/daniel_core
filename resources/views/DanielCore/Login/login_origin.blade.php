<!-- resources/views/auth/login.blade.php -->
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Iniciar Sesión</title>
    <link id="favIcon" rel="icon" type="image/png" href="{{ asset('images/iconoValdivieso.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    
    <script src="https://code.jquery.com/jquery-4.0.0.min.js"></script>
    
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


            --colorBody1: #eef2f7;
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

            --colorBody1: #0b1120;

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
      
        .capaFondocarga{
            display: none;
            position: fixed;
            padding:0px;
            left:0px;
            top:0px;
            right:0px;
            bottom:0px;
            width:100%;
            height:100vh;
            margin: auto;
            z-index:2000;
            Background-color: var(--bgFondoCarga);
            opacity: 0.5;
            color: #000000;
        }    

        .ColumaFoto{
            display: none !important;
        }

        @media (min-width: 992px) {
            .ColumaFoto {
                width: 40%;
                height: 100vh;
                display: block !important;
                position: sticky;
                top: 0;
                overflow: hidden;
            }

            .divFoto {
                width: 100%;
                height: 100vh;
            }

            .ColumaFoto img {
                width: 100%;
                height: 100%;
                object-fit: cover;
            }      
        }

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



 
    </style>
</head>
<body data-app="core" data-view="login" style="overflow: auto; background-color: var(--colorBg1)" data-bs-theme="light">
    <script>
        oldTheme();
        function oldTheme (){
            var savedTheme = localStorage.getItem('theme') || 'light';
            document.body.setAttribute('data-bs-theme', savedTheme);

        }
    </script>    
    <div id="capaFondocarga" class="capaFondocarga">
        <div style="display: flex; align-items: center; justify-content: center; height: 100%; width: 100%;"> 
            <div class="d-flex align-items-center">
                <strong class="noSelect">Cargando...</strong>
                <div style="margin-left: 5px;" class="spinner-border ml-auto" role="status" aria-hidden="true"></div>
            </div>
        </div>
    </div>
    <div class="d-flex min-vh-100">
        <div class="flex-grow-1 d-flex justify-content-center align-items-center" style="min-height: 495px !important">

            <div class="card shadow-lg border-0" style="width: 100%; max-width: 400px; border-radius: 16px;">
                
                <div class="card-body p-4">

                    <div class="" style="padding: 10px; width: 100%; max-width: 400px;">
                        <div >
                            <img id="imgLogo" src="/images/logoFullHdNoFake.png" class="img-fluid"  alt="Mi Imagen" style="display: none;">            
                            <img id="imgLogoDark" src="/images/logoFullHdNoFakeDark.png" class="img-fluid"  alt="Mi Imagen" style="display: none;">            
                            <input type="hidden" id="_token" name="_token" value="{{ csrf_token() }}">
            
                            <div style="margin-top: 10px;" class="mb-4 d-flex justify-content-between" >
                                <h2>
                                    {{ config('app.name') }}
                                </h2>
                                <h2>
                                    <i class="bi bi-archive"></i>
                                </h2>
                            </div>

                            <div class="mb-3">
                                <label for="origen_usuario" class="form-label">Origen</label>
                                <select tabindex="1" class="form-select" name="origen_usuario" id="origen_usuario" required>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label for="login_usuario" class="form-label">Email o usuario</label>
                                <input tabindex="1"  class="form-control" type="text" name="login_usuario" id="login_usuario" required placeholder="Usuario">
                            </div>
                            <div class="mb-3">
                                <label for="password_usuario" class="form-label">Contraseña</label>
                                <div class="input-group">
                                    <input tabindex="2" type="password" class="form-control" name="password_usuario" id="password_usuario" placeholder="Contraseña">
                                    <button id="eyeNew" class="btn btn-outline-secondary" type="button">
                                        <i style="" class="eyeOn bi bi-eye-fill"></i>
                                        <i style="display: none;" class="eyeOff bi bi-eye-slash-fill"></i>
                                    </button>
                                </div>                        
                                <div class="form-check form-switch" style="margin-top: 10px;">
                                    <input class="form-check-input" type="checkbox" role="switch" id="checkViewMode">
                                    <label class="form-check-label" for="checkViewMode">Modo oscuro</label>
                                </div>
            
                            </div>   
                            <div id="errorView" class="" style="max-width: 1115px; color:red; display: none;">
                                
                            </div>
                        </div>
                        <div class="d-flex justify-content-center">
                            <button tabindex="3" type="button" id="btnLogin" class="btn btn-primary w-75">Entrar</button>
                        </div>
                    </div>



                </div>
            </div>

        </div>
        <div class="ColumaFoto" >
            <div class="divFoto d-flex justify-content-end">
                <img src="/DanielCore/Login/aaaaaa.jpg" alt="Mi Imagen">            
            </div>
        </div>
    </div>

    <script id="arrOrigin-data" type="application/json">
        @json($arrOrigin)
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    
</body>



</html>