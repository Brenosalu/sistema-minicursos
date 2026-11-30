<?php

require_once __DIR__ . '/../funcoes.php';

// Redireciona com a mensagem que o cabeçalho do grupo já sabe exibir.
function mensagemAgendamento($tipo, $texto, $destino = 'meus-agendamentos.php') {
    $_SESSION['msg'] = ['tipo' => $tipo, 'texto' => $texto];
    header('Location: ' . $destino, true, 303);
    exit;
}

function idAgendamentoValido($valor) {
    if (!is_string($valor) && !is_int($valor)) {
        return false;
    }
    return filter_var($valor, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
}

function tokenAgendamento() {
    if (empty($_SESSION['token_agendamento'])) {
        $_SESSION['token_agendamento'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['token_agendamento'];
}

function conferirTokenAgendamento() {
    $token = $_POST['token'] ?? '';
    return is_string($token) && isset($_SESSION['token_agendamento'])
        && hash_equals($_SESSION['token_agendamento'], $token);
}

function buscarMinicursoAgendamento($eventos, $id) {
    foreach ($eventos as $evento) {
        if (is_array($evento) && idAgendamentoValido($evento['id'] ?? null) === $id) {
            return $evento;
        }
    }
    return null;
}

// A data e o horário são os mesmos usados na parte de minicursos.
function inicioMinicursoAgendamento($evento) {
    $data = $evento['data'] ?? null;
    $horario = $evento['horario'] ?? null;
    if (!is_string($data) || !is_string($horario)
        || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $data)
        || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $horario)) {
        return false;
    }
    $dataHora = $data . ' ' . $horario;
    $inicio = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $dataHora,
        new DateTimeZone('America/Sao_Paulo'));
    if ($inicio === false || $inicio->format('Y-m-d H:i') !== $dataHora) {
        return false;
    }
    return $inicio;
}

function dadosMinicursoAgendamentoValidos($evento) {
    foreach (['nome', 'local', 'descricao'] as $campo) {
        if (!is_string($evento[$campo] ?? null) || trim($evento[$campo]) === '') {
            return false;
        }
    }
    return inicioMinicursoAgendamento($evento) !== false;
}

// O arquivo auxiliar impede que duas inscrições simultâneas leiam e gravem
// a mesma lista ao mesmo tempo. A extensão .tmp já é ignorada pelo Git.
function bloquearAgendamentos($modo) {
    $arquivo = @fopen(__DIR__ . '/../dados/agendamentos.lock.tmp', 'c');
    if ($arquivo === false) {
        return false;
    }
    if (!flock($arquivo, $modo)) {
        fclose($arquivo);
        return false;
    }
    return $arquivo;
}

function liberarAgendamentos($arquivo) {
    flock($arquivo, LOCK_UN);
    fclose($arquivo);
}

// Diferencia uma lista vazia de um arquivo com erro, evitando perder dados.
// Deve ser chamada enquanto o bloqueio acima estiver ativo.
function lerAgendamentos() {
    $caminho = __DIR__ . '/../dados/agendamentos.json';
    if (!is_file($caminho)) {
        return false;
    }
    $conteudo = @file_get_contents($caminho);
    if ($conteudo === false || !is_array(json_decode($conteudo))) {
        return false;
    }
    $dados = json_decode($conteudo, true);
    $ids = [];
    foreach ($dados as $registro) {
        if (!is_array($registro)) {
            return false;
        }
        $id = idAgendamentoValido($registro['id'] ?? null);
        if ($id === false || isset($ids[$id])
            || idAgendamentoValido($registro['usuario_id'] ?? null) === false
            || idAgendamentoValido($registro['evento_id'] ?? null) === false) {
            return false;
        }
        $ids[$id] = true;
    }
    return $dados;
}

function inscricaoExiste($agendamentos, $usuarioId, $eventoId) {
    foreach ($agendamentos as $agendamento) {
        if ((int) $agendamento['usuario_id'] === $usuarioId
            && (int) $agendamento['evento_id'] === $eventoId) {
            return true;
        }
    }
    return false;
}

// Usa a função compartilhada de gravação, com arquivo temporário como no cadastro.
// Assim uma falha de gravação não substitui o JSON original por dados incompletos.
function salvarAgendamentos($agendamentos) {
    $pasta = __DIR__ . '/../dados/';
    $temporario = 'agendamentos-' . bin2hex(random_bytes(16)) . '.tmp';
    if (@gravarJson($temporario, array_values($agendamentos))
        && @rename($pasta . $temporario, $pasta . 'agendamentos.json')) {
        return true;
    }
    @unlink($pasta . $temporario);
    return false;
}
