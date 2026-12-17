<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrar | EZfrota</title>
    <link rel="stylesheet" href="style/style.css">
</head>

<?php
    include 'conexao.php';
    
    $mensagem = '';
    $tipo_mensagem = ''; //preencher com 'erro' ou 'sucesso'

    $senha = trim($_POST['senha']);
    $email = trim($POST['email'] ?? '');

    // $cnpj = trim($_POST['cnpj'] ?? '');
    // $telefone = trim($POST['telefone'] ?? '');
    //nome = trim($_POST['nome'] ?? '');


    if($senha = '' || $email = ''){
        $mensagem = 'Preencha todos os campos obrigatórios!';
        $tipo_mensagem = 'erro';
    }else{ 
        //$senha_hash = password_hash($senha, PASSWORD_DEFAULT); 
        //nao precisa do senha_hash, descobri que tem uma função que verifica pra mim
        $sql = 'SELECT senha FROM usuario WHERE email = ?';
        $stmt = $conexao->prepare($sql);

        if ($stmt){
            $stmt->bind_param('s', $email);
            
            if(!$stmt->execute())
            {
                $mensagem = 'Erro ao logar'; //nao quero deixar a mensagem de erro publica
                $tipo_mensagem = 'erro';
            }else{
                $resultado = $stmt->get_result();
                $usuario = $resultado->fetch_assoc();

                if($usuario && password_verify($senha, $usuario['senha'])){
                    //futuramente eu faço um sistema de cookies mais bonitinho
                    //e seguro
                    header('index.php');
                }
                else{
                    $mensagem = 'Email ou senha inválidos';
                    $tipo_mensagem = 'erro';
                }
            }
        }
    }

?>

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