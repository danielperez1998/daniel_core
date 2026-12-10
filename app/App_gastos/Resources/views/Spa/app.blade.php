<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link id="favIcon" rel="icon" type="image/png" href="{{ asset('images/iconoValdivieso.png') }}">
    <title>Rendición de gastos</title>
    <script>
        // Mismo localStorage.theme que usan los sistemas de Core; se aplica antes de pintar para evitar el parpadeo.
        if (localStorage.getItem('theme') === 'dark') {
            document.documentElement.classList.add('dark');
        }
    </script>
    @viteReactRefresh
    @vite('app/App_gastos/Resources/react_app/main.jsx')
</head>
<body>
    <script id="sesion-data" type="application/json">@json($sesion)</script>
    <div id="root"></div>
</body>
</html>
