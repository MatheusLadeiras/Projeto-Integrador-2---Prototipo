<?php
 include('header.php');
 include "config.php";
 $query = mysqli_query($conn, "SELECT * FROM modeloshardware");
 $query2 = mysqli_query($conn, "SELECT * FROM usuarios");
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
            <h1>Cadastro de anúncio</h1>
            <h1 class="inline">
                <label>Adicionar nova </label> 
                <a  href="addCategoria.php">Categoria</a>
                <label> ou </label> 
                <a  href="addModelo.php">Modelo</a>
                <label>?</label> 
            </h1>
            <form method="POST" action="action.php">
                <select id="role" name="vendedor" required>
                    <?php while ($usuarios = mysqli_fetch_assoc($query2)) : ?>
                        <option value="<?= $usuarios['id_usuario'] ?>"><?= $usuarios['nome_completo'] ?></option>
                    <?php endwhile; ?>
                </select>
                <input type="text" name="titulo" placeholder="Titulo" required>
                <input type="number" name="preco_venda" placeholder="Preco venda" step="0.01" required>
                <input type="number" name="aliquota_taxa_aplicada" placeholder="Aliquota taxa aplicada" step="0.01" required>
                <input type="number" name="valor_taxa_plataforma" placeholder="Valor taxa plataforma" step="0.01" required>
                <input type="number" name="valor_liquido_vendedor" placeholder="Valor liquido vendedor" step="0.01" required>
                <select id="role" name="estado_item" required>
                    <option value="NOVO">Produto novo</option>
                    <option value="USADO_EXCELENTE">Produto usado excelente</option>
                    <option value="USADO_BOM'">Produto usado bom</option>
                    <option value="USADO_DEFEITO">Produto usado e com defeito</option>
                </select>
                <select id="role" name="status" required>
                    <option value="RASCUNHO">Rascunho</option>
                    <option value="ATIVO">Ativo</option>
                    <option value="PAUSADO">Pausado</option>
                    <option value="VENDIDO">Vendido</option>
                </select>
                <select id="role" name="id_parte" required>
                    <?php while ($modeloshardware = mysqli_fetch_assoc($query)) : ?>
                        <option value="<?= $modeloshardware['id_parte'] ?>"><?= $modeloshardware['especificacao_tecnica'] ?> da categoria <?= $modeloshardware['categoria'] ?></option>
                    <?php endwhile; ?>
                </select>
                <div class="btn-box">
                    <button type="submit" class="btn" name="addAnuncio">Anunciar</button>
                    <a href="index.php" class="btn">Cancelar</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>