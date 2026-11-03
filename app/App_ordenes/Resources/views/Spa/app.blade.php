<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ordenes de compra</title>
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

        #root {
            height: 100%;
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

        .btnExpand {
            transition: transform 0.2s ease;
        }

        .btnExpand.rotated {
            transform: rotate(180deg);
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

        .modal-react {
            display: block;
            z-index: 1990;
        }

        .modal-backdrop.modal-react-backdrop {
            z-index: 1980;
        }

        .table tbody tr td,
        .table tbody tr th {
            transition: background-color 0.45s ease, color 0.45s ease;
        }

        .table tbody tr.fila-seleccionada td,
        .table tbody tr.fila-seleccionada th {
            background-color: var(--focoColor) !important;
        }

        .fila-oc {
            cursor: pointer;
        }

        .txtLabel {
            color: var(--letraColor2);
            font-weight: 600;
        }

    </style>

</head>
<body data-bs-theme="light" class="bg-body-secondary text-body vh-100">

    <script>
        oldTheme();
        function oldTheme (){
            var savedTheme = localStorage.getItem('theme') || 'light';
            document.body.setAttribute('data-bs-theme', savedTheme);
        }
    </script>

    <div id="root"></div>

    <script id="arrMenu-data" type="application/json">
        @json($menu)
    </script>
    <script id="user-data" type="application/json">
        @json($usuario)
    </script>

    <input type="hidden" id="csrf_token" value="{{ csrf_token() }}">

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>
    @viteReactRefresh
    @vite('app/App_ordenes/Resources/react_app/main.jsx')

</body>
</html>
