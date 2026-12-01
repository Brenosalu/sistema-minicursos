<?php

require_once 'funcoes.php';
exigirLogin(); // quem não está logado volta para o login

date_default_timezone_set('America/Sao_Paulo');


$usuarioId = $_SESSION['usuario_id'];
$nomeCompleto = $_SESSION['usuario_nome'] ?? '';
$primeiroNome = explode(' ', trim($nomeCompleto))[0];


$eventos = lerJson('eventos.json');
$agendamentos = lerJson('agendamentos.json');


$totalMeusAgendamentos = 0;

foreach ($agendamentos as $agendamento) {
    if (is_array($agendamento) && ($agendamento['usuario_id'] ?? null) == $usuarioId) {
        $totalMeusAgendamentos++;
    }
}


$agora = date('Y-m-d H:i');
$proximos = [];

foreach ($eventos as $evento) {

    if (
        !is_array($evento) ||
        empty($evento['id']) ||
        empty($evento['nome']) ||
        empty($evento['data'])
    ) {
        continue;
    }

    $horario = $evento['horario'] ?? '00:00';
    $dataHora = $evento['data'] . ' ' . $horario;


    if ($dataHora >= $agora) {
        $evento['chave_ordem'] = $dataHora;
        $proximos[] = $evento;
    }
}


usort($proximos, function ($a, $b) {
    return strcmp($a['chave_ordem'], $b['chave_ordem']);
});
$proximos = array_slice($proximos, 0, 3);

$tituloPagina = 'Início';
include 'includes/cabecalho.php';

?>

<h1>Olá, <?= htmlspecialchars($primeiroNome, ENT_QUOTES, 'UTF-8') ?>!</h1>

<p>Bem-vindo(a) ao Sistema de Inscrição em Minicursos.</p>

<div class="detalhes">
    <h2>Seu resumo</h2>

    <?php if ($totalMeusAgendamentos === 0): ?>
        <p>Você ainda não está inscrito em nenhum minicurso.</p>
    <?php elseif ($totalMeusAgendamentos === 1): ?>
        <p>Você está inscrito em <strong>1 minicurso</strong>.</p>
    <?php else: ?>
        <p>Você está inscrito em <strong><?= $totalMeusAgendamentos ?> minicursos</strong>.</p>
    <?php endif; ?>

    <p>
        <a href="eventos.php" class="botao">Ver minicursos</a>
        <a href="meus-agendamentos.php" class="botao botao-secundario">Meus agendamentos</a>
    </p>
</div>

<h2 style="margin-top: 2rem;">Próximos minicursos</h2>

<?php if (empty($proximos)): ?>

    <div class="vazio">
        <p>Não há minicursos futuros cadastrados.</p>
        <p><a href="criar-evento.php" class="botao">Cadastrar minicurso</a></p>
    </div>

<?php else: ?>

    <ul class="lista-eventos">

        <?php foreach ($proximos as $evento): ?>

            <li class="evento">
                <h3><?= htmlspecialchars($evento['nome'], ENT_QUOTES, 'UTF-8') ?></h3>

                <p class="info">
                    <?= htmlspecialchars(date('d/m/Y', strtotime($evento['data'])), ENT_QUOTES, 'UTF-8') ?>
                    às
                    <?= htmlspecialchars($evento['horario'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </p>

                <p class="info">
                    Local: <?= htmlspecialchars($evento['local'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </p>

                <div class="acoes">
                    <a href="detalhes.php?id=<?= (int) $evento['id'] ?>" class="botao">
                        Ver detalhes
                    </a>
                </div>
            </li>

        <?php endforeach; ?>

    </ul>

<?php endif; ?>

<?php include 'includes/rodape.php'; ?>
