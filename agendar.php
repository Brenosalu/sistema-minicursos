<?php

require_once 'includes/funcoes-agendamentos.php';
exigirLogin();

$usuarioId = idAgendamentoValido($_SESSION['usuario_id']);
$metodo = $_SERVER['REQUEST_METHOD'];
// detalhes.php já aponta para agendar.php?id=ID. O GET apenas mostra a confirmação.
$eventoId = idAgendamentoValido($metodo === 'POST' ? ($_POST['evento_id'] ?? null) : ($_GET['id'] ?? null));

if ($usuarioId === false || $eventoId === false || !in_array($metodo, ['GET', 'POST'])) {
    mensagemAgendamento('erro', 'Inscrição inválida.', 'eventos.php');
}
if ($metodo === 'POST' && !conferirTokenAgendamento()) {
    mensagemAgendamento('erro', 'Formulário inválido ou expirado. Tente novamente.', 'eventos.php');
}

$bloqueio = bloquearAgendamentos($metodo === 'POST' ? LOCK_EX : LOCK_SH);
if ($bloqueio === false) {
    mensagemAgendamento('erro', 'Não foi possível acessar os agendamentos. Tente novamente.');
}

$erro = '';
$agendamentos = lerAgendamentos();
$evento = buscarMinicursoAgendamento(lerJson('eventos.json'), $eventoId);

if ($agendamentos === false) {
    $erro = 'Não foi possível ler os agendamentos. Verifique o arquivo de dados.';
} elseif ($evento === null) {
    $erro = 'Minicurso não encontrado.';
} elseif (!dadosMinicursoAgendamentoValidos($evento)) {
    $erro = 'O minicurso possui informações inválidas.';
} elseif (inicioMinicursoAgendamento($evento) <= new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo'))) {
    $erro = 'Este minicurso já ocorreu ou começou. As inscrições estão encerradas.';
} elseif (inscricaoExiste($agendamentos, $usuarioId, $eventoId)) {
    $erro = 'Você já está inscrito neste minicurso.';
}

if ($erro === '' && $metodo === 'POST') {
    // Gera um identificador numérico único entre os registros existentes.
    $maiorId = 0;
    foreach ($agendamentos as $agendamento) {
        $maiorId = max($maiorId, (int) $agendamento['id']);
    }
    if ($maiorId === PHP_INT_MAX) {
        $erro = 'Não foi possível gerar um identificador para a inscrição.';
    } else {
        $agendamentos[] = [
            'id' => $maiorId + 1,
            'usuario_id' => $usuarioId,
            'evento_id' => $eventoId
        ];
        if (!salvarAgendamentos($agendamentos)) {
            $erro = 'Não foi possível salvar a inscrição. Tente novamente.';
        }
    }
}
liberarAgendamentos($bloqueio);

if ($erro !== '') {
    mensagemAgendamento('erro', $erro);
}
if ($metodo === 'POST') {
    mensagemAgendamento('sucesso', 'Inscrição realizada com sucesso!');
}

$tituloPagina = 'Realizar inscrição';
include 'includes/cabecalho.php';
?>

<h1>Realizar inscrição</h1>
<div class="detalhes">
    <h2><?= htmlspecialchars($evento['nome']) ?></h2>
    <p class="info"><?= inicioMinicursoAgendamento($evento)->format('d/m/Y') ?> às <?= htmlspecialchars($evento['horario']) ?></p>
    <p><strong>Local:</strong> <?= htmlspecialchars($evento['local']) ?></p>
    <p>Deseja confirmar sua inscrição neste minicurso?</p>
    <form action="agendar.php" method="post">
        <input type="hidden" name="evento_id" value="<?= $eventoId ?>">
        <input type="hidden" name="token" value="<?= htmlspecialchars(tokenAgendamento()) ?>">
        <button type="submit" class="botao">Confirmar inscrição</button>
        <a href="detalhes.php?id=<?= $eventoId ?>" class="botao botao-secundario">Voltar</a>
    </form>
</div>

<?php include 'includes/rodape.php'; ?>
