

export function fechaView(fecha){

    fecha = new Date(fecha);

    var dia = String(fecha.getDate()).padStart(2, '0');
    var mes = String(fecha.getMonth() + 1).padStart(2, '0'); // Los meses empiezan en 0
    var año = fecha.getFullYear();
    var formato = `${dia}-${mes}-${año}`;

    return formato;
}

export async function autoFetch(url, data) {
    let respuesta = {
        success: false,
        data: null,
        message: null,
        bodyText : null,
        status : null
    };
    let responseData = {};
    
    try {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            credentials: 'include',
            body: JSON.stringify(data),
        });
        
        var r =  await response.text();
        
        try {
            responseData = JSON.parse(r);
            respuesta.data = responseData; 
        } catch {
            respuesta.data = {};
            respuesta.bodyText = r;
        }

        respuesta.status = response.status;

        if (!response.ok) {

            if (response.status === 419) {
                respuesta.message = "El formulario ha expirado, Debe recargar la pagina";
            }else if(response.status === 401){  
                respuesta.message = "Sesion no iniciada";
                setTimeout(() => {
                    window.location.reload();
                }, 1000);
            }else{
                if('message' in responseData){
                    respuesta.message = responseData.message;
                }else{
                    respuesta.message = "El servidor está temporalmente caído. Intente más tarde.";
                }                        
            }
        }else{

            respuesta.success = true;
            if('message' in responseData){
                respuesta.message = responseData.message;
            }else{
                respuesta.message = "Operación exitosa";
            }
        }
    } catch (error) {
        if (error instanceof TypeError) {
            respuesta.message = "No hay conexión a Internet o el servidor no responde.";
        }else{
            respuesta.message = "Ocurrió un error inesperado. Vuelva a intentarlo.";
        }
    }
    return respuesta;
}

export async function consumirStream({ url, body, onChunk, onEnd, onError }) {

    let respuestaError = {
        data: null,
        message: null,
        bodyText : null,
        status : null
    };

    try {
        const response = await fetch(url, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": "{{ csrf_token() }}",
                'Accept': 'application/json'
            },
            body: JSON.stringify(body)
        });

        if (!response.ok) {
            txtResponse = await response.text();
            try{
                dataJson = JSON.parse(txtResponse);
                respuestaError.data = dataJson;
                if (response.status === 419) {
                    respuestaError.message = "El formulario ha expirado, Debe recargar la pagina";
                }else if(response.status === 401){  
                    respuestaError.message = "Sesion no iniciada";
                }else{
                    if('message' in dataJson){
                        respuestaError.message = dataJson.message;
                    }else{
                        respuestaError.message = "El servidor está temporalmente caído. Intente más tarde.";
                    }                         
                }

            }catch{
                respuestaError.bodyText = txtResponse;
                respuestaError.message = "El servidor está temporalmente caído. Intente más tarde.";
            }
            respuestaError.status = response.status;
            onError?.(respuestaError);
            return;
        }

        const reader = response.body.getReader();
        const decoder = new TextDecoder("utf-8");

        let buffer = "";

        while (true) {
            const { value, done } = await reader.read();
            if (done) break;

            buffer += decoder.decode(value, { stream: true });

            // procesar JSON completos (uno por línea)
            const lines = buffer.split("\n");
            buffer = lines.pop(); // deja el incompleto

            for (const line of lines) {
                if (!line.trim()) continue;

                try {
                    const json = JSON.parse(line);
                    onChunk?.(json);
                } catch (e) {
                    console.error("JSON inválido:", line);
                }
            }
        }

        onEnd?.();
    } catch (err) {
        
        if (err instanceof TypeError) {
            respuestaError.message = "No hay conexión a Internet o el servidor no responde.";
        }else{
            respuestaError.message = "Ocurrió un error inesperado. Vuelva a intentarlo.";
        }

        onError?.(respuestaError);
    }
}


export function showAlert({ title, message, confirm = false }) {
    return new Promise(resolve => {

        const template = document.getElementById('modalAlerta');
        const modalElement = template.cloneNode(true);

        const modalId = 'modalAlerta' + Date.now() + '_' + Math.random();
        modalElement.id = modalId;

        document.body.appendChild(modalElement);

        const modalAlerta = new bootstrap.Modal(modalElement);

        modalElement.querySelector('.viewTitulo').textContent = title;
        modalElement.querySelector('.alertaMsg').innerHTML = message;

        const okBtn = modalElement.querySelector('.btnOk');
        const cancelBtn = modalElement.querySelector('.btnCancelar');

        cancelBtn.classList.toggle('d-none', !confirm);

        okBtn.onclick = () => {
            modalAlerta.hide();
            resolve(true);
        };

        cancelBtn.onclick = () => {
            modalAlerta.hide();
            resolve(false);
        };

        // Limpiar DOM al cerrar
        modalElement.addEventListener('hidden.bs.modal', () => {
            modalElement.remove();
        });

        modalAlerta.show();
        modalElement.addEventListener('shown.bs.modal', function () {
            okBtn.focus();
        });

        const backdrop = document.querySelector('.modal-backdrop:last-child');
        backdrop.classList.add('session-expired')                
    });
}
let bloqueoTeclado = function(e) {
    e.preventDefault();
    e.stopPropagation();
    return false;
};

export function PantallaCarga(activa,elementoCarga){
    return new Promise((resolve, reject) => {
        var divcarga = document.getElementById("capaFondocarga");
        if(activa == 1){
            divcarga.remove();
            var newDivCarga = divcarga.cloneNode(true);
            elementoCarga.append(newDivCarga);

            newDivCarga.style.display = "block";
            $('#basePagina :input').prop('tabindex', -1);
            $('#basePagina a').prop('tabindex', -1);
            document.addEventListener('keydown', bloqueoTeclado, true);
        }else if(activa == 0){
            divcarga.style.display = "none";
            $('#basePagina :input').prop('tabindex', 1);
            $('#basePagina a').prop('tabindex', 1);
            document.removeEventListener('keydown', bloqueoTeclado, true);
        }
        resolve(true);
    });
}

/**
 * Crea un input HTML para buscar elementos dentro de un array.
 *
 * @param {Array} arrData - Datos utilizados para generar la búsqueda.
 * Cada elemento debe tener la siguiente estructura:
 * 
 * {
 *   valor: 1,
 *   nombre: "ejemplo",
 *   HtmlNombre: "&lt;div class='txtSearch'&gt;ejemplo&lt;/div&gt;"
 * }
 *
 * @param {string} direccion - Dirección donde se despliega la lista.
 * Valores permitidos:
 * - "arriba"
 * - "abajo"
 *
 * @returns {Object} Objeto con los elementos generados:
 * {
 *   elemento: HTMLElement,  // Bloque HTML para agregar al DOM
 *   inpTexto: HTMLElement,  // Input buscador aislado
 *   saveId: HTMLElement      // Input con valor guardado aislado
 * }
 */

export function crearInpBuscadorHtml(arrData,direccion){
    let newElement = document.getElementById("autoCompletHtmlElement").cloneNode(true);
    newElement.removeAttribute('id');

    let inpText = newElement.children[0]; 
    let inpSaveId = newElement.children[1]; 
    
    
    let listContainer = newElement.children[2];
    let listScroll = newElement.querySelector(".autocompleteHtml-scroll");
    let listResult = newElement.querySelector(".autocompleteHtml-list");


    let indexFoco;
    let focoInpText = false;
    let resultIndex = -1;
    let arrItem = null;
    let isClickingInside = false;

    listContainer.classList.add(direccion);

    listContainer.addEventListener("mousedown", () => {
        isClickingInside = true;
    });

    document.addEventListener("mousedown", (e) => {
        if(!listContainer.contains(e.target)) {
            isClickingInside = false;
        }
    });


    inpText.addEventListener("click", function(EventInpt) {
        
        var item;
        var index = 0;
        var busqueda = this.value;
        
        cerrarLista();
        indexFoco = -1;
        listContainer.style.display = "";

        for(index = 0; index < arrData.length; index++) {
            
            resultIndex = arrData[index]['nombre']
                .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
                .toUpperCase()
                .indexOf(
                    busqueda
                        .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
                        .toUpperCase()
                );
            
            if (resultIndex >= 0) {
                item = document.createElement("DIV");
                item.classList.add("autocompleteHtml-item");
                
                item.innerHTML = `
                    ${arrData[index]['HtmlNombre']}
                    <input type='hidden' value='${arrData[index]['nombre']}'>
                    <input type='hidden' value='${arrData[index]['valor']}'>
                `;
                
                item.addEventListener("mousedown", function(e) {
                    inpText.value = this.getElementsByTagName("input")[0].value;
                    inpSaveId.value = this.getElementsByTagName("input")[1].value;
                    inpSaveId.dispatchEvent(new Event('change'));
                    cerrarLista();                        
                    focoInpText = true;
                });
                
                listResult.appendChild(item);
                if(inpSaveId.value != ""){ // en caso de que exista valor guardardo el scroll ira a la seleccion
                    if(inpSaveId.value == arrData[index]['valor']){
                        focoItem(item);
                        inpText.select();
                    }
                }
            }
        }
        //inpText.scrollIntoView({ block: "start", behavior: "auto" });

    });

    inpText.addEventListener("input", function(e) { 
        var item;
        var index = 0;
        var busqueda = this.value;
        cerrarLista();

        indexFoco = -1;
        inpSaveId.value = "";
        listContainer.style.display = "";
        inpSaveId.dispatchEvent(new Event('change'));
    
        for(index = 0; index < arrData.length; index++) {
            
            resultIndex = arrData[index]['nombre']
                .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
                .toUpperCase()
                .indexOf(
                    busqueda
                        .normalize("NFD").replace(/[\u0300-\u036f]/g, "")
                        .toUpperCase()
                );


            if (resultIndex >= 0) {
                item = document.createElement("DIV");
                item.classList.add("autocompleteHtml-item");
                
                var textSearch = `${arrData[index]['nombre'].substr(0,resultIndex)}<span style="font-weight:600">${arrData[index]['nombre'].substr(resultIndex, busqueda.length)}</span>${arrData[index]['nombre'].substr(resultIndex + busqueda.length,arrData[index]['nombre'].length)}`;

                item.innerHTML = `
                    ${arrData[index]['HtmlNombre']}
                    <input type='hidden' value='${arrData[index]['nombre']}'>
                    <input type='hidden' value='${arrData[index]['valor']}'>
                `;
                item.querySelector(".txtSearch").innerHTML = textSearch;

                item.addEventListener("mousedown", function(e) {
                    inpText.value = this.getElementsByTagName("input")[0].value;
                    inpSaveId.value = this.getElementsByTagName("input")[1].value;

                    inpSaveId.dispatchEvent(new Event('change'));
                    cerrarLista();
                    focoInpText = true;
                });

                listResult.appendChild(item);
            }
        }
    });
    
    inpText.addEventListener("keydown", function(e) {//  para manejar los item con el teclado        
        
        if(listResult.firstElementChild){// para saber si existe lista
            if (e.keyCode == 40) { // flecha abajo
                if(indexFoco >= 0){
                    quitarFocoItem();
                }
                indexFoco++;
                focoItem();
            }else if (e.keyCode == 38) {//flecha arriba
                if(indexFoco >= 0){
                    quitarFocoItem();
                }                    
                indexFoco--;
                focoItem();
            }else if (e.keyCode == 13) { // enter para seleccionar item
                e.preventDefault();
                if (indexFoco > -1) {
                    arrItem = listResult.querySelectorAll(".autocompleteHtml-item");
                    if(arrItem[indexFoco]){
                        var mousedown = new MouseEvent('mousedown', {
                            view: window,
                            bubbles: true,
                            cancelable: true,
                        });
                        arrItem[indexFoco].dispatchEvent(mousedown);
                        focoInpText = false;
                    }
                }
            }else if (e.keyCode == 9) {

                if (indexFoco > -1) {
                    e.preventDefault();
                    arrItem = listResult.querySelectorAll(".autocompleteHtml-item");

                    if(arrItem[indexFoco]){
                        var mousedown = new MouseEvent('mousedown', {
                            view: window,
                            bubbles: true,
                            cancelable: true,
                        });
                        arrItem[indexFoco].dispatchEvent(mousedown);
                        focoInpText = false;
                    }
                }
    
            }else if(e.keyCode == 27){
                e.preventDefault();
                e.stopPropagation();
                cerrarLista();
            }
        }
    });

    function focoItem(item) {
        if(!item){
            arrItem = listResult.querySelectorAll(".autocompleteHtml-item");

            if(arrItem.length <= indexFoco){ // si el foco alcaza el maximo vuelve al inicio
                indexFoco = 0;
            }
            if(indexFoco < 0){ // si el foco alcanza el minimo va hasta el final
                indexFoco = arrItem.length - 1;
            }
            arrItem[indexFoco].scrollIntoView({ block: "nearest", behavior: "auto" });
            arrItem[indexFoco].classList.add("autocomplete-active");

        }else{
            indexFoco = Array.from(listResult.children).indexOf(item);
            item.scrollIntoView({ block: "nearest", behavior: "auto" });
            item.classList.add("autocomplete-active");
        }
    }

    function quitarFocoItem() {
        arrItem = listResult.querySelectorAll(".autocompleteHtml-item");
        arrItem[indexFoco].classList.remove("autocomplete-active");
    }
    
    function cerrarLista() {
        listResult.innerHTML = "";
        listContainer.style.display = "none";
    }

    inpText.addEventListener("blur", function (e) {
        if(focoInpText){
            inpText.focus();
            focoInpText = false;
        }
        if(!isClickingInside){
            cerrarLista();
        }else{
            inpText.focus();
        }
    });

    return {'elemento' : newElement,"inpTexto" : inpText,'saveId' : inpSaveId} ;
}


export async function navegar(ruta){
    await PantallaCarga(1,document.body);
    setTimeout(async () => {
        PantallaCarga(0,document.body);
    }, 8000);
    window.location.href = ruta;
}

export function showToast(title, message, color) {
    let container = document.getElementById('toast-container');

    let toastEl = document.getElementById("plantillas").querySelector(".toastTemplate").cloneNode(true);
    if (!toastEl) return;
    toastEl.classList.remove('d-none');
    toastEl.querySelector('.me-auto').textContent = title; // Cambiamos el título
    toastEl.querySelector('.toast-body').innerHTML = message; // Cambiamos el mensaje
    toastEl.querySelector('small').textContent = new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit',second: '2-digit', hour12: false }); // timestamp

    if(color){
        toastEl.querySelector('.colorAlert').setAttribute("class","me-2 rounded-circle " + color);
    }else{
        toastEl.querySelector('.colorAlert').setAttribute("class","me-2 rounded-circle bg-primary"); 
    }
  

    container.appendChild(toastEl);

    // Inicializamos y mostramos
    const toast = new bootstrap.Toast(toastEl, { delay: 5000 });
    toast.show();

    // Limpiar del DOM cuando se cierre
    toastEl.addEventListener('hidden.bs.toast', () => toastEl.remove());
}