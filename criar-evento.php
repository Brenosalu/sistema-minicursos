
<?php

require_once 'funcoes.php';
exigirLogin();

$timezone = new DateTimeZone('America/Sao_Paulo');
$agora = new DateTimeImmutable('now', $timezone);
$hoje = $agora->format('Y-m-d');

$valores = [
    'nome' => '',
    'descricao' => '',
    'data' => '',
    'horario' => '',
    'local' => ''
];

$erros = [];
$erroGeral = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    foreach ($valores as $campo => $valor) {

        $recebido = $_POST[$campo] ?? null;

        $valores[$campo] = is_string($recebido)
            ? trim($recebido) : '';
    }

    foreach ($valores as $campo => $valor) {

        if ($valor === '') {
            $erros[$campo] = 'Este campo é obrigatório.';
        }
    }

    $dataValida = false;

    if (!isset($erros['data'])) {

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $valores['data'])) {

            $partesData = explode('-', $valores['data']);

            $dataValida = checkdate(
                (int) $partesData[1],
                (int) $partesData[2],
                (int) $partesData[0]
            );
        }

        if (!$dataValida) {
            $erros['data'] = 'Informe uma data válida.';
        }
    }

    $horarioValido = false;

    if (!isset($erros['horario'])) {

        $horarioValido = preg_match(
            '/^(?:[01]\d|2[0-3]):[0-5]\d$/',
            $valores['horario']
        ) === 1;

        if (!$horarioValido) {
            $erros['horario'] = 'Informe um horário válido.';
        }
    }

    if ($dataValida && $horarioValido) {

        $dataHora = $valores['data'] . ' ' . $valores['horario'];

        $inicioEvento = DateTimeImmutable::createFromFormat(
            '!Y-m-d H:i',
            $dataHora,
            $timezone
        );

        if (
            $inicioEvento === false ||
            $inicioEvento->format('Y-m-d H:i') !== $dataHora
        ) {

            $erros['data'] = 'Informe uma data e horário válidos.';

        } elseif ($inicioEvento < $agora) {

            $erros['data'] = 'A data e o horário precisam ser futuros.';
            $erros['horario'] = 'O horário informado já passou.';
        }
    }

    if (empty($erros)) {

        $pastaDados = __DIR__ . '/dados';
        $arquivoEventos = $pastaDados . '/eventos.json';

        if (!is_dir($pastaDados)) {

            $erroGeral = 'A pasta de dados não foi encontrada.';

        } elseif (!is_file($arquivoEventos)) {

            $erroGeral = 'O arquivo eventos.json não foi encontrado. Verifique se ele foi criado a partir do modelo.';

        } elseif (!is_readable($arquivoEventos)) {

            $erroGeral = 'Não foi possível ler o arquivo de eventos.';

        } elseif (!is_writable($arquivoEventos)) {

            $erroGeral = 'Não foi possível gravar os dados. Verifique as permissões do arquivo.';

        } else {

            $conteudo = file_get_contents($arquivoEventos);

            if ($conteudo === false) {

                $erroGeral = 'Não foi possível acessar os dados dos minicursos.';

            } else {

                $estruturaJson = json_decode($conteudo);

                if (
                    json_last_error() !== JSON_ERROR_NONE ||
                    !is_array($estruturaJson)
                ) {

                    $erroGeral = 'O arquivo eventos.json possui um formato inválido.';

                } else {

                    $estruturaValida = true;

                    foreach ($estruturaJson as $registro) {

                        if (!is_object($registro)) {
                            $estruturaValida = false;
                            break;
                        }
                    }

                    if (!$estruturaValida) {

                        $erroGeral = 'Existem registros inválidos no arquivo de eventos.';

                    } else {

                        $eventos = lerJson('eventos.json');

                        $maiorId = 0;

                        foreach ($eventos as $eventoExistente) {

                            if (!is_array($eventoExistente)) {
                                continue;
                            }

                            $idValor = $eventoExistente['id'] ?? null;

                            if (is_int($idValor) || is_string($idValor)) {

                                $idExistente = filter_var(
                                    $idValor,
                                    FILTER_VALIDATE_INT,
                                    ['options' => ['min_range' => 1]]
                                );

                                if ($idExistente !== false) {
                                    $maiorId = max($maiorId, $idExistente);
                                }
                            }
                        }

                        $proximoId = $maiorId + 1;

                        $novoEvento = [
                            'id' => $proximoId,
                            'nome' => $valores['nome'],
                            'descricao' => $valores['descricao'],
                            'data' => $valores['data'],
                            'horario' => $valores['horario'],
                            'local' => $valores['local']
                        ];

                        $eventos[] = $novoEvento;

                        if (gravarJson('eventos.json', $eventos)) {

                            $_SESSION['msg'] = [
                                'tipo' => 'sucesso',
                                'texto' => 'Minicurso cadastrado com sucesso!'
                            ];

                            header('Location: eventos.php');
                            exit;

                        } else {

                            $erroGeral = 'Não foi possível salvar o minicurso. Verifique as permissões do arquivo.';
                        }
                    }
                }
            }
        }
    }
}

$tituloPagina = 'Cadastrar Minicurso';
include 'includes/cabecalho.php';

?>

<h1>Cadastrar Minicurso</h1>

<p>Preencha os campos abaixo para cadastrar um novo minicurso.</p>

<?php if ($erroGeral !== ''): ?>

    <div class="msg-erro">
        <?= htmlspecialchars($erroGeral, ENT_QUOTES, 'UTF-8') ?>
    </div>

<?php endif; ?>

<form
    class="formulario"
    id="formulario-evento"
    action="criar-evento.php"
    method="POST"
    novalidate
>

    <div class="campo">
        <label for="nome">Nome do Minicurso*</label>

        <input
            type="text"
            id="nome"
            name="nome"
            required
            value="<?= htmlspecialchars($valores['nome'], ENT_QUOTES, 'UTF-8') ?>"
            class="<?= isset($erros['nome']) ? 'invalido' : '' ?>"
        >

        <?php if (isset($erros['nome'])): ?>
            <small class="erro-campo">
                <?= htmlspecialchars($erros['nome'], ENT_QUOTES, 'UTF-8') ?>
            </small>
        <?php endif; ?>
    </div>

    <div class="campo">
        <label for="descricao">Descrição*</label>

        <textarea
            id="descricao"
            name="descricao"
            required
            ><?= htmlspecialchars($valores['descricao'], ENT_QUOTES, 'UTF-8') ?></textarea>

        <?php if (isset($erros['descricao'])): ?>
            <small class="erro-campo">
                <?= htmlspecialchars($erros['descricao'], ENT_QUOTES, 'UTF-8') ?>
            </small>
        <?php endif; ?>
    </div>

    <div class="campo">
        <label for="data">Data*</label>

        <input
            type="date"
            id="data"
            name="data"
            min="<?= htmlspecialchars($hoje, ENT_QUOTES, 'UTF-8') ?>"
            required
            value="<?= htmlspecialchars($valores['data'], ENT_QUOTES, 'UTF-8') ?>"
            class="<?= isset($erros['data']) ? 'invalido' : '' ?>"
        >

        <?php if (isset($erros['data'])): ?>
            <small class="erro-campo">
                <?= htmlspecialchars($erros['data'], ENT_QUOTES, 'UTF-8') ?>
            </small>
        <?php endif; ?>
    </div>

    <div class="campo">
        <label for="horario">Horário*</label>

        <input
            type="time"
            id="horario"
            name="horario"
            required
            value="<?= htmlspecialchars($valores['horario'], ENT_QUOTES, 'UTF-8') ?>"
            class="<?= isset($erros['horario']) ? 'invalido' : '' ?>"
        >

        <?php if (isset($erros['horario'])): ?>
            <small class="erro-campo">
                <?= htmlspecialchars($erros['horario'], ENT_QUOTES, 'UTF-8') ?>
            </small>
        <?php endif; ?>
    </div>

    <div class="campo">
        <label for="local">Local*</label>

        <input
            type="text"
            id="local"
            name="local"
            required
            value="<?= htmlspecialchars($valores['local'], ENT_QUOTES, 'UTF-8') ?>"
            class="<?= isset($erros['local']) ? 'invalido' : '' ?>"
        >

        <?php if (isset($erros['local'])): ?>
            <small class="erro-campo">
                <?= htmlspecialchars($erros['local'], ENT_QUOTES, 'UTF-8') ?>
            </small>
        <?php endif; ?>
    </div>

    <button type="submit" class="botao">
        Cadastrar Minicurso
    </button>

</form>

<script>
document.getElementById('formulario-evento').addEventListener('submit', function(evento) {

    const campos = this.querySelectorAll('[required]');

    for (const campo of campos) {

        if (campo.value.trim() === '') {

            evento.preventDefault();

            alert('Preencha todos os campos obrigatórios.');

            campo.focus();

            return;
        }
    }

    const data = document.getElementById('data');
    const horario = document.getElementById('horario');

    const inicioEvento = new Date(
        data.value + 'T' + horario.value + ':00'
    );

    if (Number.isNaN(inicioEvento.getTime())) {

        evento.preventDefault();

        alert('Informe uma data e horário válidos.');

        data.focus();

        return;
    }

    if (inicioEvento < new Date()) {

        evento.preventDefault();

        alert('A data e o horário do minicurso precisam ser futuros.');

        data.focus();
    }
});
</script>

<?php include 'includes/rodape.php'; ?>
