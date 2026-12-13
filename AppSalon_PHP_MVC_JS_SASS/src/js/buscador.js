document.addEventListener('DOMContentLoaded', function() {
    iniciarApp();
});

function iniciarApp() {
    buscarPorFecha();
}

function buscarPorFecha() {
    const fechaInput = document.querySelector('#fecha');
    fechaInput.addEventListener('input', function(e) {
        const fechaSeleccionada = e.target.value;

        // No recargar con la fecha vacía o con el año a medio escribir
        if(!fechaSeleccionada || fechaSeleccionada < '1000') return;

        window.location = `?fecha=${fechaSeleccionada}`;
    });
}