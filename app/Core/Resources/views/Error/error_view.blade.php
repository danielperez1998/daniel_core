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
        *{
            margin:0;
            padding:0;
            box-sizing:border-box;
        }

        body{
            font-family: Arial, Helvetica, sans-serif;
            background: rgba(26, 32, 44, 1);
            height:100vh;
            display:flex;
            justify-content:center;
            align-items:center;
        }

        .container{
            text-align:center;
            padding:40px;
        }

        .code{
            font-size:120px;
            font-weight:700;
            color:#d1d5db;
            line-height:1;
        }

        .message{
            color:#d1d5db;
            margin-top:15px;
            font-size:24px;
            font-weight:500;
        }

        .back{
            margin-top:25px;
        }

        .back a{
            text-decoration:none;
            color:white;
            background:#2563eb;
            padding:10px 18px;
            border-radius:6px;
        }

        .back a:hover{
            background:#1d4ed8;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="code">{{ $code }}</div>
    <div class="message">{{ $message }}</div>

    <div class="back">
        <button class="btn btn-success" onclick="window.location.href='/'">
            Salir
        </button>
    </div>
</div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js" integrity="sha384-C6RzsynM9kWDrMNeT87bh95OGNyZPhcTNXj1NW7RuBCsyN/o0jlpcV8Qyq46cDfL" crossorigin="anonymous"></script>

</body>
</html>