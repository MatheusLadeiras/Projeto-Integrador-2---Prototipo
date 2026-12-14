<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/domain.php';

processarHomologacoesExpiradas($conn);

$sql = "SELECT a.*,
               u.nome_completo AS nome_vendedor,
               m.fabricante,
               m.linha_modelo,
               m.especificacao_tecnica,
               m.categoria,
               p.id_pedido,
               p.status AS status_pedido
        FROM anuncios a
        INNER JOIN usuarios u ON u.id_usuario = a.vendedor
        INNER JOIN modeloshardware m ON m.id_parte = a.id_parte
        LEFT JOIN pedidos p ON p.id_anuncio = a.id_anuncio
        ORDER BY a.id_anuncio DESC";
$query = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hardplace - Anúncios</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/header.php'; ?>
    <div class="container">
        <div class="page-header">
            <h1>Anúncios</h1>
            <a class="action" href="addAnuncio.php">+ Anuncie Conosco!</a>
        </div>

        <?php if (!$query || mysqli_num_rows($query) === 0): ?>
            <div class="empty-state">
                Nenhum anúncio cadastrado ainda. Cadastre um usuário, uma categoria/modelo e crie o primeiro anúncio.
            </div>
        <?php else: ?>
        <table>
            <tr>
                <th>#</th>
                <th>Código</th>
                <th>Vendedor</th>
                <th>Anúncio / Modelo</th>
                <th>Preço Venda</th>
                <th>Taxa (RN01)</th>
                <th>Líquido Vendedor</th>
                <th>Estado</th>
                <th>Status</th>
                <th>Ações</th>
            </tr>
            <?php
            $no = 1;
            while ($anuncio = mysqli_fetch_assoc($query)) : ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><code><?= h($anuncio['codigo_anuncio']) ?></code></td>
                <td><?= h($anuncio['nome_vendedor']) ?></td>
                <td>
                    <strong><?= h($anuncio['titulo']) ?></strong><br>
                    <small class="muted">
                        <?= h($anuncio['fabricante']) ?> <?= h($anuncio['linha_modelo']) ?>
                        (<?= h($anuncio['categoria']) ?>)
                    </small>
                </td>
                <td><?= formatMoney($anuncio['preco_venda']) ?></td>
                <td>
                    <?= number_format((float)$anuncio['aliquota_taxa_aplicada'], 2, ',', '.') ?>%<br>
                    <small class="muted"><?= formatMoney($anuncio['valor_taxa_plataforma']) ?></small>
                </td>
                <td><?= formatMoney($anuncio['valor_liquido_vendedor']) ?></td>
                <td><?= h($anuncio['estado_item']) ?></td>
                <td>
                    <span class="badge <?= statusBadgeClass($anuncio['status']) ?>">
                        <?= h($anuncio['status']) ?>
                    </span>
                </td>
                <td class="actions-cell">
                    <?php if ($anuncio['status'] === 'ATIVO'): ?>
                        <a href="comprar.php?id=<?= (int)$anuncio['id_anuncio'] ?>" class="action btn-success">Comprar</a>
                    <?php endif; ?>

                    <?php if (!empty($anuncio['id_pedido'])): ?>
                        <a href="pedidoDetalhe.php?id=<?= (int)$anuncio['id_pedido'] ?>" class="action">
                            Pedido #<?= (int)$anuncio['id_pedido'] ?>
                        </a>
                    <?php else: ?>
                        <a href="action.php?deleteAnuncio=<?= (int)$anuncio['id_anuncio'] ?>"
                           class="action btn-delete"
                           onclick="return confirm('Tem certeza que deseja deletar este anúncio?')">Deletar</a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
        <?php endif; ?>
    </div>
</body>
</html>
