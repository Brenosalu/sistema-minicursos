<?php

require_once 'includes/funcoes-agendamentos.php';
exigirLogin();

// Cancelar altera dados e, por isso, só pode ser feito por POST.
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !conferirTokenAgendamento()) {
    mensagemAgendamento('erro', 'Cancelamento inválido. Utilize a página Meus agendamentos.');
}

$usuarioId = idAgendamentoValido($_SESSION['usuario_id']);
$id = idAgendamentoValido($_POST['id'] ?? null);
$eventoId = idAgendamentoValido($_POST['evento_id'] ?? null);
if ($usuarioId === false || $id === false || $eventoId === false) {
    mensagemAgendamento('erro', 'Agendamento inválido.');
}

$bloqueio = bloquearAgendamentos(LOCK_EX);
if ($bloqueio === false) {
    mensagemAgendamento('erro', 'Não foi possível acessar os agendamentos. Tente novamente.');
}

$agendamentos = lerAgendamentos();
$erro = '';
if ($agendamentos === false) {
    $erro = 'Não foi possível ler os agendamentos. Verifique o arquivo de dados.';
} else {
    $encontrado = false;
    foreach ($agendamentos as $indice => $agendamento) {
        // O usuário não pode cancelar uma inscrição de outra pessoa.
        if ((int) $agendamento['id'] === $id
            && (int) $agendamento['usuario_id'] === $usuarioId
            && (int) $agendamento['evento_id'] === $eventoId) {
            unset($agendamentos[$indice]);
            $encontrado = true;
            break;
        }
    }
    if (!$encontrado) {
        $erro = 'Agendamento não encontrado ou não pertence a você.';
    } elseif (!salvarAgendamentos($agendamentos)) {
        $erro = 'Não foi possível cancelar a inscrição. Tente novamente.';
    }
}
liberarAgendamentos($bloqueio);

if ($erro !== '') {
    mensagemAgendamento('erro', $erro);
}
mensagemAgendamento('sucesso', 'Inscrição cancelada com sucesso!');
