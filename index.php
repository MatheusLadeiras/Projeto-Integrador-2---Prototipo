<!-- Hardplace - Your place for hardware -->
 <?php
 include('header.php');
 include "config.php";
 $query = mysqli_query($conn, "SELECT * FROM usuarios");

 ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hardplace - Homepage</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <h1 class="header">
            <label>Anúncios</label> 
            <a class="action" href="addAnuncio.php">Anuncie Conosco!</a> 
        </h1>
        
    
        <table>
            <tr>
                <th>Índice</th>
                <th>CPF</th>
                <th>email</th>
                <th>nome_completo</th>
                <th>hash_senha</th>
                <th>saldo_disponivel</th>
                <th>saldo_bloqueado</th>
                <th>reputacao_vendas</th>
                <th>role</th>
                <th>Ações</th>
            </tr>
            <?php
            $no = 1;
            while ($usuarios = mysqli_fetch_assoc($query)) : ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= $usuarios['cpf'] ?></td>
                <td><?= $usuarios['email'] ?></td>
                <td><?= $usuarios['nome_completo'] ?></td>
                <td><?= $usuarios['hash_senha'] ?></td>
                <td><?= $usuarios['saldo_disponivel'] ?></td>
                <td><?= $usuarios['saldo_bloqueado'] ?></td>
                <td><?= $usuarios['reputacao_vendas'] ?></td>
                <td><?= $usuarios['role'] ?></td>
                <td>
                    <a class="action" href="editUser.php?id=<?= $usuarios['id_usuario']?>">Edit</a>
                    <a class="action" href="addDisputa.php">Disputar</a>
                    <a href="action.php?id=<?= $usuarios['id_usuario']?>" class="action btn-delete"
                    onclick="return confirm('Tem certeza que deseja deletar esse usuário?')">Delete</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</body>
</html>