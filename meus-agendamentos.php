<?php

require_once 'includes/funcoes-agendamentos.php';
exigirLogin();

$usuarioId = idAgendamentoValido($_SESSION['usuario_id']);
$meusAgendamentos = [];
$erro = '';
$bloqueio = bloquearAgendamentos(LOCK_SH);
if ($bloqueio === false) {
    $erro = 'Não foi possível acessar os agendamentos.';
} else {
    $agendamentos = lerAgendamentos();
    liberarAgendamentos($bloqueio);
    if ($agendamentos === false) {
        $erro = 'Não foi possível ler os agendamentos. Verifique o arquivo de dados.';
    } else {
        
        foreach ($agendamentos as $agendamento) {
            if ($usuarioId !== false && (int) $agendamento['usuario_id'] === $usuarioId) {
                $meusAgendamentos[] = $agendamento;
            }
        }
    }
}
$eventos = lerJson('eventos.json');
$agora = new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo'));
$tituloPagina = 'Meus agendamentos';
include 'includes/cabecalho.php';
?>

<h1>Meus agendamentos</h1>
<p>Acompanhe suas inscrições em minicursos.</p>
<p><a href="eventos.php" class="botao">Ver minicursos disponíveis</a></p>

<?php if ($erro !== ''): ?>
    <div class="msg-erro" role="alert"><?= htmlspecialchars($erro) ?></div>
<?php elseif (empty($meusAgendamentos)): ?>
    <div class="vazio">
        <p>Você ainda não está inscrito em nenhum minicurso.</p>
    </div>
<?php else: ?>
    <ul class="lista-eventos">
        <?php foreach ($meusAgendamentos as $agendamento): ?>
            <?php
            $eventoId = (int) $agendamento['evento_id'];
            $evento = buscarMinicursoAgendamento($eventos, $eventoId);
            $inicio = $evento !== null ? inicioMinicursoAgendamento($evento) : false;
            ?>
            <li class="evento">
                <?php if ($evento !== null && dadosMinicursoAgendamentoValidos($evento)): ?>
                    <h3><?= htmlspecialchars($evento['nome']) ?></h3>
                    <p class="info"><?= $inicio->format('d/m/Y') ?> às <?= htmlspecialchars($evento['horario']) ?></p>
                    <p class="info">Local: <?= htmlspecialchars($evento['local']) ?></p>
                    <?php if ($inicio <= $agora): ?>
                        <p class="info"><strong>Status:</strong> Encerrado</p>
                    <?php endif; ?>
                <?php else: ?>
                    <h3>Minicurso indisponível</h3>
                    <p class="info">Os dados deste minicurso não estão disponíveis. Você ainda pode cancelar a inscrição.</p>
                <?php endif; ?>
                <div class="acoes">
                    <a href="detalhes.php?id=<?= $eventoId ?>" class="botao">Ver detalhes</a>
                    <form action="cancelar.php" method="post" data-confirmar-cancelamento>
                        <input type="hidden" name="id" value="<?= (int) $agendamento['id'] ?>">
                        <input type="hidden" name="evento_id" value="<?= $eventoId ?>">
                        <input type="hidden" name="token" value="<?= htmlspecialchars(tokenAgendamento()) ?>">
                        <button type="submit" class="botao botao-perigo">Cancelar inscrição</button>
                    </form>
                </div>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<script src="js/agendamentos.js" defer></script>
<?php include 'includes/rodape.php'; ?>
