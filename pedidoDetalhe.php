<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/domain.php';

$autoLiquidados = processarHomologacoesExpiradas($conn);

$idPedido = (int)($_GET['id'] ?? 0);

$stmt = mysqli_prepare(
    $conn,
    "SELECT p.*,
            a.codigo_anuncio,
            a.titulo AS titulo_anuncio,
            a.estado_item,
            a.aliquota_taxa_aplicada,
            a.valor_taxa_plataforma,
            a.valor_liquido_vendedor,
            m.fabricante,
            m.linha_modelo,
            m.categoria,
            uc.nome_completo AS nome_comprador,
            uc.email AS email_comprador,
            uv.nome_completo AS nome_vendedor,
            uv.email AS email_vendedor,
            c.id_custodia_transacao,
            c.montante_retido,
            c.status AS status_custodia,
            d.protocolo_disputa,
            d.status AS status_disputa,
            d.veredito AS veredito_disputa
     FROM pedidos p
     INNER JOIN anuncios a ON a.id_anuncio = p.id_anuncio
     INNER JOIN modeloshardware m ON m.id_parte = a.id_parte
     INNER JOIN usuarios uc ON uc.id_usuario = p.id_comprador
     INNER JOIN usuarios uv ON uv.id_usuario = a.vendedor
     INNER JOIN contas_custodia c ON c.id_pedido = p.id_pedido
     LEFT JOIN disputas d ON d.id_pedido = p.id_pedido
     WHERE p.id_pedido = ?"
);
mysqli_stmt_bind_param($stmt, 'i', $idPedido);
mysqli_stmt_execute($stmt);
$pedido = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

$envios = [];
if ($pedido) {
    $eStmt = mysqli_prepare(
        $conn,
        "SELECT * FROM envios WHERE id_pedido = ? ORDER BY id_envio DESC"
    );
    mysqli_stmt_bind_param($eStmt, 'i', $idPedido);
    mysqli_stmt_execute($eStmt);
    $eRes = mysqli_stmt_get_result($eStmt);
    while ($row = mysqli_fetch_assoc($eRes)) {
        $envios[] = $row;
    }
    mysqli_stmt_close($eStmt);
}

$dentroJanela48h = false;
if ($pedido && $pedido['status'] === 'ENTREGUE' && !empty($pedido['data_limite_homologacao'])) {
    $dentroJanela48h = time() <= strtotime($pedido['data_limite_homologacao']);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hardplace - Pedido #<?= $idPedido ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/header.php'; ?>
    <div class="container">
        <div class="page-header">
            <h1>Pedido #<?= $idPedido ?></h1>
            <a class="action btn-secondary" href="pedidos.php">&larr; Voltar aos Pedidos</a>
        </div>

        <?php if ($autoLiquidados > 0): ?>
            <div class="info-box info-success">
                <strong>RN04 executada automaticamente:</strong>
                A janela de homologação de 48h já havia expirado sem disputa, portanto a custódia foi liquidada ao vendedor.
            </div>
        <?php endif; ?>

        <?php if (!$pedido): ?>
            <div class="info-box info-danger">Pedido não encontrado.</div>
        <?php else: ?>
            <div class="card-grid">
                <div class="card">
                    <h2>Informações do Pedido</h2>
                    <ul class="kv-list">
                        <li><span>Status</span><span class="badge <?= statusBadgeClass($pedido['status']) ?>"><?= h($pedido['status']) ?></span></li>
                        <li><span>Criado em</span><span><?= formatDateTimeBr($pedido['data_hora_criacao']) ?></span></li>
                        <li><span>Anúncio</span><strong><?= h($pedido['titulo_anuncio']) ?></strong></li>
                        <li><span>Código Anúncio</span><code><?= h($pedido['codigo_anuncio']) ?></code></li>
                        <li><span>Hardware</span><span><?= h($pedido['fabricante']) ?> <?= h($pedido['linha_modelo']) ?> (<?= h($pedido['categoria']) ?>)</span></li>
                        <li><span>Estado</span><span><?= h($pedido['estado_item']) ?></span></li>
                        <li><span>Comprador</span><span><?= h($pedido['nome_comprador']) ?> (<?= h($pedido['email_comprador']) ?>)</span></li>
                        <li><span>Vendedor</span><span><?= h($pedido['nome_vendedor']) ?> (<?= h($pedido['email_vendedor']) ?>)</span></li>
                    </ul>
                </div>

                <div class="card">
                    <h2>Conta Custódia (RN02 / RN04)</h2>
                    <ul class="kv-list">
                        <li><span>ID Custódia</span><strong>#<?= (int)$pedido['id_custodia_transacao'] ?></strong></li>
                        <li><span>Status Custódia</span><span class="badge <?= statusBadgeClass($pedido['status_custodia']) ?>"><?= h($pedido['status_custodia']) ?></span></li>
                        <li><span>Montante Retido</span><strong><?= formatMoney($pedido['montante_retido']) ?></strong></li>
                        <li><span>Taxa Plataforma (<?= number_format((float)$pedido['aliquota_taxa_aplicada'], 2, ',', '.') ?>%)</span><span><?= formatMoney($pedido['valor_taxa_plataforma']) ?></span></li>
                        <li><span>Valor Líquido Vendedor</span><strong><?= formatMoney($pedido['valor_liquido_vendedor']) ?></strong></li>
                        <li><span>Limite Homologação (48h)</span><span><?= formatDateTimeBr($pedido['data_limite_homologacao']) ?></span></li>
                    </ul>

                    <?php if ($pedido['status'] === 'ENTREGUE'): ?>
                        <div class="info-box <?= $dentroJanela48h ? '' : 'info-warning' ?>">
                            <?php if ($dentroJanela48h): ?>
                                <strong>Janela de 48h ativa até <?= formatDateTimeBr($pedido['data_limite_homologacao']) ?>.</strong><br>
                                O comprador pode confirmar o recebimento (liberando o pagamento ao vendedor) ou abrir uma disputa com evidências.
                            <?php else: ?>
                                <strong>Prazo de 48h encerrado.</strong> O pedido está elegível para liquidação automática ao vendedor.
                            <?php endif; ?>
                        </div>
                        <div class="action-bar">
                            <form method="POST" action="action.php" onsubmit="return confirm('Confirmar recebimento do item e liberar a custódia ao vendedor?')">
                                <input type="hidden" name="id_pedido" value="<?= (int)$pedido['id_pedido'] ?>">
                                <button type="submit" name="confirmarRecebimento" class="action btn-success">
                                    Confirmar Recebimento (Liberar Custódia)
                                </button>
                            </form>
                            <?php if ($dentroJanela48h): ?>
                                <a href="addDisputa.php?id_pedido=<?= (int)$pedido['id_pedido'] ?>" class="action btn-danger">
                                    Abrir Disputa (RN03 / RN05)
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php elseif (!empty($pedido['protocolo_disputa'])): ?>
                        <div class="info-box <?= $pedido['status_disputa'] === 'ENCERRADA' ? '' : 'info-danger' ?>">
                            <strong>Disputa Vinculada:</strong>
                            <code><?= h($pedido['protocolo_disputa']) ?></code> —
                            Status: <strong><?= h($pedido['status_disputa']) ?></strong> |
                            Veredito: <strong><?= h($pedido['veredito_disputa']) ?></strong>
                        </div>
                        <div class="action-bar">
                            <a href="disputaDetalhe.php?protocolo=<?= urlencode($pedido['protocolo_disputa']) ?>" class="action">
                                Acessar Dossiê da Disputa
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card" style="margin-top: 20px;">
                <h2>Logística e Envio</h2>

                <?php if (!empty($envios)): ?>
                    <table>
                        <tr>
                            <th>Código de Rastreamento</th>
                            <th>Transportadora</th>
                            <th>Data de Despacho</th>
                            <th>Data de Entrega Efetiva</th>
                        </tr>
                        <?php foreach ($envios as $env): ?>
                        <tr>
                            <td><code><?= h($env['codigo_rastreamento']) ?></code></td>
                            <td><?= h($env['transportadora']) ?></td>
                            <td><?= formatDateTimeBr($env['data_despacho']) ?></td>
                            <td><?= formatDateTimeBr($env['data_entrega_efetiva']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                <?php else: ?>
                    <p class="muted">Nenhum despacho registrado ainda.</p>
                <?php endif; ?>

                <?php if ($pedido['status'] === 'AGUARDANDO_ENVIO'): ?>
                    <form method="POST" action="action.php" style="margin-top: 16px; max-width: 520px;">
                        <h3>Registrar Despacho Postal</h3>
                        <input type="hidden" name="id_pedido" value="<?= (int)$pedido['id_pedido'] ?>">
                        <label class="field-label" for="codigo_rastreamento">Código de Rastreamento</label>
                        <input id="codigo_rastreamento" type="text" name="codigo_rastreamento" placeholder="Ex.: BR123456789BR" required>
                        <label class="field-label" for="transportadora">Transportadora</label>
                        <input id="transportadora" type="text" name="transportadora" placeholder="Ex.: Correios SEDEX / Jadlog" required>
                        <button type="submit" name="registrarDespacho" class="action">Confirmar Despacho</button>
                    </form>
                <?php elseif ($pedido['status'] === 'ENVIADO'): ?>
                    <form method="POST" action="action.php" style="margin-top: 16px; max-width: 520px;">
                        <h3>Registrar Entrega Efetiva</h3>
                        <input type="hidden" name="id_pedido" value="<?= (int)$pedido['id_pedido'] ?>">
                        <label class="field-label" for="data_entrega_efetiva">Data/Hora da Entrega (inicia janela de 48h)</label>
                        <input id="data_entrega_efetiva" type="datetime-local" name="data_entrega_efetiva" value="<?= date('Y-m-d\TH:i') ?>" required>
                        <p class="muted" style="margin-bottom: 10px;">
                            Dica de teste: você pode informar uma data anterior a 48h atrás para demonstrar o bloqueio de disputa (RN03) e a liquidação automática (RN04).
                        </p>
                        <button type="submit" name="registrarEntrega" class="action btn-success">Registrar Entrega</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
