<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/domain.php';

processarHomologacoesExpiradas($conn);

$selectedPedido = (int)($_GET['id_pedido'] ?? 0);

$sql = "SELECT p.id_pedido,
               p.valor_total_transacao,
               p.data_limite_homologacao,
               a.titulo AS titulo_anuncio,
               uc.nome_completo AS nome_comprador,
               uv.nome_completo AS nome_vendedor
        FROM pedidos p
        INNER JOIN anuncios a ON a.id_anuncio = p.id_anuncio
        INNER JOIN usuarios uc ON uc.id_usuario = p.id_comprador
        INNER JOIN usuarios uv ON uv.id_usuario = a.vendedor
        LEFT JOIN disputas d ON d.id_pedido = p.id_pedido
        WHERE p.status = 'ENTREGUE'
          AND p.data_limite_homologacao IS NOT NULL
          AND p.data_limite_homologacao >= NOW()
          AND d.protocolo_disputa IS NULL
        ORDER BY p.id_pedido DESC";
$res = mysqli_query($conn, $sql);

$pedidosElegiveis = [];
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $pedidosElegiveis[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hardplace - Abrir Disputa</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/header.php'; ?>
    <div class="wrapper">
        <div class="form-wrapper">
            <h1>Abrir Disputa</h1>

            <div class="info-box info-warning">
                <strong>Regras de Abertura (RN03 / RN05):</strong>
                <ul style="margin-left: 18px; margin-top: 6px;">
                    <li>A disputa só pode ser aberta para pedidos com status <strong>ENTREGUE</strong> dentro do prazo de <strong>48h pós-entrega</strong> (RN03).</li>
                    <li>É obrigatório anexar <strong>ao menos 1 evidência</strong> (foto, vídeo, PDF ou log) na abertura (RN05).</li>
                    <li>A abertura congela imediatamente a <code>ContaCustodia</code> (<code>CONGELADA_DISPUTA</code>) até o parecer do moderador.</li>
                </ul>
            </div>

            <?php if (empty($pedidosElegiveis)): ?>
                <div class="empty-state">
                    Não há pedidos elegíveis para abertura de disputa no momento (é necessário um pedido <strong>ENTREGUE</strong> dentro da janela de 48h e sem disputa ativa).
                </div>
                <div class="btn-box">
                    <a href="pedidos.php">Ir para Pedidos</a>
                    <a href="disputas.php">Ver Disputas</a>
                </div>
            <?php else: ?>
                <form method="POST" action="action.php" enctype="multipart/form-data">
                    <label class="field-label" for="id_pedido">Pedido em Litígio</label>
                    <select id="id_pedido" name="id_pedido" required>
                        <?php foreach ($pedidosElegiveis as $p): ?>
                            <option value="<?= (int)$p['id_pedido'] ?>"
                                    <?= $selectedPedido === (int)$p['id_pedido'] ? 'selected' : '' ?>>
                                Pedido #<?= (int)$p['id_pedido'] ?> — <?= h($p['titulo_anuncio']) ?>
                                (Comprador: <?= h($p['nome_comprador']) ?> | <?= formatMoney($p['valor_total_transacao']) ?> | Limite: <?= formatDateTimeBr($p['data_limite_homologacao']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label class="field-label" for="motivo">Motivo da Disputa</label>
                    <select id="motivo" name="motivo" required>
                        <option value="DEFEITO_FUNCIONAL">DEFEITO_FUNCIONAL — Produto com defeito funcional</option>
                        <option value="DANO_TRANSPORTE">DANO_TRANSPORTE — Dano ocorrido no transporte</option>
                        <option value="ITEM_DIVERGENTE">ITEM_DIVERGENTE — Item divergente do anunciado</option>
                    </select>

                    <label class="field-label" for="relatorio_comprador">Relatório do Comprador</label>
                    <textarea id="relatorio_comprador" name="relatorio_comprador" placeholder="Descreva detalhadamente o problema encontrado no hardware recebido..." required></textarea>

                    <label class="field-label" for="evidencias">Evidências Obrigatórias (RN05 — mínimo 1 arquivo, até 10 MB cada)</label>
                    <input id="evidencias" type="file" name="evidencias[]" multiple required
                           accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.mp4,.webm,.txt">
                    <p class="muted">Formatos aceitos: JPG, PNG, WEBP, GIF, PDF, MP4, WEBM, TXT. O sistema gera automaticamente o hash SHA-256 de integridade.</p>

                    <div class="btn-box">
                        <button type="submit" name="abrirDisputa">Abrir Disputa e Congelar Custódia</button>
                        <a href="disputas.php">Cancelar</a>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
