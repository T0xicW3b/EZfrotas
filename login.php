<?php
include 'conexao.php';

$mensagem = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha'] ?? '';

    if ($email === '' || $senha === '') {
        $mensagem = 'Preencha o e-mail e a senha.';
    } else {
        try {
            $stmt = $conexao->prepare('SELECT senha FROM usuario WHERE email = ?');
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $usuario = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($usuario && password_verify($senha, $usuario['senha'])) {
                header('Location: index.php');
                exit;
            }

            $mensagem = 'E-mail ou senha inválidos.';
        } catch (mysqli_sql_exception $erro) {
            error_log('EZfrota: falha ao fazer login: ' . $erro->getMessage());
            $mensagem = 'Não foi possível entrar. Tente novamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrar | EZfrota</title>
    <link rel="stylesheet" href="style/style.css">
</head>

<body>
    <main class="login-card">
        <h1>EZfrota</h1>
        <p class="subtitle">Acesse sua conta</p>

        <?php if ($mensagem !== ''): ?>
            <p class="alerta"><?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form action="login.php" method="post">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" placeholder="nome@empresa.com" required>

            <label for="senha">Senha</label>
            <input type="password" id="senha" name="senha" placeholder="Digite sua senha" required>

            <div class="actions">
                <label class="remember" for="lembrar">
                    <input type="checkbox" id="lembrar" name="lembrar">
                    Lembrar-me
                </label>
                <a href="#">Esqueceu a senha?</a>
            </div>
            
            <button type="submit">Entrar</button>
            <a class="signup-button" href="cadastro.php">Cadastrar</a>
        </form>
    </main>
</body>
</html>