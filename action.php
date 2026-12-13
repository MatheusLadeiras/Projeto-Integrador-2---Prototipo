<?php

include "config.php";


/* Usuários */
if(isset($_POST['addUser'])) {
    $cpf = $_POST['cpf'];
    $email = $_POST['email'];
    $nome_completo = $_POST['nome_completo'];
    $hash_senha = $_POST['hash_senha'];
    $saldo_disponivel = $_POST['saldo_disponivel'];
    $saldo_bloqueado = $_POST['saldo_bloqueado'];
    $reputacao_vendas = $_POST['reputacao_vendas'];
    $role = $_POST['role'];

    mysqli_query($conn, "INSERT INTO usuarios 
    (cpf, email, nome_completo, hash_senha, saldo_disponivel, saldo_bloqueado, reputacao_vendas, role)
    VALUES ('$cpf', '$email', '$nome_completo', '$hash_senha', '$saldo_disponivel', '$saldo_bloqueado', '$reputacao_vendas', '$role')");
    header("Location: index.php");
    exit;
}

if(isset($_POST['updateUser'])) {
    $id_usuario = $_GET['id'];
    $cpf = $_POST['cpf'];
    $email = $_POST['email'];
    $nome_completo = $_POST['nome_completo'];
    $hash_senha = $_POST['hash_senha'];
    $saldo_disponivel = $_POST['saldo_disponivel'];
    $saldo_bloqueado = $_POST['saldo_bloqueado'];
    $reputacao_vendas = $_POST['reputacao_vendas'];
    $role = $_POST['role'];

    mysqli_query($conn, "UPDATE usuarios 
    SET cpf='$cpf', email='$email', nome_completo='$nome_completo', hash_senha='$hash_senha', saldo_disponivel='$saldo_disponivel', 
    saldo_bloqueado='$saldo_bloqueado', reputacao_vendas='$reputacao_vendas', role='$role'
    WHERE id_usuario=$id_usuario");
    header("Location: index.php");
    exit;
}

if(isset($_GET['id'])) {
    $id_usuario = $_GET['id'];

    mysqli_query($conn, "DELETE FROM usuarios WHERE id_usuario=$id_usuario");
    header("Location: index.php");
    exit;
}

/* Anúncios */
if(isset($_POST['addAnuncio'])) {
    $codigo_anuncio = ($_POST['titulo']);
    $vendedor = $_POST['vendedor'];
    $titulo = $_POST['titulo'];
    $preco_venda = $_POST['preco_venda'];
    $aliquota_taxa_aplicada = $_POST['aliquota_taxa_aplicada'];
    $valor_taxa_plataforma = $_POST['valor_taxa_plataforma'];
    $valor_liquido_vendedor = $_POST['valor_liquido_vendedor'];
    $estado_item = $_POST['estado_item'];
    $status = $_POST['status'];
    $id_parte = $_POST['id_parte'];

    mysqli_query($conn, "INSERT INTO anuncios 
    (codigo_anuncio, vendedor, titulo, preco_venda, aliquota_taxa_aplicada, valor_taxa_plataforma, valor_liquido_vendedor, estado_item, status, id_parte)
    VALUES ('$codigo_anuncio', '$vendedor', '$titulo', '$preco_venda', '$aliquota_taxa_aplicada', '$valor_taxa_plataforma', '$valor_liquido_vendedor', '$estado_item', '$status', '$id_parte')");
    header("Location: index.php");
    exit;
}

/* Categorias */
if(isset($_POST['addCategoria'])) {
    $slug_categoria = $_POST['nome'];
    $nome = $_POST['nome'];
    $descricao = $_POST['descricao'];

    mysqli_query($conn, "INSERT INTO categorias (slug_categoria, nome, descricao) VALUES ('$nome', '$nome', '$descricao')");
    header("Location: addAnuncio.php");
    exit;
}


/* Modelos hardware */
if(isset($_POST['addModelo'])) {
    $fabricante = $_POST['fabricante'];
    $linha_modelo = $_POST['linha_modelo'];
    $especificacao_tecnica = $_POST['especificacao_tecnica'];
    $preco_mediano_historico = $_POST['preco_mediano_historico'];
    $categoria = $_POST['categoria'];


    mysqli_query($conn, "INSERT INTO modeloshardware (fabricante, linha_modelo, especificacao_tecnica, preco_mediano_historico, categoria) VALUES ('$fabricante', '$linha_modelo', '$especificacao_tecnica', '$preco_mediano_historico', '$categoria')");
    header("Location: addAnuncio.php");
    exit;
}
