 <?php
  include('header.php');
 include "config.php";
 $id = $_GET['id'];
 $query = mysqli_query($conn, "SELECT * FROM usuarios where id_usuario=$id");
 $usuario = mysqli_fetch_assoc($query);
 ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hardplace - Editar Usuário</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="wrapper">
        <div class="form-wrapper">
            <h1>Editar usuário</h1>
            <form method="POST" action="action.php?id=<?= $id ?>">
                <input type="text" name="nome_completo" placeholder="Nome" value="<?= $usuario['nome_completo'] ?>" required>
                <input type="text" name="cpf" placeholder="Cpf" maxlength="11" value="<?= $usuario['cpf'] ?>" required>
                <input type="email" name="email" placeholder="Email" value="<?= $usuario['email'] ?>" required>
                <input type="password" name="hash_senha" placeholder="Senha" value="<?= $usuario['hash_senha'] ?>" required>
                <input type="number" name="saldo_disponivel" placeholder="Saldo" step="0.01" value="<?= $usuario['saldo_disponivel'] ?>" required>
                <input type="number" name="saldo_bloqueado" placeholder="Saldo Bloqueado" step="0.01" value="<?= $usuario['saldo_bloqueado'] ?>" required>
                <input type="number" min="0" max="5" name="reputacao_vendas" placeholder="Reputação" step="0.1" value="<?= $usuario['reputacao_vendas'] ?>" required>
                <select id="role" name="role">
                    <option value="ADMIN" <?= $usuario['role'] === 'ADMIN' ? 'selected' : '' ?>>Administrador</option>
                    <option value="CLIENTE" <?= $usuario['role'] === 'CLIENTE' ? 'selected' : '' ?>>Cliente</option>
                </select>
                <div class="btn-box">
                    <button type="submit" class="btn" name="updateUser">Editar</button>
                    <a href="index.php" class="btn">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>