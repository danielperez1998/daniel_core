#TODOS LOS MENSAJES QUE RETORNEN LOS ENDPOINT VAN CON EL MESAGE PUESTO EN LA CLAVE MESSAGE EN EL JSON

ESTADOS DE RENDICIÓN

1. Borrador
   - Recién creada, o devuelta a borrador desde Rechazada con "Corregir rendición" (corregirRendicion).
   - Se pueden agregar, quitar y editar gastos.
   - Se puede editar la descripción (editarDescripcionRendicion).
   - Se puede enviar si tiene al menos un gasto y una descripción.
   - Se puede eliminar (eliminarRendicion): sus gastos vuelven a "Sin rendir".

2. Enviada
   - El usuario la envió a revisión.
   - No se pueden agregar, quitar ni editar gastos.
   - Los flujos de aprobación (flujo + flujo_aprobador) existen aparte y la política usa uno (politica.fk_flujo).
   - Para enviar, la política debe tener un flujo con al menos un aprobador.
   - Al enviar se registra fecha_envio y se copia el flujo a rendicion_aprobador
     (orden renumerado 1..n, aprobado y fecha_resolucion en null).
   - Al reenviar (tras un rechazo) se borra la copia anterior y se copia el flujo vigente.
   - Respaldo: el rendidor no puede ser aprobador de su propia rendición (TEMPORALMENTE comentado en el código para pruebas).
   - Se notifica al primer aprobador de la copia (menor orden).

3. Aprobada
   - El revisor la aprobó.
   - Solo lectura.

4. Rechazada
   - El revisor la rechazó.
   - Solo lectura: no se pueden agregar, quitar ni editar gastos.
   - Para corregirla se pasa a Borrador con "Corregir rendición" (corregirRendicion).
     Se conserva la copia del flujo (rendicion_aprobador) junto al motivo y la fecha de rechazo:
     el rendidor ve en el borrador quién aprobó y quién rechazó. Al reenviar se reemplaza por el flujo vigente.
     Mientras está en borrador, los aprobadores no la ven en getAprobacionesRevisadas ni pueden ver sus comprobantes.
   - Se puede eliminar directamente, sin pasar a Borrador (eliminarRendicion): sus gastos
     vuelven a "Sin rendir" y se pierde el motivo, la fecha de rechazo y la copia del flujo.

5. Pagada
   - Se pagaron los gastos.
   - Solo lectura.

Reglas de la rendición:
- La rendición es un agrupador por política (fk_rendidor = rendidor_politica); la política no cambia.
- Se crea a partir de uno o más gastos "Sin rendir" marcados por el usuario.
- Empresa y moneda las definen sus gastos (no se guardan en la rendición): todos deben compartirlas.
- Si queda sin gastos, acepta cualquier gasto "Sin rendir" de la misma política.
- Si la relación rendidor_politica o la política están inactivas (eliminación pasiva),
  no se puede crear rendición, agregarle gastos ni editar esos gastos; el usuario los quita
  del borrador (si están en uno), los elimina y los vuelve a ingresar en otra política.
- Si la política ya no tiene habilitado el tipo del gasto, ese gasto tampoco se puede editar.


APROBACIÓN (getAprobaciones)

- Política de la rendición: rendicion.fk_rendidor -> rendidor_politica.fk_politica -> politica.
- Aprobadores: la copia del flujo en rendicion_aprobador (se hace al enviar). La aprobación es secuencial por orden:
  le toca al aprobador de menor orden con aprobado null. No se filtra por politica.activa.
- Estado: la rendición sigue enviada hasta que aprueba el último aprobador (pasa a aprobada);
  cualquier rechazo la pasa a rechazada. El avance intermedio se lee de rendicion_aprobador.
- getAprobaciones retorna solo pendientes: estado enviada y le toca al usuario; orden fecha_envio ascendente.
- getAprobacionesRevisadas (en proceso + historial, paginado por cursor): estado enviada, aprobada, rechazada o pagada
  y el usuario resolvió su paso (aprobado no null). Una enviada con su paso resuelto es una en proceso
  (el usuario aprobó y faltan otros); la app la distingue por estado = enviada.
  Orden fecha_resolucion (la de la fila del usuario en rendicion_aprobador) descendente, id descendente.
  Cada rendición trae además fecha_resolucion.
- getAprobaciones también trae fecha_resolucion (siempre null: el paso del usuario aún no se resuelve).
- getAprobacion (id_rendicion): una rendición, solo si el usuario la vería en getAprobaciones (pendiente)
  o en getAprobacionesRevisadas (revisada). Mismo formato que ambas, con fecha_resolucion (null si está pendiente).
  404 en otro caso: no existe, no es aprobador, está en borrador o aún no le toca.
- fecha_revision: fecha_aprobado si está aprobada o pagada, fecha_rechazo si está rechazada, null si está pendiente.
- Los gastos van con el mismo formato que getGastos (Gasto::queryGastosBase + formatGasto).
- getComprobanteAprobacion: el aprobador ve el comprobante de un gasto si participa en la aprobación de su rendición
  (tiene una fila en rendicion_aprobador; no importa el orden ni si ya resolvió), salvo que la rendición esté en borrador.
  Solo lectura; usa Gasto::leerComprobante (el más reciente, solo gastos de monto).
- aprobarRendicion: solo una rendición enviada, y solo aprueba el aprobador al que le toca
  (menor orden con aprobado null en rendicion_aprobador). No se filtra por politica.activa.
  Respaldo: el rendidor no puede aprobar su propia rendición (TEMPORALMENTE comentado en el código para pruebas).
  Su fila queda aprobado true y fecha_resolucion.
  Si era el último aprobador: la rendición pasa a aprobada con fecha_aprobado y se notifica al rendidor.
  Si quedan aprobadores: la rendición sigue enviada y se notifica al siguiente.
  Los gastos siguen en_rendicion. Retorna la rendición con el mismo formato que getAprobaciones.
- rechazarRendicion: mismas reglas de estado y turno que aprobarRendicion.
  motivo_rechazo obligatorio (se guarda sin espacios al inicio ni al final; máximo 500 caracteres).
  Su fila queda aprobado false y fecha_resolucion; los aprobadores siguientes quedan sin resolver.
  Pasa a rechazada y registra fecha_rechazo y motivo_rechazo; se notifica al rendidor; los gastos siguen en_rendicion.
  El rendidor la corrige con corregirRendicion o la elimina con eliminarRendicion.
  Retorna la rendición con el mismo formato que getAprobaciones.


HISTORIAL CON CURSOR (scroll infinito)

- Los historiales van en endpoints propios, sin límite de días:
  - getGastosPagados (Action:4): gastos pagado; orden fecha_gasto desc, id desc. Retorna gastos y next_cursor.
  - getRendicionesPagadas (Action:4): rendiciones pagada; orden fecha desc, id desc. Retorna rendiciones y next_cursor.
  - getAprobacionesRevisadas (Action:5): ver APROBACIÓN. Retorna rendiciones y next_cursor.
- getGastos solo retorna activos, getRendiciones solo activas y getAprobaciones solo pendientes.
- Parámetros opcionales: cursor (el next_cursor de la página anterior; sin cursor, primera página)
  y limite (entero de 1 a 20; por defecto 20).
- Paginación por keyset (Service/CursorService): el cursor es base64 de la fecha de orden y el id del último elemento;
  la siguiente página trae (fecha, id) menor al del cursor. next_cursor es null si no hay más páginas.
- Cursor inválido: 422 "El cursor no es válido".


DETALLE POR ID (cualquier estado)

- getRendicion (Action:4, id_rendicion): una rendición del usuario (fk_rendidor -> rendidor_politica.fk_uss)
  en cualquier estado, mismo formato que getRendiciones (con gastos y aprobadores). Retorna rendicion.
- getGasto (Action:4, id_gasto): un gasto del usuario en cualquier estado, mismo formato que getGastos
  (incluye id_rendicion, estado_rendicion y fecha_pago). Retorna gasto.
- getAprobacion (Action:5): ver APROBACIÓN.
- 404 "no está disponible" si no existe o no corresponde al usuario; 422 si el id falta o no es entero.


ESTADOS DE GASTO

1. Sin rendir
   - No pertenece a ninguna rendición.
   - Se puede editar y eliminar (eliminar borra también su comprobante).
   - Puede agregarse a una rendición que cumpla sus condiciones.

2. En rendición
   - Pertenece a una rendición (Borrador, Enviada, Aprobada o Rechazada).
   - Solo se puede editar si la rendición está en Borrador.
   - Si la rendición está Enviada, Aprobada o Rechazada, no se puede editar
     (una rechazada primero se pasa a Borrador con "Corregir rendición").
   - No se puede eliminar: primero se quita de la rendición (solo en Borrador),
     o se elimina la rendición completa (Borrador o Rechazada) y el gasto vuelve a "Sin rendir".
   - Al estar en una rendición, no se puede cambiar empresa, política ni moneda.

3. Pagado
   - Su rendición quedó Pagada.
   - Solo lectura.


TIPOS DE GASTO (según forma de ingreso)

- Monto: Gasto manual.
- Distancia: Distancia manual (a futuro también GPS).


TIPO DE DOCUMENTO (solo gastos de monto)

- Catálogo rediciones.tipo_documento: 1 Boleta, 2 Factura, 3 Recibo (constantes TIPO_DOC_* en el modelo Gasto).
- gasto.fk_tipo_documento es obligatorio al crear y al editar un gasto de monto (validado con in: en el controlador).
- Los gastos de distancia no lo llevan (queda null); los gastos de monto anteriores a este campo también pueden venir null.
- Se retorna en formatGasto como tipo_documento {id, nombre} o null (junto a fk_tipo_gasto).
  Lo traen todos los endpoints que muestran gastos (gastos sueltos o dentro de rendicion.gastos[]).
- La app obtiene los tipos desde getCatalogo (tipos_documento).

los estados se definen como constantes en el modelo y se escriben en minuscula, con _ de separacion y sin tildes
(gasto: sin_rendir, en_rendicion, pagado | rendicion: borrador, enviada, aprobada, rechazada, pagada)


tablas



BEGIN;


CREATE TABLE IF NOT EXISTS rediciones.comprobante
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    fk_gasto integer NOT NULL,
    img bytea NOT NULL,
    fecha timestamp with time zone NOT NULL,
    CONSTRAINT comprobante_pkey PRIMARY KEY (id)
);

CREATE TABLE IF NOT EXISTS rediciones.cuenta_gasto
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    codigo character varying COLLATE pg_catalog."default" NOT NULL,
    nombre character varying COLLATE pg_catalog."default" NOT NULL,
    activa boolean NOT NULL DEFAULT true,
    fecha timestamp with time zone NOT NULL,
    CONSTRAINT cuenta_gasto_pkey PRIMARY KEY (id),
    CONSTRAINT unique_code UNIQUE (codigo)
);

CREATE TABLE IF NOT EXISTS rediciones.empresa
(
    id integer NOT NULL,
    nombre character varying COLLATE pg_catalog."default" NOT NULL,
    activa boolean NOT NULL DEFAULT true,
    CONSTRAINT empresa_pkey PRIMARY KEY (id)
);

COMMENT ON TABLE rediciones.empresa
    IS 'tabla sincronizada de gesvaldivieso EMPRESA';


CREATE TABLE IF NOT EXISTS rediciones.flujo
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    nombre character varying COLLATE pg_catalog."default" NOT NULL,
    fecha timestamp with time zone NOT NULL DEFAULT now(),
    CONSTRAINT flujo_pkey PRIMARY KEY (id)
);


CREATE TABLE IF NOT EXISTS rediciones.flujo_aprobador
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    fk_flujo integer NOT NULL,
    fk_uss integer NOT NULL,
    orden integer NOT NULL,
    fecha timestamp with time zone NOT NULL DEFAULT now(),
    CONSTRAINT flujo_aprobador_pkey PRIMARY KEY (id),
    CONSTRAINT unique_aprobador_orden UNIQUE (fk_flujo, orden),
    CONSTRAINT unique_flujo_aprobador UNIQUE (fk_flujo, fk_uss)
);


CREATE TABLE IF NOT EXISTS rediciones.gasto
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    fk_rendidor integer NOT NULL,
    fk_cuenta integer,
    fk_empresa integer,
    fk_moneda integer,
    proveedor character varying COLLATE pg_catalog."default",
    monto numeric(10, 2),
    fecha_gasto date NOT NULL,
    descripcion character varying COLLATE pg_catalog."default",
    kilometros numeric(10, 2),
    fk_tarifa_kilometro integer,
    fk_rendicion integer,
    fecha timestamp with time zone NOT NULL,
    estado character varying COLLATE pg_catalog."default" NOT NULL DEFAULT 'sin_rendir'::character varying,
    fk_tipo_gasto integer NOT NULL,
    origen character varying COLLATE pg_catalog."default",
    destino character varying COLLATE pg_catalog."default",
    fk_tipo_documento integer,
    CONSTRAINT gasto_pkey PRIMARY KEY (id)
);



CREATE TABLE IF NOT EXISTS rediciones.moneda
(
    id integer NOT NULL,
    nombre character varying COLLATE pg_catalog."default" NOT NULL,
    sigla character varying COLLATE pg_catalog."default" NOT NULL,
    idmoneda_ant integer,
    CONSTRAINT moneda_pkey PRIMARY KEY (id)
);

COMMENT ON TABLE rediciones.moneda
    IS 'tabla sincronizada de gesvaldivieso MONEDA';



CREATE TABLE IF NOT EXISTS rediciones.politica
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    nombre character varying COLLATE pg_catalog."default" NOT NULL,
    descripcion character varying COLLATE pg_catalog."default",
    activa boolean NOT NULL DEFAULT true,
    fecha timestamp with time zone NOT NULL,
    fk_flujo integer,
    CONSTRAINT politica_pkey PRIMARY KEY (id)
);

CREATE TABLE IF NOT EXISTS rediciones.politica_cuenta
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    fk_politica integer NOT NULL,
    fk_cuenta_gasto integer NOT NULL,
    fecha timestamp with time zone NOT NULL,
    CONSTRAINT politica_cuenta_pkey PRIMARY KEY (id),
    CONSTRAINT unique_cuenta_politica UNIQUE (fk_politica, fk_cuenta_gasto)
);

CREATE TABLE IF NOT EXISTS rediciones.politica_empresa
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    fk_politica integer NOT NULL,
    fk_empresa integer NOT NULL,
    fecha timestamp with time zone NOT NULL,
    CONSTRAINT politica_empresa_pkey PRIMARY KEY (id),
    CONSTRAINT unique_politica_empresa UNIQUE (fk_politica, fk_empresa)
);

CREATE TABLE IF NOT EXISTS rediciones.politica_tipo_gasto
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    fk_politica integer,
    fk_tipo_gasto integer,
    CONSTRAINT politica_tipo_gasto_pkey PRIMARY KEY (id),
    CONSTRAINT unique_tipo_gasto UNIQUE (fk_politica, fk_tipo_gasto)
);

CREATE TABLE IF NOT EXISTS rediciones.rendicion
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    fk_rendidor integer NOT NULL,
    descripcion character varying COLLATE pg_catalog."default",
    medio_pago character varying COLLATE pg_catalog."default",
    motivo_rechazo character varying COLLATE pg_catalog."default",
    estado character varying COLLATE pg_catalog."default" NOT NULL DEFAULT 'borrador'::character varying,
    fecha timestamp with time zone NOT NULL,
    fecha_pago timestamp with time zone,
    fecha_rechazo timestamp with time zone,
    fecha_aprobado timestamp with time zone,
    fecha_envio timestamp with time zone,
    CONSTRAINT rendicion_pkey PRIMARY KEY (id)
);

CREATE TABLE IF NOT EXISTS rediciones.rendicion_aprobador
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    fk_rendicion integer NOT NULL,
    fk_uss integer NOT NULL,
    orden integer NOT NULL,
    aprobado boolean,
    fecha_resolucion timestamp with time zone,
    CONSTRAINT rendicion_aprobador_pkey PRIMARY KEY (id),
    CONSTRAINT unique_rendicion_orden UNIQUE (fk_rendicion, orden)
);


CREATE TABLE IF NOT EXISTS rediciones.rendidor_politica
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    fk_uss integer NOT NULL,
    fk_politica integer NOT NULL,
    activo boolean NOT NULL DEFAULT true,
    fecha timestamp with time zone NOT NULL,
    fk_uss_creador integer NOT NULL,
    CONSTRAINT rendidor_politica_pkey PRIMARY KEY (id)
);

COMMENT ON TABLE rediciones.rendidor_politica
    IS 'tabla de relacion e historial, no editar columnas ni eliminar solo cambiar activo true o false';

CREATE TABLE IF NOT EXISTS rediciones.tarifa_kilometro
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    valor_km numeric(10, 2) NOT NULL,
    activa boolean NOT NULL,
    fecha timestamp with time zone NOT NULL,
    CONSTRAINT tarifa_kilometro_pkey PRIMARY KEY (id)
);

CREATE TABLE IF NOT EXISTS rediciones.tipo_cambio
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    fk_moneda integer NOT NULL,
    valor_clp integer NOT NULL,
    fecha date NOT NULL,
    CONSTRAINT tipo_cambio_pkey PRIMARY KEY (id)
);

CREATE TABLE IF NOT EXISTS rediciones.tipo_gasto
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    nombre character varying COLLATE pg_catalog."default" NOT NULL,
    CONSTRAINT tipo_gasto_pkey PRIMARY KEY (id)
);

CREATE TABLE IF NOT EXISTS rediciones.tipo_documento
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    nombre character varying COLLATE pg_catalog."default" NOT NULL,
    CONSTRAINT tipo_documento_pkey PRIMARY KEY (id)
);

ALTER TABLE IF EXISTS rediciones.comprobante
    ADD CONSTRAINT fk_gasto FOREIGN KEY (fk_gasto)
    REFERENCES rediciones.gasto (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.flujo_aprobador
    ADD CONSTRAINT flujo_aprobador_fk_flujo_fkey FOREIGN KEY (fk_flujo)
    REFERENCES rediciones.flujo (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.gasto
    ADD CONSTRAINT fk_tipo_gasto FOREIGN KEY (fk_tipo_gasto)
    REFERENCES rediciones.tipo_gasto (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.gasto
    ADD CONSTRAINT gasto_fk_cuenta_fkey FOREIGN KEY (fk_cuenta)
    REFERENCES rediciones.cuenta_gasto (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.gasto
    ADD CONSTRAINT gasto_fk_empresa_fkey FOREIGN KEY (fk_empresa)
    REFERENCES rediciones.empresa (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.gasto
    ADD CONSTRAINT gasto_fk_moneda_fkey FOREIGN KEY (fk_moneda)
    REFERENCES rediciones.moneda (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.gasto
    ADD CONSTRAINT gasto_fk_rendicion_fkey FOREIGN KEY (fk_rendicion)
    REFERENCES rediciones.rendicion (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.gasto
    ADD CONSTRAINT gasto_fk_rendidor_fkey FOREIGN KEY (fk_rendidor)
    REFERENCES rediciones.rendidor_politica (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.gasto
    ADD CONSTRAINT gasto_fk_tarifa_kilometro_fkey FOREIGN KEY (fk_tarifa_kilometro)
    REFERENCES rediciones.tarifa_kilometro (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.gasto
    ADD CONSTRAINT gasto_fk_tipo_documento_fkey FOREIGN KEY (fk_tipo_documento)
    REFERENCES rediciones.tipo_documento (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.politica
    ADD CONSTRAINT fk_flujo FOREIGN KEY (fk_flujo)
    REFERENCES rediciones.flujo (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.politica_cuenta
    ADD CONSTRAINT fk_cuenta_politica FOREIGN KEY (fk_cuenta_gasto)
    REFERENCES rediciones.cuenta_gasto (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.politica_cuenta
    ADD CONSTRAINT fk_politica_cuenta FOREIGN KEY (fk_politica)
    REFERENCES rediciones.politica (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.politica_empresa
    ADD CONSTRAINT politica_empresa_fk_empresa_fkey FOREIGN KEY (fk_empresa)
    REFERENCES rediciones.empresa (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.politica_empresa
    ADD CONSTRAINT politica_empresa_fk_politica_fkey FOREIGN KEY (fk_politica)
    REFERENCES rediciones.politica (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.politica_tipo_gasto
    ADD CONSTRAINT fk_politica FOREIGN KEY (fk_politica)
    REFERENCES rediciones.politica (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.politica_tipo_gasto
    ADD CONSTRAINT fk_tipo_gasto FOREIGN KEY (fk_tipo_gasto)
    REFERENCES rediciones.tipo_gasto (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.rendicion
    ADD CONSTRAINT rendicion_fk_rendidor_fkey FOREIGN KEY (fk_rendidor)
    REFERENCES rediciones.rendidor_politica (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.rendicion_aprobador
    ADD CONSTRAINT rendicion_aprobador_fk_rendicion_fkey FOREIGN KEY (fk_rendicion)
    REFERENCES rediciones.rendicion (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.rendidor_politica
    ADD CONSTRAINT fk_politica_rendidor FOREIGN KEY (fk_politica)
    REFERENCES rediciones.politica (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;

END;