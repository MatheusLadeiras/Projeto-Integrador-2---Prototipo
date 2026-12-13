<!-- Hardplace - Your place for hardware -->
 <?php
 include('header.php');
 include "config.php";
 $query = mysqli_query($conn, "SELECT * FROM usuarios");
 $query2 = mysqli_query($conn, "SELECT * FROM anuncios");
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
                <!-- Pensar em mudar pra tirar todos os valores que não o preço venda, mas já que é pra administrador ver, talvez seja bom -->
                <th>Índice</th>
                <th>Vendedor </th>
                <th>titulo</th>
                <th>preco_venda</th>
                <th>aliquota_taxa_aplicada</th>
                <th>valor_taxa_plataforma</th>
                <th>valor_liquido_vendedor</th>
                <th>estado_item</th>
                <th>status</th>
                <th>Ações</th>
            </tr>
            <?php
            $no = 1;
            while ($anuncios = mysqli_fetch_assoc($query2)) : ?>
            <tr>
                <td><?= $no++ ?></td>
                <td>
                    <?php $usuarios = mysqli_fetch_assoc($query) ?>
                    <label><?= $usuarios['nome_completo'] ?></label>
                    <?php ?>
                </td> 
                <td><?= $anuncios['titulo'] ?></td>
                <td><?= $anuncios['preco_venda'] ?></td>
                <td><?= $anuncios['aliquota_taxa_aplicada'] ?></td>
                <td><?= $anuncios['valor_taxa_plataforma'] ?></td>
                <td><?= $anuncios['valor_liquido_vendedor'] ?></td>
                <td><?= $anuncios['estado_item'] ?></td>
                <td><?= $anuncios['status'] ?></td>
                <td>
                    <a href="" class="action">Comprar</a>
                    <a class="action" href="editUser.php?id=<?= $usuarios['id_usuario']?>">Edit</a>
                    <a class="action" href="addDisputa.php">Disputar</a>
                    <a href="" class="action btn-delete"
                    onclick="return confirm('Tem certeza que deseja deletar esse Anúncio?')">Delete</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
    </div>
</body>
</html>