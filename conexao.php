<?php
    $host = "127.0.0.1";
    $username = "root";
    $senha = "1986";
    $db = "ezfrota";

    $conexao = new mysqli($host, $username, $senha, $db);

    if ($conexao->connect_error){
        die("Falha na conexão: " . $conexao->connect_error);
    }
?>