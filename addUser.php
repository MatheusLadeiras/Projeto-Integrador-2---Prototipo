<?php
 include('header.php');
 ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hardplace - Cadastro</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="wrapper">
        <div class="form-wrapper">
            <h1>Cadastro</h1>
            <form method="POST" action="action.php">
                <input type="text" name="nome_completo" placeholder="Nome" required>
                <input type="text" name="cpf" placeholder="Cpf" maxlength="11" required>
                <input type="email" name="email" placeholder="Email" required>
                <input type="password" name="hash_senha" placeholder="Senha" required>
                <input type="number" name="saldo_disponivel" placeholder="Saldo" step="0.01" required>
                <input type="number" name="saldo_bloqueado" placeholder="Saldo Bloqueado" step="0.01" required>
                <input type="number" min="0" max="5" name="reputacao_vendas" placeholder="Reputação" step="0.1" required>
                <select id="role" name="role">
                    <option value="CLIENTE">Cliente</option>
                    <option value="ADMIN">Administrador</option>
                </select>
                <div class="btn-box">
                    <button type="submit" class="btn" name="addUser">Cadastrar</button>
                    <a href="index.php" class="btn">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>