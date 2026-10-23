<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Política de privacidad – App Aprobaciones GV</title>
  <meta name="robots" content="index,follow">
  <link id="favIcon" rel="icon" type="image/png" href="{{ asset('images/iconoValdivieso.png') }}">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    :root {
      --ink: #1f2933;
      --muted: #5b6770;
      --accent: #0b5c6b;
      --paper: #ffffff;
      --band: #f1f5f6;
      --line: #d9e1e4;
    }
    body {
      background: var(--paper);
      color: var(--ink);
      font-family: system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      line-height: 1.65;
    }
    .masthead {
      background: var(--band);
      border-bottom: 1px solid var(--line);
      padding: 3rem 0 2.25rem;
    }
    .masthead h1 {
      font-size: clamp(1.8rem, 4vw, 2.5rem);
      font-weight: 700;
      letter-spacing: -0.01em;
      margin-bottom: .5rem;
    }
    .masthead p { color: var(--muted); margin: 0; }
    main { max-width: 46rem; }
    h2 {
      font-size: 1.3rem;
      font-weight: 650;
      margin-top: 2.5rem;
      margin-bottom: .75rem;
      color: var(--accent);
    }
    ul { padding-left: 1.25rem; }
    li { margin-bottom: .4rem; }
    .table { --bs-table-bg: transparent; font-size: .95rem; }
    .table th { color: var(--accent); font-weight: 600; white-space: nowrap; }
    .note {
      border-left: 4px solid var(--accent);
      background: var(--band);
      padding: .9rem 1.1rem;
      border-radius: 0 .4rem .4rem 0;
    }
    a { color: var(--accent); }
    a:focus-visible { outline: 3px solid var(--accent); outline-offset: 2px; }
    footer { border-top: 1px solid var(--line); color: var(--muted); font-size: .9rem; }
  </style>
</head>
<body>

  <header class="masthead">
    <div class="container" style="max-width:46rem;">
      <h1>Política de privacidad</h1>
      <p>App Aprobaciones GV · Grupo Valdivieso</p>
      <p class="small mt-2">Última actualización: 23 de octubre de 2026</p>
    </div>
  </header>

  <main class="container py-4 mb-5">

    <h2>1. Quiénes somos y para qué sirve la app</h2>
    <p>
      App Aprobaciones GV es una aplicación interna de Grupo Valdivieso, holding de empresas (en adelante, “la Empresa”),
      que permite a los colaboradores autorizados del grupo aprobar o rechazar órdenes de compra del sistema ERP
      de la Empresa desde su teléfono móvil.
    </p>
    <p>
      La app es de uso exclusivo para usuarios registrados por la Empresa. No es una aplicación de venta,
      no ofrece productos al público y no contiene publicidad.
    </p>

    <h2>2. Datos que se tratan</h2>
    <div class="table-responsive">
      <table class="table align-top">
        <thead>
          <tr><th scope="col">Dato</th><th scope="col">Para qué se usa</th></tr>
        </thead>
        <tbody>
          <tr>
            <td>Correo corporativo</td>
            <td>Identificar al usuario e iniciar sesión.</td>
          </tr>
          <tr>
            <td>Contraseña</td>
            <td>Validar la identidad al iniciar sesión. Se envía de forma cifrada al servidor de la Empresa y no se guarda en el dispositivo.</td>
          </tr>
          <tr>
            <td>Token de sesión</td>
            <td>Mantener la sesión iniciada. Se guarda en el almacenamiento seguro del dispositivo y se desbloquea con biometría.</td>
          </tr>
          <tr>
            <td>Registro de aprobaciones</td>
            <td>Dejar constancia de qué usuario aprobó o rechazó cada orden de compra, con fecha y hora.</td>
          </tr>
        </tbody>
      </table>
    </div>
    <p>La app no recopila ningún otro dato personal.</p>

    <h2>3. Biometría</h2>
    <p>
      La app puede usar Face ID, Touch ID o la huella dactilar del dispositivo para proteger el acceso al token de sesión.
      La verificación biométrica la realiza exclusivamente el sistema operativo de su teléfono.
      La app no accede a sus datos biométricos, no los almacena y no los envía a ningún servidor.
    </p>

    <h2>4. Lo que no hacemos</h2>
    <ul>
      <li>No usamos herramientas de analítica ni de seguimiento de la actividad del usuario.</li>
      <li>No mostramos publicidad ni usamos sus datos con fines publicitarios.</li>
      <li>No vendemos ni compartimos sus datos con terceros.</li>
      <li>No accedemos a su ubicación, contactos, fotos ni otros datos del teléfono.</li>
    </ul>

    <h2>5. Con quién se comparten los datos</h2>
    <p>
      Los datos se envían únicamente a los servidores de la Empresa y son tratados dentro de su sistema ERP.
      No se comparten con terceros, salvo que una autoridad competente lo exija por ley.
    </p>

    <h2>6. Conservación</h2>
    <p>
      El registro de aprobaciones y rechazos se conserva en el sistema de la Empresa mientras sea necesario
      para fines contables y de control interno, y según los plazos legales aplicables.
      El token de sesión se elimina del dispositivo al cerrar sesión o al desinstalar la app.
    </p>

    <h2>7. Seguridad</h2>
    <p>
      La comunicación entre la app y los servidores de la Empresa se realiza mediante conexión cifrada (HTTPS).
      El acceso está limitado a usuarios con cuenta corporativa activa y permisos de aprobación.
    </p>

    <h2>8. Sus derechos</h2>
    <p>
      Puede solicitar acceso, rectificación o eliminación de sus datos personales, en los términos que establezca
      la normativa aplicable de protección de datos, a través del enlace de contacto indicado más abajo.
      Al dejar de ser colaborador de la Empresa, su cuenta se desactiva.
    </p>

    <h2>9. Menores de edad</h2>
    <p>La app está dirigida solo a colaboradores adultos de la Empresa y no está pensada para menores de edad.</p>

    <h2>10. Cambios en esta política</h2>
    <p>
      Si la app cambia la forma en que trata los datos, actualizaremos esta página e indicaremos la nueva fecha
      de actualización al comienzo del documento.
    </p>

    <h2>11. Contacto</h2>
    <div class="note">
      <strong>Grupo Valdivieso</strong><br>
      <a href="https://valdiap.gilco.cl/app-oc/contacto">Contacto</a>
    </div>

  </main>

  <footer class="py-4">
    <div class="container" style="max-width:46rem;">
      © 2026 Grupo Valdivieso. Todos los derechos reservados.
    </div>
  </footer>

</body>
</html>
