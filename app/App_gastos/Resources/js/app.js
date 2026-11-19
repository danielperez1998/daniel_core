// entry de vite del modulo App_gastos
// carga el js de la vista segun data-view del body

const viewJs = document.body.dataset.view;

if(viewJs == "gastos"){
    import('./gastos/gastos');
}
