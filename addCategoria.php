<?php
 include('header.php');
 include "config.php";
 $query = mysqli_query($conn, "SELECT * FROM categorias");
 ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hardplace - Cadastro de anúncio</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="wrapper">
        <div class="form-wrapper">
            <h1>Cadastro de categoria</h1>
            <form method="POST" action="action.php">
                <input type="text" name="nome" placeholder="Nome" required>
                <textarea name="descricao" placeholder="Descricao" required></textarea>
                <div class="btn-box">
                    <button type="submit" class="btn" name="addCategoria">Criar categoria</button>
                    <a href="addAnuncio.php" class="btn">Cancelar</a>
                </div>
            </form>

            <table>
                <tr>
                    <th>Índice</th>
                    <th>Nome</th>
                    <th>descricao</th>
                </tr>
                <?php
                $no = 1;
                while ($categorias = mysqli_fetch_assoc($query)) : ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= $categorias['nome'] ?></td>
                    <td><?= $categorias['descricao'] ?></td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>
</body>
</html>