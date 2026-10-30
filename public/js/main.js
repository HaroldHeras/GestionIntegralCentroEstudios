/**
 * Validaciones del lado del cliente para el CRM.
 * Ubicación: public/js/main.js
 */
$(document).ready(function() {
    
    // Capturamos el evento de envío del formulario de login
    $('#loginForm').on('submit', function(event) {
        let formularioValido = true;
        
        // 1. Validar campo Usuario/Email
        const inputUsuario = $('#username_or_email');
        const valorUsuario = $.trim(inputUsuario.val()); // Eliminamos espacios en blanco

        if (valorUsuario === '') {
            formularioValido = false;
            marcarError(inputUsuario, 'Este campo es obligatorio.');
        } else if (valorUsuario.length < 3) {
            formularioValido = false;
            marcarError(inputUsuario, 'Debe tener al menos 3 caracteres.');
        } else {
            marcarExito(inputUsuario);
        }

        // 2. Validar campo Contraseña
        const inputPassword = $('#password');
        const valorPassword = inputPassword.val();

        if (valorPassword === '') {
            formularioValido = false;
            marcarError(inputPassword, 'La contraseña es obligatoria.');
        } else {
            marcarExito(inputPassword);
        }

        // Si alguna validación falló, detenemos el envío del formulario al servidor
        if (!formularioValido) {
            event.preventDefault();
        }
    });

    /**
     * Función auxiliar para pintar visualmente el error con clases de Bootstrap 5
     */
    function marcarError(input, mensaje) {
        input.removeClass('is-valid').addClass('is-invalid');
        
        // Buscamos si ya existe el texto de error en este contenedor para no duplicarlo
        let contenedorMeta = input.closest('.form-group-container');
        let feedback = contenedorMeta.find('.invalid-feedback');
        
        if (feedback.length === 0) {
            // Se inserta dinámicamente justo debajo del input-group
            input.closest('.input-group').after(`<div class="invalid-feedback d-block small mt-1">${mensaje}</div>`);
        } else {
            feedback.text(mensaje).show();
        }
    }

    /**
     * Función auxiliar para limpiar errores si el campo es correcto
     */
    function marcarExito(input) {
        input.removeClass('is-invalid').addClass('is-valid');
        input.closest('.form-group-container').find('.invalid-feedback').remove();
    }
});
