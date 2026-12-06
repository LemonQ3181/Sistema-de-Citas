document.addEventListener('DOMContentLoaded', () => {
    function obtenerFechaHoyLocal() {
        const hoy = new Date();
        const anio = hoy.getFullYear();
        const mes = String(hoy.getMonth() + 1).padStart(2, '0');
        const dia = String(hoy.getDate()).padStart(2, '0');
        return `${anio}-${mes}-${dia}`;
    }

    const selectPeriodo = document.getElementById('periodo_reporte');
    const contenedorRango = document.getElementById('rango_personalizado');
    const inputInicio = document.getElementById('fecha_inicio');
    const inputFin = document.getElementById('fecha_fin');

    if (selectPeriodo && inputInicio && inputFin) {
        const fechaHoy = obtenerFechaHoyLocal();
        inputFin.value = fechaHoy;
        inputFin.max = fechaHoy;
        inputInicio.max = fechaHoy;

        selectPeriodo.addEventListener('change', function () {
            if (this.value === 'personalizado') {
                contenedorRango.style.display = 'flex';
                inputInicio.required = true;
                inputFin.required = true;
                inputFin.value = obtenerFechaHoyLocal();
            } else {
                contenedorRango.style.display = 'none';
                inputInicio.required = false;
                inputFin.required = false;
                inputInicio.value = '';
                inputFin.value = obtenerFechaHoyLocal();
            }
        });

        const formReporte = document.querySelector('form');
        if (formReporte) {
            formReporte.addEventListener('submit', (e) => {
                if (selectPeriodo.value === 'personalizado') {
                    if (!inputInicio.value || !inputFin.value) {
                        e.preventDefault();
                        alert('Debe seleccionar ambas fechas para el rango personalizado.');
                        return;
                    }
                    if (inputInicio.value > inputFin.value) {
                        e.preventDefault();
                        alert('La fecha "Desde" no puede ser mayor que la fecha "Hasta".');
                    }
                }
            });
        }
    }
});