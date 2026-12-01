
<?php

require_once 'funcoes.php';
exigirLogin();

$timezone = new DateTimeZone('America/Sao_Paulo');
$agora = new DateTimeImmutable('now', $timezone);

$caminhoEventos = __DIR__ . '/dados/eventos.json';

$eventos = [];
$erroGeral = '';
$quantidadeInvalidos = 0;

if (!is_file($caminhoEventos)) {

    $erroGeral = 'O arquivo de minicursos não foi encontrado.';

} elseif (!is_readable($caminhoEventos)) {

    $erroGeral = 'Não foi possível acessar os minicursos cadastrados.';

} else {

    $conteudo = file_get_contents($caminhoEventos);

    if ($conteudo === false) {

        $erroGeral = 'Não foi possível ler os dados dos minicursos.';

    } else {

        $dadosJson = json_decode($conteudo);

        if (
            json_last_error() !== JSON_ERROR_NONE ||
            !is_array($dadosJson)
        ) {

            $erroGeral = 'O arquivo de minicursos possui um formato inválido.';

        } else {

            $eventos = lerJson('eventos.json');
        }
    }
}

$eventosValidos = [];

if ($erroGeral === '') {

    foreach ($eventos as $evento) {

        if (!is_array($evento)) {
            $quantidadeInvalidos++;
            continue;
        }

        $id = filter_var(
            $evento['id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );

        $nome = $evento['nome'] ?? null;
        $descricao = $evento['descricao'] ?? null;
        $local = $evento['local'] ?? null;

        if (
            $id === false ||
            !is_string($nome) || trim($nome) === '' ||
            !is_string($descricao) || trim($descricao) === '' ||
            !is_string($local) || trim($local) === ''
        ) {
            $quantidadeInvalidos++;
            continue;
        }

        $data = $evento['data'] ?? null;

        if (!is_string($data)) {
            $quantidadeInvalidos++;
            continue;
        }

        $dataObjeto = DateTimeImmutable::createFromFormat(
            '!Y-m-d',
            $data,
            $timezone
        );

        $errosData = DateTimeImmutable::getLastErrors();

        $dataValida = $dataObjeto !== false
            && (
                $errosData === false ||
                (
                    $errosData['warning_count'] === 0 &&
                    $errosData['error_count'] === 0
                )
            )
            && $dataObjeto->format('Y-m-d') === $data;

        if (!$dataValida) {
            $quantidadeInvalidos++;
            continue;
        }

        $horario = $evento['horario'] ?? null;

        if (
            !is_string($horario) ||
            preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $horario) !== 1
        ) {
            $quantidadeInvalidos++;
            continue;
        }

        $dataHora = $data . ' ' . $horario;

        $inicioEvento = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i',
            $dataHora,
            $timezone
        );

        $errosHorario = DateTimeImmutable::getLastErrors();

        $dataHoraValida = $inicioEvento !== false
            && (
                $errosHorario === false ||
                (
                    $errosHorario['warning_count'] === 0 &&
                    $errosHorario['error_count'] === 0
                )
            )
            && $inicioEvento->format('Y-m-d H:i') === $dataHora;

        if (!$dataHoraValida) {
            $quantidadeInvalidos++;
            continue;
        }

        $encerrado = $inicioEvento < $agora;

        $eventosValidos[] = [
            'id' => $id,
            'nome' => trim($nome),
            'descricao' => trim($descricao),
            'data' => $dataObjeto->format('d/m/Y'),
            'horario' => $horario,
            'local' => trim($local),
            'encerrado' => $encerrado
        ];
    }
}

$tituloPagina = 'Minicursos disponíveis';

include 'includes/cabecalho.php';

?>

<h1>Minicursos disponíveis</h1>

<p>Confira os minicursos cadastrados no sistema.</p>

<p>
    <a href="criar-evento.php" class="botao">
        Cadastrar minicurso
    </a>
</p>

<?php if ($erroGeral !== ''): ?>

    <div class="msg-erro">
        <?= htmlspecialchars($erroGeral, ENT_QUOTES, 'UTF-8') ?>
    </div>

<?php else: ?>

    <?php if ($quantidadeInvalidos > 0): ?>

        <div class="msg-erro">
            Alguns registros de minicursos possuem dados inválidos
            e não puderam ser exibidos.
        </div>

    <?php endif; ?>

    <?php if (empty($eventosValidos)): ?>

        <div class="vazio">
            <?php if (empty($eventos)): ?>

                <p>Nenhum minicurso cadastrado até o momento.</p>

            <?php else: ?>

                <p>Não existem minicursos com informações válidas para exibição.</p>

            <?php endif; ?>
        </div>

    <?php else: ?>

        <ul class="lista-eventos">

            <?php foreach ($eventosValidos as $evento): ?>

                <li class="evento">

                    <h3>
                        <?= htmlspecialchars(
                            $evento['nome'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </h3>

                    <?php if ($evento['encerrado']): ?>

                        <p class="info">
                            <strong>Status:</strong> Encerrado
                        </p>

                    <?php endif; ?>

                    <p class="info">
                        <?= htmlspecialchars(
                            $evento['data'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>

                        às

                        <?= htmlspecialchars(
                            $evento['horario'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>

                    <p class="info">
                        Local:

                        <?= htmlspecialchars(
                            $evento['local'],
                            ENT_QUOTES,
                            'UTF-8'
                        ) ?>
                    </p>

                    <div class="acoes">

                        <a
                            href="detalhes.php?id=<?= $evento['id'] ?>"
                            class="botao"
                        >
                            Ver detalhes
                        </a>

                    </div>

                </li>

            <?php endforeach; ?>

        </ul>

    <?php endif; ?>

<?php endif; ?>

<?php include 'includes/rodape.php'; ?>
