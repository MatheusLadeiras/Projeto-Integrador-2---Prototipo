<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/domain.php';

$autoLiquidados = processarHomologacoesExpiradas($conn);

$sql = "SELECT p.*,
               a.titulo AS titulo_anuncio,
               a.codigo_anuncio,
               a.valor_liquido_vendedor,
               uc.nome_completo AS nome_comprador,
               uv.nome_completo AS nome_vendedor,
               c.status AS status_custodia,
               c.montante_retido,
               d.protocolo_disputa,
               d.status AS status_disputa
        FROM pedidos p
        INNER JOIN anuncios a ON a.id_anuncio = p.id_anuncio
        INNER JOIN usuarios uc ON uc.id_usuario = p.id_comprador
        INNER JOIN usuarios uv ON uv.id_usuario = a.vendedor
        INNER JOIN contas_custodia c ON c.id_pedido = p.id_pedido
        LEFT JOIN disputas d ON d.id_pedido = p.id_pedido
        ORDER BY p.id_pedido DESC";
$query = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hardplace - Pedidos e Custódia</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/header.php'; ?>
    <div class="container">
        <div class="page-header">
            <h1>Pedidos e Custódia</h1>
            <a class="action" href="index.php">Ver Anúncios</a>
        </div>

        <?php if ($autoLiquidados > 0): ?>
            <div class="info-box info-success">
                <strong>RN04 executada automaticamente:</strong>
                <?= $autoLiquidados ?> pedido(s) tiveram a janela de 48h encerrada sem disputa e a custódia foi liquidada ao vendedor.
            </div>
        <?php endif; ?>

        <?php if (!$query || mysqli_num_rows($query) === 0): ?>
            <div class="empty-state">
                Nenhum pedido realizado ainda. Escolha um anúncio ativo em <a href="index.php">Anúncios</a> e clique em <strong>Comprar</strong>.
            </div>
        <?php else: ?>
        <table>
            <tr>
                <th>Pedido</th>
                <th>Anúncio</th>
                <th>Comprador</th>
                <th>Vendedor</th>
                <th>Valor Total</th>
                <th>Status Pedido</th>
                <th>Custódia</th>
                <th>Limite 48h</th>
                <th>Disputa</th>
                <th>Ações</th>
            </tr>
            <?php while ($p = mysqli_fetch_assoc($query)) : ?>
            <tr>
                <td><strong>#<?= (int)$p['id_pedido'] ?></strong><br><small class="muted"><?= formatDateTimeBr($p['data_hora_criacao']) ?></small></td>
                <td>
                    <strong><?= h($p['titulo_anuncio']) ?></strong><br>
                    <small class="muted"><code><?= h($p['codigo_anuncio']) ?></code></small>
                </td>
                <td><?= h($p['nome_comprador']) ?></td>
                <td><?= h($p['nome_vendedor']) ?></td>
                <td><?= formatMoney($p['valor_total_transacao']) ?></td>
                <td>
                    <span class="badge <?= statusBadgeClass($p['status']) ?>">
                        <?= h($p['status']) ?>
                    </span>
                </td>
                <td>
                    <span class="badge <?= statusBadgeClass($p['status_custodia']) ?>">
                        <?= h($p['status_custodia']) ?>
                    </span>
                </td>
                <td><?= formatDateTimeBr($p['data_limite_homologacao']) ?></td>
                <td>
                    <?php if (!empty($p['protocolo_disputa'])): ?>
                        <a href="disputaDetalhe.php?protocolo=<?= urlencode($p['protocolo_disputa']) ?>">
                            <code><?= h($p['protocolo_disputa']) ?></code>
                        </a><br>
                        <span class="badge <?= statusBadgeClass($p['status_disputa']) ?>"><?= h($p['status_disputa']) ?></span>
                    <?php else: ?>
                        <span class="muted">—</span>
                    <?php endif; ?>
                </td>
                <td class="actions-cell">
                    <a href="pedidoDetalhe.php?id=<?= (int)$p['id_pedido'] ?>" class="action">Gerenciar</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
        <?php endif; ?>
    </div>
</body>
</html>
