<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/domain.php';

$idAnuncio = (int)($_GET['id'] ?? 0);

$stmt = mysqli_prepare(
    $conn,
    "SELECT a.*,
            u.nome_completo AS nome_vendedor,
            u.reputacao_vendas,
            m.fabricante,
            m.linha_modelo,
            m.especificacao_tecnica,
            m.categoria
     FROM anuncios a
     INNER JOIN usuarios u ON u.id_usuario = a.vendedor
     INNER JOIN modeloshardware m ON m.id_parte = a.id_parte
     WHERE a.id_anuncio = ?"
);
mysqli_stmt_bind_param($stmt, 'i', $idAnuncio);
mysqli_stmt_execute($stmt);
$anuncio = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

$compradores = [];
if ($anuncio) {
    $vendedorId = (int)$anuncio['vendedor'];
    $cStmt = mysqli_prepare(
        $conn,
        "SELECT id_usuario, nome_completo, email, saldo_disponivel, role
         FROM usuarios
         WHERE id_usuario != ?
         ORDER BY nome_completo ASC"
    );
    mysqli_stmt_bind_param($cStmt, 'i', $vendedorId);
    mysqli_stmt_execute($cStmt);
    $res = mysqli_stmt_get_result($cStmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $compradores[] = $row;
    }
    mysqli_stmt_close($cStmt);
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hardplace - Comprar Anúncio</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/header.php'; ?>
    <div class="wrapper">
        <div class="form-wrapper">
            <h1>Finalizar Compra</h1>

            <?php if (!$anuncio): ?>
                <div class="info-box info-danger">Anúncio não encontrado.</div>
                <div class="btn-box"><a href="index.php">Voltar aos Anúncios</a></div>
            <?php elseif ($anuncio['status'] !== 'ATIVO'): ?>
                <div class="info-box info-warning">
                    Este anúncio não está disponível para compra (status atual: <strong><?= h($anuncio['status']) ?></strong>).
                </div>
                <div class="btn-box"><a href="index.php">Voltar aos Anúncios</a></div>
            <?php else: ?>
                <div class="card">
                    <h3>Resumo do Item</h3>
                    <ul class="kv-list">
                        <li><span>Código</span><strong><code><?= h($anuncio['codigo_anuncio']) ?></code></strong></li>
                        <li><span>Anúncio</span><strong><?= h($anuncio['titulo']) ?></strong></li>
                        <li><span>Hardware</span><span><?= h($anuncio['fabricante']) ?> <?= h($anuncio['linha_modelo']) ?> (<?= h($anuncio['categoria']) ?>)</span></li>
                        <li><span>Especificação</span><span><?= h($anuncio['especificacao_tecnica']) ?></span></li>
                        <li><span>Estado</span><span><?= h($anuncio['estado_item']) ?></span></li>
                        <li><span>Vendedor</span><span><?= h($anuncio['nome_vendedor']) ?> (Reputação: <?= number_format((float)$anuncio['reputacao_vendas'], 1, ',', '.') ?>)</span></li>
                        <li><span>Preço Total</span><strong><?= formatMoney($anuncio['preco_venda']) ?></strong></li>
                        <li><span>Taxa Plataforma (<?= number_format((float)$anuncio['aliquota_taxa_aplicada'], 2, ',', '.') ?>%)</span><span><?= formatMoney($anuncio['valor_taxa_plataforma']) ?></span></li>
                        <li><span>Líquido ao Vendedor</span><span><?= formatMoney($anuncio['valor_liquido_vendedor']) ?></span></li>
                    </ul>
                </div>

                <div class="info-box">
                    <strong>Proteção de Custódia (RN02 / RN04):</strong>
                    Ao confirmar a compra, o valor de <strong><?= formatMoney($anuncio['preco_venda']) ?></strong> será bloqueado
                    no saldo do comprador e retido em <code>ContaCustodia</code> até a confirmação de recebimento ou o decurso de 48h pós-entrega.
                </div>

                <?php if (empty($compradores)): ?>
                    <div class="info-box info-warning">
                        Não há outros usuários cadastrados além do vendedor. <a href="addUser.php">Cadastre um comprador</a> primeiro.
                    </div>
                    <div class="btn-box"><a href="index.php">Voltar</a></div>
                <?php else: ?>
                    <form method="POST" action="action.php">
                        <input type="hidden" name="id_anuncio" value="<?= (int)$anuncio['id_anuncio'] ?>">
                        <label class="field-label" for="id_comprador">Selecione o Comprador</label>
                        <select id="id_comprador" name="id_comprador" required>
                            <?php foreach ($compradores as $comp): ?>
                                <?php $suficiente = (float)$comp['saldo_disponivel'] >= (float)$anuncio['preco_venda']; ?>
                                <option value="<?= (int)$comp['id_usuario'] ?>">
                                    <?= h($comp['nome_completo']) ?> — Saldo: <?= formatMoney($comp['saldo_disponivel']) ?>
                                    <?= $suficiente ? ' (Saldo suficiente)' : ' (Saldo insuficiente)' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="muted">
                            Precisa adicionar saldo a um usuário? Use o botão <strong>+ Creditar</strong> em <a href="users.php">Usuários</a>.
                        </p>
                        <div class="btn-box">
                            <button type="submit" name="comprarAnuncio">Confirmar Compra</button>
                            <a href="index.php">Cancelar</a>
                        </div>
                    </form>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
