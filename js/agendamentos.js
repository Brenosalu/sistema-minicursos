// Solicita confirmacao antes de enviar o formulario de cancelamento.
const formulariosCancelamento = document.querySelectorAll('[data-confirmar-cancelamento]');

formulariosCancelamento.forEach(function (formulario) {
    formulario.addEventListener('submit', function (evento) {
        if (!window.confirm('Deseja realmente cancelar sua inscrição neste minicurso?')) {
            evento.preventDefault();
        }
    });
});
