<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar conta | EZfrota</title>
    <link rel="stylesheet" href="style/style.css">

    <?php 

    include 'conexao.php'; 
    
    $mensagem = '';
    $tipo_mensagem = ''; //preencher com 'erro' ou 'sucesso'

    $nome = trim($_POST['nome'] ?? '');
    $cnpj = preg_replace('/\D/', '', $_POST['cnpj'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $telefone = preg_replace('/\D/', '', $_POST['telefone'] ?? '');
    $senha = trim($_POST['senha'] ?? '');
    $confirmar_senha = trim($_POST['confirmar_senha'] ?? '');

    if($nome == '' || $cnpj == '' || $email == '' || $telefone == '' ||$senha == ''){
        $mensagem = 'Preencha todos os campos obrigatórios!';
        $tipo_mensagem = 'erro';
    }elseif($senha != $confirmar_senha){
        $mensagem = 'As senhas não coincidem.';
        $tipo_mensagem = 'erro';
    }else{
        $senha_hash = password_hash($senha, PASSWORD_DEFAULT);
    

        $sql = 'INSERT INTO usuario (nome_empresa, cnpj, telefone, email, senha) VALUES (?,?,?,?,?)';
        $stmt = $conexao->prepare($sql);

        if($stmt){
            $stmt->bind_param('sssss', $nome, $cnpj, $telefone, $email, $senha_hash);
            try {
                $stmt->execute();
                $mensagem = 'Conta criada com sucesso! Você ja pode fazer o login.';
                $tipo_mensagem = 'sucesso';
            } catch (mysqli_sql_exception $erro) {
                error_log('EZfrota: falha ao cadastrar conta: ' . $erro->getMessage());
                $tipo_mensagem = 'erro';
                if ($erro->getCode() === 1062 && strpos($erro->getMessage(), 'telefone') !== false) {
                    $mensagem = 'Este telefone já está cadastrado.';
                } elseif ($erro->getCode() === 1062) {
                    $mensagem = 'Já existe uma conta com este e-mail ou CNPJ.';
                } else {
                    $mensagem = 'Não foi possível cadastrar. Tente novamente.';
                }
            }
            $stmt->close();
        }
        else{
            $mensagem = 'Erro ao consultar o banco.';
            $tipo_mensagem = 'erro';
        }
    }
    ?>

</head>
<body>
    <main class="login-card cadastro-card">
        <h1>EZfrota</h1>

        <!-- mensagem de erro -->
        <?php if($mensagem != ''): ?>
            <div class="alerta <?= htmlspecialchars($tipo_mensagem, ENT_QUOTES, 'UTF-8') ?>">
                <?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <p class="subtitle">Crie sua conta</p>

        <form action="" method="post">
            <label for="nome">Nome da empresa</label>
            <input type="text" id="nome" name="nome" placeholder="Nome da sua empresa" required>

            <label for="cnpj">CNPJ</label>
            <input type="text" id="cnpj" name="cnpj" placeholder="00.000.000/0000-00" required>

            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" placeholder="nome@empresa.com" required>

            <label for="telefone">Telefone</label>
            <input type="tel" id="telefone" name="telefone" placeholder="(00) 00000-0000" required>

            <label for="senha">Senha</label>
            <input type="password" id="senha" name="senha" placeholder="Digite uma senha" minlength="6" required>

            <label for="confirmar_senha">Confirmar senha</label>
            <input type="password" id="confirmar_senha" name="confirmar_senha" placeholder="Digite a senha novamente" minlength="6" required>

            <button type="submit">Criar conta</button>

            <p class="form-footer">Já possui uma conta? <a href="login.php">Entrar</a></p>
        </form>
    </main>
</body>
</html>