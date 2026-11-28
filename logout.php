<?php

require_once __DIR__ . '/funcoes.php';
exigirLogin();

$_SESSION['token_autenticacao'] ??= bin2hex(random_bytes(32));
$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) filter_input(INPUT_POST, 'token');

    if (!hash_equals($_SESSION['token_autenticacao'], $token)) {
        $erro = 'O formulário expirou. Tente novamente.';
    } else {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $cookie = session_get_cookie_params();
            setcookie(session_name(), '', time() - 3600, $cookie['path'], $cookie['domain'], $cookie['secure'], $cookie['httponly']);
        }

        session_destroy();
        header('Location: login.php', true, 303);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sair | Sistema de Minicursos</title>
    <link rel="stylesheet" href="css/estilo.css">
</head>
<body>
    <main class="container">
        <h1>Sair da conta?</h1>

        <?php if ($erro !== ''): ?>
            <p class="msg-erro" role="alert"><?= htmlspecialchars($erro) ?></p>
        <?php endif; ?>

        <form action="logout.php" method="post">
            <input type="hidden" name="token" value="<?= htmlspecialchars($_SESSION['token_autenticacao']) ?>">
            <button type="submit" class="botao">Sair</button>
            <a href="login.php">Voltar</a>
        </form>
    </main>
</body>
</html>
