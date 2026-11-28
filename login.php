<?php

require_once __DIR__ . '/funcoes.php';

$logado = estaLogado();

if ($logado && is_file(__DIR__ . '/inicio.php')) {
    header('Location: inicio.php', true, 303);
    exit;
}

$_SESSION['token_autenticacao'] ??= bin2hex(random_bytes(32));
$erro = '';
$email = '';
$cadastroConcluido = !empty($_SESSION['cadastro_concluido']);
unset($_SESSION['cadastro_concluido']);

if (!$logado && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) filter_input(INPUT_POST, 'email'));
    $senha = (string) filter_input(INPUT_POST, 'senha');
    $token = (string) filter_input(INPUT_POST, 'token');

    if (!hash_equals($_SESSION['token_autenticacao'], $token)) {
        $erro = 'O formulário expirou. Tente novamente.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $senha === '') {
        $erro = 'Informe um e-mail válido e a senha.';
    } else {
        $erro = 'E-mail ou senha incorretos.';

        foreach (lerJson('usuarios.json') as $usuario) {
            if (strcasecmp($usuario['email'], $email) === 0 && password_verify($senha, $usuario['senha'])) {
                session_regenerate_id(true);
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['usuario_nome'] = $usuario['nome'];
                unset($_SESSION['token_autenticacao']);

                $destino = is_file(__DIR__ . '/inicio.php') ? 'inicio.php' : 'login.php';
                header('Location: ' . $destino, true, 303);
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | Sistema de Minicursos</title>
    <link rel="stylesheet" href="css/estilo.css">
    <script src="js/scripts.js" defer></script>
</head>
<body>
    <main class="container">
        <?php if ($logado): ?>
            <h1>Área do usuário</h1>
            <p>Bem-vindo, <?= htmlspecialchars($_SESSION['usuario_nome'] ?? '') ?>!</p>
            <p><a href="index.php">Página inicial</a> · <a href="logout.php">Sair</a></p>
        <?php else: ?>
            <h1>Entrar</h1>

            <?php if ($cadastroConcluido): ?>
                <p class="msg-sucesso" role="status">Cadastro realizado. Entre com seu e-mail e senha.</p>
            <?php endif; ?>
            <?php if ($erro !== ''): ?>
                <p class="msg-erro" role="alert"><?= htmlspecialchars($erro) ?></p>
            <?php endif; ?>

            <form action="login.php" method="post" class="formulario" data-autenticacao>
                <input type="hidden" name="token" value="<?= htmlspecialchars($_SESSION['token_autenticacao']) ?>">

                <div class="campo">
                    <label for="email">E-mail</label>
                    <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>" autocomplete="username" required>
                </div>
                <div class="campo">
                    <label for="senha">Senha</label>
                    <div class="campo-senha">
                        <input type="password" id="senha" name="senha" autocomplete="current-password" required>
                        <button type="button" class="alternar-senha" data-alternar-senha="senha" aria-controls="senha" aria-label="Mostrar senha" hidden>Mostrar</button>
                    </div>
                </div>
                <button type="submit" class="botao">Entrar</button>
                <p class="rodape-form"><a href="cadastro.php">Criar uma conta</a></p>
            </form>
        <?php endif; ?>
    </main>
</body>
</html>
