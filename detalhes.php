
<?php

require_once 'funcoes.php';
exigirLogin();

$timezone = new DateTimeZone('America/Sao_Paulo');
$agora = new DateTimeImmutable('now', $timezone);

$idRecebido = $_GET['id'] ?? null;
$id = false;

if (is_string($idRecebido) || is_int($idRecebido)) {

    $id = filter_var(
        $idRecebido,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
}

$eventoEncontrado = null;
$erroGeral = '';
$erroRegistro = '';
$encerrado = false;

if ($id === false) {

    $erroGeral = 'Identificador do minicurso inválido.';

} else {

    $caminhoEventos = __DIR__ . '/dados/eventos.json';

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

                foreach ($eventos as $evento) {

                    if (!is_array($evento)) {
                        continue;
                    }

                    $idEvento = filter_var(
                        $evento['id'] ?? null,
                        FILTER_VALIDATE_INT,
                        ['options' => ['min_range' => 1]]
                    );

                    if ($idEvento === $id) {

                        $eventoEncontrado = $evento;
                        break;
                    }
                }
            }
        }
    }
}

if ($eventoEncontrado !== null && $erroGeral === '') {

    $nome = $eventoEncontrado['nome'] ?? null;
    $descricao = $eventoEncontrado['descricao'] ?? null;
    $data = $eventoEncontrado['data'] ?? null;
    $horario = $eventoEncontrado['horario'] ?? null;
    $local = $eventoEncontrado['local'] ?? null;

    if (
        !is_string($nome) || trim($nome) === '' ||
        !is_string($descricao) || trim($descricao) === '' ||
        !is_string($local) || trim($local) === ''
    ) {

        $erroRegistro = 'Este minicurso possui informações incompletas.';

    } elseif (
        !is_string($data) ||
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)
    ) {

        $erroRegistro = 'A data cadastrada para este minicurso é inválida.';

    } elseif (
        !is_string($horario) ||
        preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $horario) !== 1
    ) {

        $erroRegistro = 'O horário cadastrado para este minicurso é inválido.';

    } else {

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

            $erroRegistro = 'A data cadastrada para este minicurso é inválida.';

        } else {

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

                $erroRegistro = 'A data ou o horário do minicurso são inválidos.';

            } else {

                $encerrado = $inicioEvento < $agora;

                $dataFormatada = $dataObjeto->format('d/m/Y');
            }
        }
    }
}

$tituloPagina = 'Detalhes do minicurso';

include 'includes/cabecalho.php';

?>

<h1>Detalhes do minicurso</h1>

<?php if ($erroGeral !== ''): ?>

    <div class="vazio">

        <p>
            <?= htmlspecialchars($erroGeral, ENT_QUOTES, 'UTF-8') ?>
        </p>

        <a href="eventos.php" class="botao botao-secundario">
            Voltar aos minicursos
        </a>

    </div>

<?php elseif ($eventoEncontrado === null): ?>

    <div class="vazio">

        <p>Minicurso não encontrado.</p>

        <a href="eventos.php" class="botao botao-secundario">
            Voltar aos minicursos
        </a>

    </div>

<?php elseif ($erroRegistro !== ''): ?>

    <div class="msg-erro">

        <?= htmlspecialchars($erroRegistro, ENT_QUOTES, 'UTF-8') ?>

    </div>

    <a href="eventos.php" class="botao botao-secundario">
        Voltar aos minicursos
    </a>

<?php else: ?>

    <div class="detalhes">

        <h2>
            <?= htmlspecialchars(
                $nome,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </h2>

        <p>
            <strong>Descrição:</strong><br>

            <?= nl2br(
                htmlspecialchars(
                    $descricao,
                    ENT_QUOTES,
                    'UTF-8'
                )
            ) ?>
        </p>

        <p>
            <strong>Data:</strong><br>

            <?= htmlspecialchars(
                $dataFormatada,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </p>

        <p>
            <strong>Horário:</strong><br>

            <?= htmlspecialchars(
                $horario,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </p>

        <p>
            <strong>Local:</strong><br>

            <?= htmlspecialchars(
                $local,
                ENT_QUOTES,
                'UTF-8'
            ) ?>
        </p>

        <?php if ($encerrado): ?>

            <p class="info">
                <strong>Status:</strong>
                Este minicurso já foi realizado.
                As inscrições estão encerradas.
            </p>

        <?php else: ?>

            <p>
                <a
                    href="agendar.php?id=<?= (int) $id ?>"
                    class="botao"
                >
                    Realizar inscrição
                </a>
            </p>

        <?php endif; ?>

        <p>
            <a href="eventos.php" class="botao botao-secundario">
                Voltar aos minicursos
            </a>
        </p>

    </div>

<?php endif; ?>

<?php include 'includes/rodape.php'; ?>
