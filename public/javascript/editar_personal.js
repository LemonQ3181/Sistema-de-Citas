document.addEventListener('DOMContentLoaded', () => {
    const params = new URLSearchParams(window.location.search);
    const id = params.get('id');

    if (params.get('error') === 'password') {
        alert('Las contraseñas nuevas no coinciden. Inténtalo de nuevo.');
    }

    if (id) {
        const inputId = document.getElementById('personal_id');
        if (inputId) inputId.value = id;

        fetch(`../../../controllers/PersonalController.php?accion=obtener&id=${encodeURIComponent(id)}`)
            .then(res => res.json())
            .then(p => {
                if (!p) return;
                document.getElementById('nombre').value = p.nombre;
                document.getElementById('rol').value = p.rol;
                document.getElementById('usuario').value = p.usuario;
                document.getElementById('estado').value = p.estado.toLowerCase();
            });
    }

    const formEditar = document.querySelector('form');
    if (formEditar) {
        formEditar.addEventListener('submit', (e) => {
            const pass = document.getElementById('password')?.value || '';
            const confirmPass = document.getElementById('confirm_password')?.value || '';

            if (pass !== '' && pass !== confirmPass) {
                e.preventDefault();
                alert('Las contraseñas nuevas no coinciden.');
            }
        });
    }
});