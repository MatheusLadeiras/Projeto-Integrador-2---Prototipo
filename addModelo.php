<?php
 include('header.php');
 include "config.php";
 $query = mysqli_query($conn, "SELECT * FROM modeloshardware");
 $query2 = mysqli_query($conn, "SELECT * FROM categorias");
 ?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hardplace - Cadastro de modelo</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="wrapper">
        <div class="form-wrapper">
            <h1>Cadastro de modelo</h1>
            <form method="POST" action="action.php">
                <input type="text" name="fabricante" placeholder="Fabricante" required>
                <input type="text" name="linha_modelo" placeholder="Linha do modelo" required>
                <input type="text" name="especificacao_tecnica" placeholder="Especificacao tecnica" required>
                <input type="number" step=0.01 name="preco_mediano_historico" placeholder="Preco mediano historico" required>
                <select id="role" name="categoria" required>
                    <?php while ($categorias = mysqli_fetch_assoc($query2)) : ?>
                    <option value="<?= $categorias['nome'] ?>"><?= $categorias['nome'] ?></option>
                    <?php endwhile; ?>
                </select>
                <!-- <input type="text" name="categoria" placeholder="Categoria" required> -->
                <div class="btn-box">
                    <button type="submit" class="btn" name="addModelo">Criar modelo</button>
                    <a href="addAnuncio.php" class="btn">Cancelar</a>
                </div>
            </form>

            <table>
                <tr>
                    <th>Índice</th>
                    <th>Fabricante</th>
                    <th>Linha modelo</th>
                    <th>Especificacao tecnica</th>
                    <th>Preco_mediano_historico</th>
                    <th>Categoria</th>
                </tr>
                <?php
                $no = 1;
                while ($modeloshardware = mysqli_fetch_assoc($query)) : ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= $modeloshardware['fabricante'] ?></td>
                    <td><?= $modeloshardware['linha_modelo'] ?></td>
                    <td><?= $modeloshardware['especificacao_tecnica'] ?></td>
                    <td><?= $modeloshardware['preco_mediano_historico'] ?></td>
                    <td><?= $modeloshardware['categoria'] ?></td>
                </tr>
                <?php endwhile; ?>
            </table>
        </div>
    </div>
</body>
</html>