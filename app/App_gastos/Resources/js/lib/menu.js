// copia de la clase Menu de Core/Resources/js/usuario/usuario.js
export class Menu {

    arrMenu = null;
    container = null;

    onnavigate = null;

    expandTemplate = null;
    collapseTemplate = null;
    itemFinalTemplate = null;

    constructor({
        "arrMenu": arrMenu,
        "container": container,
        "onNavigate" : onNavigate = null,
    }) {
        this.arrMenu = arrMenu;
        this.container = container;

        this.expandTemplate = document.createElement("div");
        this.expandTemplate.className = "d-flex justify-content-between btn btn-menu align-items-center p-0";
        this.expandTemplate.innerHTML = `
            <button type="button" class="btnNavigate w-100 text-start border-0 bg-transparent btn text-white">
                <span class="txtItem">
                    Usuarios
                </span>
            </button>
            <button type="button" class="me-2 btnExpand border-0 bg-transparent btn text-white" data-bs-toggle="collapse" aria-expanded="true">
                <i class="bi bi-chevron-down"></i>
            </button>
        `;
        this.collapseTemplate = document.createElement("div");
        this.collapseTemplate.className = "collapse show";
        this.collapseTemplate.innerHTML = `
        
        `;

        this.itemFinalTemplate = document.createElement("button");
        this.itemFinalTemplate.type = "button";
        this.itemFinalTemplate.className = "btn btn-menu w-100 text-start text-white";
        

        this.listarMenu();

        this.onnavigate = onNavigate;
    }

    onNavigate(callback){
        this.onnavigate = callback;
    }

    listarMenu() {

        this.container.innerHTML = "";

        const menu = this.crearNivel(this.arrMenu);

        this.container.appendChild(menu);
    }

    crearNivel(items) {

        const container = document.createElement("div");

        items.forEach(item => {

            const tieneHijos = item.child && item.child.length > 0;

            if (tieneHijos) {

                const collapseId = `menu-${item.action_id}`;

                let viewItem = this.expandTemplate.cloneNode(true);
                viewItem.querySelector(".txtItem").textContent = item.label;
                viewItem.querySelector(".btnExpand").setAttribute("data-bs-target", `#${collapseId}`);
                viewItem.querySelector(".btnExpand").setAttribute("aria-controls", `${collapseId}`);
                viewItem.querySelector(".btnNavigate").disabled = !item.permiso;
                viewItem.querySelector(".btnNavigate").addEventListener("click", () => {
                    this.onnavigate?.(item);
                });
                if(item.current_id){
                    viewItem.classList.replace("btn-menu", "btn-menu-select");
                }
                let collapse = this.collapseTemplate.cloneNode(true);
                collapse.id = collapseId;
                collapse.addEventListener('show.bs.collapse', (e) => {
                    viewItem.querySelector(".btnExpand").classList.remove('rotated');
                });
                collapse.addEventListener('hide.bs.collapse', () => {
                    viewItem.querySelector(".btnExpand").classList.add('rotated');
                });
                collapse.addEventListener('show.bs.collapse', (e) => {
                    e.stopPropagation();
                });

                collapse.addEventListener('hide.bs.collapse', (e) => {
                    e.stopPropagation();
                });                

                const hijos = this.crearNivel(item.child);
                hijos.classList.add("ms-3");

                collapse.appendChild(hijos);
                container.appendChild(viewItem);
                container.appendChild(collapse);

            }else{
                let viewItem = this.itemFinalTemplate.cloneNode(true);
                viewItem.disabled = !item.permiso;
                viewItem.textContent = `${item.label}`;
                viewItem.addEventListener("click", () => {
                    this.onnavigate?.(item);
                });
                if(item.current_id){
                    viewItem.classList.replace("btn-menu", "btn-menu-select");
                }                
                container.appendChild(viewItem);
            }

        });

        return container;
    }
    

}
