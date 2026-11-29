document.querySelectorAll('[data-autenticacao]').forEach(function (formulario) {
    const email = formulario.elements.email;
    const senha = formulario.elements.senha;
    const nome = formulario.elements.nome;
    const confirmacao = formulario.elements.confirmacao;

    formulario.noValidate = true;

    formulario.addEventListener('submit', function (evento) {
        email.value = email.value.trim();

        if (confirmacao) {
            nome.value = nome.value.trim();

            const tamanhoSenha = Array.from(senha.value).length;
            const bytesSenha = new TextEncoder().encode(senha.value).length;
            const senhaValida = tamanhoSenha >= 6 && bytesSenha <= 72;

            senha.setCustomValidity(senha.value && !senhaValida
                ? 'A senha deve ter pelo menos 6 caracteres e no máximo 72 bytes.'
                : '');
            confirmacao.setCustomValidity(confirmacao.value && confirmacao.value !== senha.value
                ? 'As senhas devem ser iguais.'
                : '');
        }

        if (!formulario.reportValidity()) {
            evento.preventDefault();
        }
    });

    formulario.querySelectorAll('[data-alternar-senha]').forEach(function (botao) {
        const campo = document.getElementById(botao.getAttribute('aria-controls'));
        botao.hidden = false;

        botao.addEventListener('click', function () {
            const mostrar = campo.type === 'password';
            campo.type = mostrar ? 'text' : 'password';
            const acao = mostrar ? 'Ocultar' : 'Mostrar';
            botao.textContent = acao;
            botao.setAttribute('aria-label', acao + ' ' + botao.dataset.alternarSenha);
        });
    });
});
