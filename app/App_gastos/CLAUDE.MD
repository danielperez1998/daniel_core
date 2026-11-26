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
   - Al enviar se registra fecha_envio y nivel_aprobacion (1 o 2), fijo con el tipo de cambio de ese momento:
     - Si la política no tiene max_aprobador1: nivel 1.
     - Si tiene: se suma el monto de los gastos y se pasa a CLP (CLP directo; otra moneda por el
       último tipo_cambio con fecha <= hoy). Mayor que max_aprobador1: nivel 2; si no, nivel 1.
     - Sin tipo de cambio para la moneda no se puede enviar.
     - Nivel 2 se registra aunque la política no tenga fk_aprobador2.
   - Al corregir (volver a Borrador) nivel_aprobacion queda null y se recalcula al reenviar.

3. Aprobada
   - El revisor la aprobó.
   - Solo lectura.

4. Rechazada
   - El revisor la rechazó.
   - Solo lectura: no se pueden agregar, quitar ni editar gastos.
   - Para corregirla se pasa a Borrador con "Corregir rendición" (corregirRendicion).
   - Se puede eliminar directamente, sin pasar a Borrador (eliminarRendicion): sus gastos
     vuelven a "Sin rendir" y se pierde el motivo y la fecha de rechazo.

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
- Aprobador: quien tiene hoy la política en ese nivel (nivel 1 -> fk_aprobador1, nivel 2 -> fk_aprobador2).
  No se filtra por politica.activa. El mantenedor de políticas restringe quién aprueba
  (que exista fk_aprobador2 si hay máximo, que el aprobador no sea rendidor de la política).
- Pendientes: estado enviada y el aprobador es el usuario; orden fecha_envio ascendente.
- Revisadas: fk_aprobador = usuario y estado aprobada, rechazada o pagada, de los últimos 90 días
  según fecha_revision; orden fecha_revision descendente.
- fecha_revision: fecha_aprobado si está aprobada o pagada, fecha_rechazo si está rechazada, null si está pendiente.
- Los gastos van con el mismo formato que getGastos (Gasto::queryGastosBase + formatGasto).
- getComprobanteAprobacion: el aprobador ve el comprobante de un gasto si la rendición del gasto tiene
  fk_aprobador = usuario (sin límite de fecha), o si está enviada y él es el aprobador del nivel actual.
  fk_aprobador solo tiene valor en aprobada, rechazada o pagada (corregirRendicion lo deja en null).
  Solo lectura; usa Gasto::leerComprobante (el más reciente, solo gastos de monto).
- aprobarRendicion: solo una rendición enviada, y solo la aprueba el aprobador del nivel actual
  (una sola aprobación, también en nivel 2: aprueba fk_aprobador2 sin pasar por fk_aprobador1).
  Si el nivel 2 no tiene fk_aprobador2 nadie puede aprobar: lo resuelve el mantenedor de políticas.
  No se filtra por politica.activa.
  Respaldo: el rendidor no puede aprobar su propia rendición (TEMPORALMENTE comentado en el código para pruebas).
  Pasa a aprobada y registra fk_aprobador y fecha_aprobado; los gastos siguen en_rendicion.
  Retorna la rendición con el mismo formato que getAprobaciones.
- rechazarRendicion: mismas reglas de estado y aprobador que aprobarRendicion.
  motivo_rechazo obligatorio (se guarda sin espacios al inicio ni al final; máximo 500 caracteres).
  Pasa a rechazada y registra fk_aprobador, fecha_rechazo y motivo_rechazo; los gastos siguen en_rendicion.
  El rendidor la corrige con corregirRendicion o la elimina con eliminarRendicion.
  Retorna la rendición con el mismo formato que getAprobaciones.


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

los estados se definen como constantes en el modelo y se escriben en minuscula, con _ de separacion y sin tildes
(gasto: sin_rendir, en_rendicion, pagado | rendicion: borrador, enviada, aprobada, rechazada, pagada)


tablas


BEGIN;


CREATE TABLE IF NOT EXISTS rediciones.politica
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    nombre character varying NOT NULL,
    descripcion character varying,
    fk_aprobador1 integer NOT NULL,
    max_aprobador1 integer,
    fk_aprobador2 integer,
    activa boolean NOT NULL DEFAULT true,
    fecha timestamp with time zone NOT NULL,
    PRIMARY KEY (id)
);

CREATE TABLE IF NOT EXISTS rediciones.tarifa_kilometro
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    valor_km numeric(10, 2) NOT NULL,
    activa boolean NOT NULL,
    fecha timestamp with time zone NOT NULL,
    PRIMARY KEY (id)
);

CREATE TABLE IF NOT EXISTS rediciones.rendidor_politica
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    fk_uss integer NOT NULL,
    fk_politica integer NOT NULL,
    activo boolean NOT NULL DEFAULT true,
    fecha timestamp with time zone NOT NULL,
    fk_uss_creador integer NOT NULL,
    PRIMARY KEY (id)
);

COMMENT ON TABLE rediciones.rendidor_politica
    IS 'tabla de relacion e historial, no editar columnas ni eliminar solo cambiar activo true o false';

CREATE TABLE IF NOT EXISTS rediciones.cuenta_gasto
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    codigo character varying NOT NULL,
    nombre character varying NOT NULL,
    activa boolean NOT NULL DEFAULT true,
    fecha timestamp with time zone NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT unique_code UNIQUE (codigo)
);

CREATE TABLE IF NOT EXISTS rediciones.politica_cuenta
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    fk_politica integer NOT NULL,
    fk_cuenta_gasto integer NOT NULL,
    fecha timestamp with time zone NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT unique_cuenta_politica UNIQUE (fk_politica, fk_cuenta_gasto)
);

CREATE TABLE IF NOT EXISTS rediciones.gasto
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    fk_rendidor integer NOT NULL,
    fk_cuenta integer,
    fk_empresa integer,
    fk_moneda integer,
    proveedor character varying,
    monto numeric(10, 2),
    fecha_gasto date NOT NULL,
    descripcion character varying,
    kilometros numeric(10, 2),
    fk_tarifa_kilometro integer,
    fk_rendicion integer,
    fecha timestamp with time zone NOT NULL,
    estado character varying NOT NULL DEFAULT 'sin_rendir',
    fk_tipo_gasto integer NOT NULL,
    origen character varying,
    destino character varying,
    PRIMARY KEY (id)
);

CREATE TABLE IF NOT EXISTS rediciones.comprobante
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    fk_gasto integer NOT NULL,
    img bytea NOT NULL,
    fecha timestamp with time zone NOT NULL,
    PRIMARY KEY (id)
);

CREATE TABLE IF NOT EXISTS rediciones.rendicion
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    fk_rendidor integer NOT NULL,
    fk_aprobador integer,
    descripcion character varying,
    medio_pago character varying,
    motivo_rechazo character varying,
    estado character varying NOT NULL DEFAULT 'borrador',
    fecha timestamp with time zone NOT NULL,
    fecha_pago timestamp with time zone,
    fecha_rechazo timestamp with time zone,
    fecha_aprobado timestamp with time zone,
    fecha_envio timestamp with time zone,
    nivel_aprobacion integer,
    PRIMARY KEY (id)
);

CREATE TABLE IF NOT EXISTS rediciones.empresa
(
    id integer NOT NULL,
    nombre character varying NOT NULL,
    activa boolean NOT NULL DEFAULT true,
    PRIMARY KEY (id)
);

COMMENT ON TABLE rediciones.empresa
    IS 'tabla sincronizada de gesvaldivieso EMPRESA';

CREATE TABLE IF NOT EXISTS rediciones.moneda
(
    id integer NOT NULL,
    nombre character varying NOT NULL,
    sigla character varying NOT NULL,
    idmoneda_ant integer,
    PRIMARY KEY (id)
);

COMMENT ON TABLE rediciones.moneda
    IS 'tabla sincronizada de gesvaldivieso MONEDA';

CREATE TABLE IF NOT EXISTS rediciones.tipo_cambio
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    fk_moneda integer NOT NULL,
    valor_clp integer NOT NULL,
    fecha date NOT NULL,
    PRIMARY KEY (id)
);

CREATE TABLE IF NOT EXISTS rediciones.politica_empresa
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    fk_politica integer NOT NULL,
    fk_empresa integer NOT NULL,
    fecha timestamp with time zone NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT unique_politica_empresa UNIQUE (fk_politica, fk_empresa)
);

CREATE TABLE IF NOT EXISTS rediciones.tipo_gasto
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    nombre character varying NOT NULL,
    PRIMARY KEY (id)
);

CREATE TABLE IF NOT EXISTS rediciones.politica_tipo_gasto
(
    id integer NOT NULL GENERATED BY DEFAULT AS IDENTITY,
    fk_politica integer NOT NULL,
    fk_tipo_gasto integer NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT unique_politica_tipo_gasto UNIQUE (fk_politica, fk_tipo_gasto)
);

ALTER TABLE IF EXISTS rediciones.rendidor_politica
    ADD CONSTRAINT fk_politica_rendidor FOREIGN KEY (fk_politica)
    REFERENCES rediciones.politica (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.politica_cuenta
    ADD CONSTRAINT fk_politica_cuenta FOREIGN KEY (fk_politica)
    REFERENCES rediciones.politica (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.politica_cuenta
    ADD CONSTRAINT fk_cuenta_politica FOREIGN KEY (fk_cuenta_gasto)
    REFERENCES rediciones.cuenta_gasto (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.gasto
    ADD FOREIGN KEY (fk_rendicion)
    REFERENCES rediciones.rendicion (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.gasto
    ADD FOREIGN KEY (fk_rendidor)
    REFERENCES rediciones.rendidor_politica (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.gasto
    ADD FOREIGN KEY (fk_tarifa_kilometro)
    REFERENCES rediciones.tarifa_kilometro (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.gasto
    ADD FOREIGN KEY (fk_cuenta)
    REFERENCES rediciones.cuenta_gasto (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.gasto
    ADD FOREIGN KEY (fk_empresa)
    REFERENCES rediciones.empresa (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.gasto
    ADD FOREIGN KEY (fk_moneda)
    REFERENCES rediciones.moneda (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.gasto
    ADD CONSTRAINT fk_tipo_gasto FOREIGN KEY (fk_tipo_gasto)
    REFERENCES rediciones.tipo_gasto (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.comprobante
    ADD CONSTRAINT fk_gasto FOREIGN KEY (fk_gasto)
    REFERENCES rediciones.gasto (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.rendicion
    ADD FOREIGN KEY (fk_rendidor)
    REFERENCES rediciones.rendidor_politica (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.politica_empresa
    ADD FOREIGN KEY (fk_politica)
    REFERENCES rediciones.politica (id) MATCH SIMPLE
    ON UPDATE NO ACTION
    ON DELETE NO ACTION
    NOT VALID;


ALTER TABLE IF EXISTS rediciones.politica_empresa
    ADD FOREIGN KEY (fk_empresa)
    REFERENCES rediciones.empresa (id) MATCH SIMPLE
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

END;