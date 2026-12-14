<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/domain.php';

processarHomologacoesExpiradas($conn);

$sql = "SELECT d.*,
               p.valor_total_transacao,
               p.status AS status_pedido,
               a.titulo AS titulo_anuncio,
               uc.nome_completo AS nome_comprador,
               uv.nome_completo AS nome_vendedor,
               um.nome_completo AS nome_moderador,
               c.status AS status_custodia,
               (SELECT COUNT(*) FROM evidencias_disputa e WHERE e.protocolo_disputa = d.protocolo_disputa) AS total_evidencias
        FROM disputas d
        INNER JOIN pedidos p ON p.id_pedido = d.id_pedido
        INNER JOIN anuncios a ON a.id_anuncio = p.id_anuncio
        INNER JOIN usuarios uc ON uc.id_usuario = p.id_comprador
        INNER JOIN usuarios uv ON uv.id_usuario = a.vendedor
        INNER JOIN contas_custodia c ON c.id_pedido = p.id_pedido
        LEFT JOIN usuarios um ON um.id_usuario = d.id_moderador
        ORDER BY d.data_abertura DESC";
$query = mysqli_query($conn, $sql);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hardplace - Disputas</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/header.php'; ?>
    <div class="container">
        <div class="page-header">
            <h1>Central de Disputas</h1>
            <a class="action btn-danger" href="addDisputa.php">+ Abrir Disputa</a>
        </div>

        <?php if (!$query || mysqli_num_rows($query) === 0): ?>
            <div class="empty-state">
                Nenhuma disputa aberta até o momento. Disputas podem ser abertas para pedidos entregues dentro da janela de 48h (RN03 / RN05).
            </div>
        <?php else: ?>
        <table>
            <tr>
                <th>Protocolo</th>
                <th>Pedido / Anúncio</th>
                <th>Comprador / Vendedor</th>
                <th>Motivo</th>
                <th>Evidências</th>
                <th>Moderador</th>
                <th>Status</th>
                <th>Veredito</th>
                <th>Custódia</th>
                <th>Ações</th>
            </tr>
            <?php while ($d = mysqli_fetch_assoc($query)) : ?>
            <tr>
                <td>
                    <strong><code><?= h($d['protocolo_disputa']) ?></code></strong><br>
                    <small class="muted"><?= formatDateTimeBr($d['data_abertura']) ?></small>
                </td>
                <td>
                    <a href="pedidoDetalhe.php?id=<?= (int)$d['id_pedido'] ?>">Pedido #<?= (int)$d['id_pedido'] ?></a><br>
                    <strong><?= h($d['titulo_anuncio']) ?></strong><br>
                    <small class="muted"><?= formatMoney($d['valor_total_transacao']) ?></small>
                </td>
                <td>
                    <strong>C:</strong> <?= h($d['nome_comprador']) ?><br>
                    <strong>V:</strong> <?= h($d['nome_vendedor']) ?>
                </td>
                <td><?= h($d['motivo']) ?></td>
                <td><strong><?= (int)$d['total_evidencias'] ?></strong> arquivo(s)</td>
                <td><?= $d['nome_moderador'] ? h($d['nome_moderador']) : '<span class="muted">Não atribuído</span>' ?></td>
                <td>
                    <span class="badge <?= statusBadgeClass($d['status']) ?>">
                        <?= h($d['status']) ?>
                    </span>
                </td>
                <td>
                    <span class="badge <?= statusBadgeClass($d['veredito']) ?>">
                        <?= h($d['veredito']) ?>
                    </span>
                </td>
                <td>
                    <span class="badge <?= statusBadgeClass($d['status_custodia']) ?>">
                        <?= h($d['status_custodia']) ?>
                    </span>
                </td>
                <td class="actions-cell">
                    <a href="disputaDetalhe.php?protocolo=<?= urlencode($d['protocolo_disputa']) ?>" class="action">
                        <?= $d['status'] === 'ENCERRADA' ? 'Ver Parecer' : 'Mediar / Dossiê' ?>
                    </a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
        <?php endif; ?>
    </div>
</body>
</html>
