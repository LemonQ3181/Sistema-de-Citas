document.addEventListener('DOMContentLoaded', () => {
    const params = new URLSearchParams(window.location.search);
    const error = params.get('error');

    if (error === 'usuario_inactivo') {
        alert('Acceso denegado: Tu usuario se encuentra INACTIVO. Contacta a la administración.');
    } else if (error === 'credenciales_invalidas') {
        alert('Usuario o contraseña incorrectos.');
    }

    const formLogin = document.querySelector('form');
    if (formLogin) {
        formLogin.addEventListener('submit', (e) => {
            const usuario = formLogin.querySelector('[name="usuario"]')?.value.trim();
            const password = formLogin.querySelector('[name="password"]')?.value.trim();

            if (!usuario || !password) {
                e.preventDefault();
                alert('Por favor, complete su usuario y contraseña.');
            }
        });
    }
});