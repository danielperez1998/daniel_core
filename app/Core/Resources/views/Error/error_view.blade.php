<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link id="favIcon" rel="icon" type="image/png" href="{{ asset('images/iconoValdivieso.png') }}">
    <title>Error {{ $code }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-T3c6CoIi6uLrA9TneNEoa7RxnatzjcDSCmG1MXxSR1GAsXEV/Dwwykc2MPK8M2HN" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    
    <script src="https://code.jquery.com/jquery-4.0.0.min.js"></script>
    <style>

    </style>
</head>
<body data-bs-theme="light" class="bg-body-secondary text-body">

    <script>
        oldTheme();
        function oldTheme (){
            var savedTheme = localStorage.getItem('theme') || 'light';
            document.body.setAttribute('data-bs-theme', savedTheme);
        } 
    </script>

    <main class="container min-vh-100 d-flex align-items-center justify-content-center">

        <div class="card border-0 shadow-lg text-center" style="max-width: 600px; width: 100%;">
            <div class="card-body p-5">

                <div class="display-1 fw-bold text-body mb-3">
                    {{ $code }}
                </div>

                <h1 class="h3 fw-bold mb-3 text-body">
                    {{ $title }}
                </h1>

                <p class="fs-5 text-body-secondary mb-4">
                    {{ $message }}
                </p>

                <a href="{{ $backUrl }}" class="btn btn-success px-4">
                    <i class="bi bi-arrow-left me-2"></i>
                    {{ $backText ?? 'Volver' }}
                </a>

            </div>
        </div>

    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>

</body>
</html>