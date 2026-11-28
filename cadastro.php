<?php

require_once __DIR__ . '/funcoes.php';

if (estaLogado()) {
    header('Location: login.php', true, 303);
    exit;
}

// Mantém a leitura e a gravação no mesmo bloqueio para evitar cadastros duplicados.
function cadastrarUsuario($nome, $email, $senha) {
    $mensagemErro = 'Não foi possível salvar o cadastro. Tente novamente.';
    $pastaDados = __DIR__ . '/dados/';
    $bloqueio = @fopen($pastaDados . 'usuarios.lock.tmp', 'c');

    if ($bloqueio === false) {
        return $mensagemErro;
    }

    try {
        if (!flock($bloqueio, LOCK_EX)) {
            return $mensagemErro;
        }

        $usuarios = lerJson('usuarios.json');
        $id = 1;

        foreach ($usuarios as $usuario) {
            if (strcasecmp($usuario['email'], $email) === 0) {
                return 'Este e-mail já está cadastrado.';
            }

            $id = max($id, $usuario['id'] + 1);
        }

        $usuarios[] = [
            'id' => $id,
            'nome' => $nome,
            'email' => $email,
            'senha' => password_hash($senha, PASSWORD_DEFAULT)
        ];

        $temporario = 'usuarios-' . bin2hex(random_bytes(16)) . '.tmp';

        if (@gravarJson($temporario, $usuarios) && @rename($pastaDados . $temporario, $pastaDados . 'usuarios.json')) {
            return '';
        }

        @unlink($pastaDados . $temporario);
        return $mensagemErro;
    } finally {
        fclose($bloqueio);
    }
}

$_SESSION['token_autenticacao'] ??= bin2hex(random_bytes(32));
$erro = '';
$nome = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = trim((string) filter_input(INPUT_POST, 'nome'));
    $email = strtolower(trim((string) filter_input(INPUT_POST, 'email')));
    $senha = (string) filter_input(INPUT_POST, 'senha');
    $confirmacao = (string) filter_input(INPUT_POST, 'confirmacao');
    $token = (string) filter_input(INPUT_POST, 'token');

    if (!hash_equals($_SESSION['token_autenticacao'], $token)) {
        $erro = 'O formulário expirou. Tente novamente.';
    } elseif ($nome === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erro = 'Informe seu nome e um e-mail válido.';
    } elseif (!preg_match('/^.{6,}$/us', $senha) || strlen($senha) > 72 || strpos($senha, "\0") !== false) {
        $erro = 'A senha deve ter pelo menos 6 caracteres e no máximo 72 bytes.';
    } elseif ($senha !== $confirmacao) {
        $erro = 'As senhas devem ser iguais.';
    } else {
        $erro = cadastrarUsuario($nome, $email, $senha);

        if ($erro === '') {
            $_SESSION['cadastro_concluido'] = true;
            header('Location: login.php', true, 303);
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cadastro | Sistema de Minicursos</title>
    <link rel="stylesheet" href="css/estilo.css">
    <script src="js/scripts.js" defer></script>
</head>
<body>
    <main class="container">
        <h1>Criar uma conta</h1>

        <?php if ($erro !== ''): ?>
            <p class="msg-erro" role="alert"><?= htmlspecialchars($erro) ?></p>
        <?php endif; ?>

        <form action="cadastro.php" method="post" class="formulario" data-autenticacao>
            <input type="hidden" name="token" value="<?= htmlspecialchars($_SESSION['token_autenticacao']) ?>">

            <div class="campo">
                <label for="nome">Nome completo</label>
                <input type="text" id="nome" name="nome" value="<?= htmlspecialchars($nome) ?>" autocomplete="name" required>
            </div>
            <div class="campo">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" autocomplete="username" required>
            </div>
            <div class="campo">
                <label for="senha">Senha (mínimo de 6 caracteres)</label>
                <div class="campo-senha">
                    <input type="password" id="senha" name="senha" autocomplete="new-password" minlength="6" required>
                    <button type="button" class="alternar-senha" data-alternar-senha="senha" aria-controls="senha" aria-label="Mostrar senha" hidden>Mostrar</button>
                </div>
            </div>
            <div class="campo">
                <label for="confirmacao">Confirme a senha</label>
                <div class="campo-senha">
                    <input type="password" id="confirmacao" name="confirmacao" autocomplete="new-password" required>
                    <button type="button" class="alternar-senha" data-alternar-senha="confirmação de senha" aria-controls="confirmacao" aria-label="Mostrar confirmação de senha" hidden>Mostrar</button>
                </div>
            </div>
            <button type="submit" class="botao">Cadastrar</button>
            <p class="rodape-form"><a href="login.php">Já tenho uma conta</a></p>
        </form>
    </main>
</body>
</html>
