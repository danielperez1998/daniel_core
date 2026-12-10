// formatos copiados de la app flutter para que los montos se vean igual

function separarMiles(entero) {
    return entero.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
}

// monto que viene del listado (string numerico), sin decimales
export function formatearMonto(monto) {
    const valor = Number.parseFloat(monto);
    if (Number.isNaN(valor)) {
        return monto ?? '';
    }
    return separarMiles(valor.toFixed(0));
}

// monto calculado, con decimales solo si los tiene
export function formatMonto(valor) {
    const tieneDecimales = valor % 1 !== 0;
    const texto = tieneDecimales ? valor.toFixed(2) : valor.toFixed(0);
    const [entero, decimal] = texto.split('.');
    const enteroFormateado = separarMiles(entero);
    return decimal ? `${enteroFormateado},${decimal}` : enteroFormateado;
}

export function formatRut(rut) {
    const value = String(rut ?? '').replace(/[^0-9kK]/g, '');
    if (value.length < 2) return value;
    const cuerpo = value.slice(0, -1);
    const dv = value.slice(-1).toUpperCase();
    return `${separarMiles(cuerpo)}-${dv}`;
}

export function formatFecha(fecha) {
    if (!fecha) return '';
    const date = new Date(String(fecha).replace(' ', 'T'));
    if (Number.isNaN(date.getTime())) return fecha;
    const pad = (n) => String(n).padStart(2, '0');
    return `${pad(date.getDate())}-${pad(date.getMonth() + 1)}-${date.getFullYear()} ${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

// valores del detalle vienen con punto de miles y coma decimal
export function parseMonto(valor) {
    if (valor === null || valor === undefined) return 0;
    const n = Number.parseFloat(String(valor).replaceAll('.', '').replace(',', '.'));
    return Number.isNaN(n) ? 0 : n;
}

export function parseCantidad(valor) {
    if (valor === null || valor === undefined) return 0;
    const n = Number.parseFloat(String(valor).replace(',', '.'));
    return Number.isNaN(n) ? 0 : n;
}

export function esUrgente(criticidad) {
    return String(criticidad ?? '').toLowerCase().includes('urgente');
}
