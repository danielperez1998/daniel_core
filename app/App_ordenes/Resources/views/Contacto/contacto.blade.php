<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Soporte - Aprobaciones GV</title>
  <link id="favIcon" rel="icon" type="image/png" href="{{ asset('images/iconoValdivieso.png') }}">

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #f4f5f7; }
    .card { border: 0; border-radius: 1rem; }
    .icon { width: 44px; height: 44px; border-radius: 50%; background: #000; color: #fff;
            display: inline-flex; align-items: center; justify-content: center; font-weight: 700; }
  </style>
</head>
<body>
  <main class="container py-5" style="max-width: 760px;">

    <div class="text-center mb-4">
      <h1 class="fw-bold">Aprobaciones GV</h1>
      <p class="text-muted mb-0">Soporte de la aplicación</p>
    </div>

    <div class="card shadow-sm mb-4">
      <div class="card-body p-4">
        <h2 class="h5 fw-bold">Acerca de la aplicación</h2>
        <p class="mb-0">
          Aprobaciones GV es una aplicación interna de <strong>Grupo Valdivieso</strong> que permite a los
          colaboradores autorizados revisar y aprobar Órdenes de Compra desde su dispositivo móvil.
          Su uso es exclusivo para personal de la empresa con una cuenta habilitada.
        </p>
      </div>
    </div>

    <div class="card shadow-sm mb-4">
      <div class="card-body p-4">
        <h2 class="h5 fw-bold mb-3">Contacto</h2>
        <p>Si tienes problemas para ingresar, dudas sobre el uso de la aplicación o quieres reportar un error, contáctanos:</p>

        <div class="d-flex align-items-center mb-3">
          <span class="icon me-3">@</span>
          <div>
            <div class="small text-muted">Correo electrónico</div>
            <a href="mailto:informatica@grupovaldivieso.cl" class="fw-semibold text-decoration-none">Informatica@grupovaldivieso.cl</a>
          </div>
        </div>


        <div class="d-flex align-items-center">
          <span class="icon me-3">&#128337;</span>
          <div>
            <div class="small text-muted">Horario de atención</div>
            <span class="fw-semibold">Lunes a viernes, 09:00 a 18:00 (hora de Chile)</span>
          </div>
        </div>
      </div>
    </div>

    <div class="card shadow-sm mb-4">
      <div class="card-body p-4">
        <h2 class="h5 fw-bold mb-3">Preguntas frecuentes</h2>
        <div class="accordion" id="faq">
          <div class="accordion-item">
            <h3 class="accordion-header">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#f1">
                ¿Cómo obtengo acceso a la aplicación?
              </button>
            </h3>
            <div id="f1" class="accordion-collapse collapse" data-bs-parent="#faq">
              <div class="accordion-body">
                El acceso es otorgado por el área de TI de Grupo Valdivieso. Si necesitas una cuenta, escríbenos al correo de soporte.
              </div>
            </div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#f2">
                Olvidé mi contraseña
              </button>
            </h3>
            <div id="f2" class="accordion-collapse collapse" data-bs-parent="#faq">
              <div class="accordion-body">
                Contacta a soporte indicando tu usuario y te ayudaremos a restablecerla.
              </div>
            </div>
          </div>
          <div class="accordion-item">
            <h3 class="accordion-header">
              <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#f3">
                No recibo notificaciones
              </button>
            </h3>
            <div id="f3" class="accordion-collapse collapse" data-bs-parent="#faq">
              <div class="accordion-body">
                Revisa en Ajustes &gt; Notificaciones de tu iPhone que Aprobaciones GV tenga las notificaciones permitidas.
                Si el problema continúa, contáctanos.
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <p class="text-center text-muted small mb-0">&copy; 2026 Grupo Valdivieso. Todos los derechos reservados.</p>
  </main>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
