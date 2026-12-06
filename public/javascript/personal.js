document.addEventListener('DOMContentLoaded', () => {
    const params = new URLSearchParams(window.location.search);
    if (params.get('ok') === '1') {
        alert('Personal registrado exitosamente.');
    } else if (params.get('editado') === '1') {
        alert('Datos del personal actualizados correctamente.');
    }

    const nombresRoles = {
        doctora: 'Doctora',
        asistente: 'Asistente Médico',
        secretario: 'Secretario/a'
    };

    const tbody = document.getElementById('tabla_personal_body');
    if (tbody) {
        fetch('../../../controllers/PersonalController.php?accion=listar')
            .then(res => res.json())
            .then(lista => {
                if (!lista.length) {
                    tbody.innerHTML = '<tr><td colspan="5" style="text-align: center;">No hay personal registrado en la base de datos.</td></tr>';
                    return;
                }

                tbody.innerHTML = lista.map(p => {
                    const esActivo = p.estado === 'Activo';
                    const badgeHtml = esActivo
                        ? '<span class="badge active">Activo</span>'
                        : '<span class="badge inactive">Inactivo</span>';

                    const botonEstado = esActivo
                        ? `<form action="../../../controllers/PersonalController.php" method="POST" style="display:inline;">
                               <input type="hidden" name="accion" value="cambiar_estado">
                               <input type="hidden" name="id" value="${p.id}">
                               <input type="hidden" name="nuevo_estado" value="Inactivo">
                               <button type="submit" class="btn-action btn-danger" title="Desactivar acceso">❌</button>
                           </form>`
                        : `<form action="../../../controllers/PersonalController.php" method="POST" style="display:inline;">
                               <input type="hidden" name="accion" value="cambiar_estado">
                               <input type="hidden" name="id" value="${p.id}">
                               <input type="hidden" name="nuevo_estado" value="Activo">
                               <button type="submit" class="btn-action" style="background-color: #10b981; color: white;" title="Reactivar acceso">✅</button>
                           </form>`;

                    return `
                        <tr>
                            <td>${p.nombre}</td>
                            <td>${p.usuario}</td>
                            <td>${nombresRoles[p.rol] || p.rol}</td>
                            <td>${badgeHtml}</td>
                            <td>
                                <a href="../editar%20personal/editar_personal.html?id=${p.id}" class="btn-action btn-edit" title="Editar" style="text-decoration:none; display:inline-block; background-color:#f59e0b; color:white;">🖍</a>
                                ${botonEstado}
                            </td>
                        </tr>
                    `;
                }).join('');
            });
    }

    // Validación del formulario de nuevo personal
    const formRegistro = document.querySelector('form[action*="PersonalController.php"]');
    if (formRegistro) {
        formRegistro.addEventListener('submit', (e) => {
            const pass = document.getElementById('password')?.value || '';
            const confirmPass = document.getElementById('confirm_password')?.value || '';

            if (pass.length < 4) {
                e.preventDefault();
                alert('La contraseña debe tener al menos 4 caracteres.');
                return;
            }

            if (pass !== confirmPass) {
                e.preventDefault();
                alert('Las contraseñas no coinciden. Verifíquelas.');
            }
        });
    }
});