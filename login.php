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

        <form action="" method="post">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" placeholder="nome@empresa.com" required>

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