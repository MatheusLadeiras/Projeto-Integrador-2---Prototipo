<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/domain.php';

$protocolo = trim((string)($_GET['protocolo'] ?? ''));

$stmt = mysqli_prepare(
    $conn,
    "SELECT d.*,
            p.valor_total_transacao,
            p.status AS status_pedido,
            p.data_limite_homologacao,
            a.titulo AS titulo_anuncio,
            a.codigo_anuncio,
            a.valor_liquido_vendedor,
            a.valor_taxa_plataforma,
            uc.nome_completo AS nome_comprador,
            uc.email AS email_comprador,
            uv.nome_completo AS nome_vendedor,
            uv.email AS email_vendedor,
            um.nome_completo AS nome_moderador,
            c.id_custodia_transacao,
            c.montante_retido,
            c.status AS status_custodia
     FROM disputas d
     INNER JOIN pedidos p ON p.id_pedido = d.id_pedido
     INNER JOIN anuncios a ON a.id_anuncio = p.id_anuncio
     INNER JOIN usuarios uc ON uc.id_usuario = p.id_comprador
     INNER JOIN usuarios uv ON uv.id_usuario = a.vendedor
     INNER JOIN contas_custodia c ON c.id_pedido = p.id_pedido
     LEFT JOIN usuarios um ON um.id_usuario = d.id_moderador
     WHERE d.protocolo_disputa = ?"
);
mysqli_stmt_bind_param($stmt, 's', $protocolo);
mysqli_stmt_execute($stmt);
$disputa = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

$evidencias = [];
$moderadores = [];
if ($disputa) {
    $evStmt = mysqli_prepare(
        $conn,
        "SELECT * FROM evidencias_disputa WHERE protocolo_disputa = ? ORDER BY data_upload ASC"
    );
    mysqli_stmt_bind_param($evStmt, 's', $protocolo);
    mysqli_stmt_execute($evStmt);
    $evRes = mysqli_stmt_get_result($evStmt);
    while ($row = mysqli_fetch_assoc($evRes)) {
        $evidencias[] = $row;
    }
    mysqli_stmt_close($evStmt);

    $modRes = mysqli_query(
        $conn,
        "SELECT id_usuario, nome_completo, email FROM usuarios WHERE role = 'ADMIN' ORDER BY nome_completo ASC"
    );
    if ($modRes) {
        while ($row = mysqli_fetch_assoc($modRes)) {
            $moderadores[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hardplace - Disputa <?= h($protocolo) ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/header.php'; ?>
    <div class="container">
        <div class="page-header">
            <h1>Dossiê da Disputa <code><?= h($protocolo) ?></code></h1>
            <a class="action btn-secondary" href="disputas.php">&larr; Voltar às Disputas</a>
        </div>

        <?php if (!$disputa): ?>
            <div class="info-box info-danger">Disputa não encontrada.</div>
        <?php else: ?>
            <div class="card-grid">
                <div class="card">
                    <h2>Dados do Litígio</h2>
                    <ul class="kv-list">
                        <li><span>Protocolo</span><strong><code><?= h($disputa['protocolo_disputa']) ?></code></strong></li>
                        <li><span>Status</span><span class="badge <?= statusBadgeClass($disputa['status']) ?>"><?= h($disputa['status']) ?></span></li>
                        <li><span>Veredito</span><span class="badge <?= statusBadgeClass($disputa['veredito']) ?>"><?= h($disputa['veredito']) ?></span></li>
                        <li><span>Motivo</span><strong><?= h($disputa['motivo']) ?></strong></li>
                        <li><span>Data de Abertura</span><span><?= formatDateTimeBr($disputa['data_abertura']) ?></span></li>
                        <li><span>Moderador</span><span><?= $disputa['nome_moderador'] ? h($disputa['nome_moderador']) : '<span class="muted">Ainda não atribuído</span>' ?></span></li>
                    </ul>
                    <div class="info-box" style="margin-top: 14px;">
                        <strong>Relatório do Comprador:</strong><br>
                        <?= nl2br(h($disputa['relatorio_comprador'])) ?>
                    </div>
                    <?php if ($disputa['status'] === 'ENCERRADA'): ?>
                        <div class="info-box <?= $disputa['veredito'] === 'FAVORAVEL_COMPRADOR' ? 'info-danger' : 'info-success' ?>">
                            <strong>Parecer Final (<?= h($disputa['veredito']) ?>):</strong><br>
                            <?= nl2br(h($disputa['justificativa_veredito'])) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <h2>Pedido e Custódia Vinculados</h2>
                    <ul class="kv-list">
                        <li><span>Pedido</span><a href="pedidoDetalhe.php?id=<?= (int)$disputa['id_pedido'] ?>"><strong>Pedido #<?= (int)$disputa['id_pedido'] ?></strong></a></li>
                        <li><span>Status Pedido</span><span class="badge <?= statusBadgeClass($disputa['status_pedido']) ?>"><?= h($disputa['status_pedido']) ?></span></li>
                        <li><span>Anúncio</span><strong><?= h($disputa['titulo_anuncio']) ?></strong></li>
                        <li><span>Comprador</span><span><?= h($disputa['nome_comprador']) ?> (<?= h($disputa['email_comprador']) ?>)</span></li>
                        <li><span>Vendedor</span><span><?= h($disputa['nome_vendedor']) ?> (<?= h($disputa['email_vendedor']) ?>)</span></li>
                        <li><span>Status Custódia</span><span class="badge <?= statusBadgeClass($disputa['status_custodia']) ?>"><?= h($disputa['status_custodia']) ?></span></li>
                        <li><span>Montante em Custódia</span><strong><?= formatMoney($disputa['montante_retido']) ?></strong></li>
                        <li><span>Líquido se favorável ao vendedor</span><span><?= formatMoney($disputa['valor_liquido_vendedor']) ?></span></li>
                    </ul>
                </div>
            </div>

            <div class="card" style="margin-top: 20px;">
                <h2>Evidências Anexadas (<?= count($evidencias) ?>)</h2>
                <?php if (empty($evidencias)): ?>
                    <p class="muted">Nenhuma evidência registrada.</p>
                <?php else: ?>
                    <table>
                        <tr>
                            <th>#</th>
                            <th>Arquivo</th>
                            <th>Tipo MIME</th>
                            <th>Hash SHA-256</th>
                            <th>Data de Upload</th>
                        </tr>
                        <?php $idx = 1; foreach ($evidencias as $ev): ?>
                        <tr>
                            <td><?= $idx++ ?></td>
                            <td>
                                <a href="<?= h($ev['url_armazenamento']) ?>" target="_blank" rel="noopener">
                                    <?= h(basename($ev['url_armazenamento'])) ?>
                                </a>
                            </td>
                            <td><code><?= h($ev['tipo_mime']) ?></code></td>
                            <td class="evidence-hash"><?= h($ev['hash_arquivo']) ?></td>
                            <td><?= formatDateTimeBr($ev['data_upload']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>

                <?php if ($disputa['status'] !== 'ENCERRADA'): ?>
                    <form method="POST" action="action.php" enctype="multipart/form-data" style="margin-top: 16px; max-width: 560px;">
                        <h3>Anexar Evidências Adicionais</h3>
                        <input type="hidden" name="protocolo_disputa" value="<?= h($disputa['protocolo_disputa']) ?>">
                        <input type="file" name="evidencias[]" multiple required
                               accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.mp4,.webm,.txt">
                        <button type="submit" name="anexarEvidencia" class="action">Enviar Evidência(s)</button>
                    </form>
                <?php endif; ?>
            </div>

            <?php if ($disputa['status'] !== 'ENCERRADA'): ?>
                <div class="card" style="margin-top: 20px;">
                    <h2>Mediação e Parecer do Moderador (ADMIN)</h2>

                    <?php if (empty($moderadores)): ?>
                        <div class="info-box info-warning">
                            Não há usuários com perfil <strong>ADMIN</strong> cadastrados para mediar esta disputa.
                            <a href="addUser.php">Cadastre um usuário Administrador</a> para emitir o parecer.
                        </div>
                    <?php else: ?>
                        <div class="card-grid" style="margin-top: 0;">
                            <form method="POST" action="action.php" class="card" style="background: #fff;">
                                <h3>1. Atualizar Etapa da Mediação</h3>
                                <input type="hidden" name="protocolo_disputa" value="<?= h($disputa['protocolo_disputa']) ?>">
                                <label class="field-label" for="mod_status">Moderador Responsável (ADMIN)</label>
                                <select id="mod_status" name="id_moderador" required>
                                    <?php foreach ($moderadores as $mod): ?>
                                        <option value="<?= (int)$mod['id_usuario'] ?>"
                                                <?= (int)$disputa['id_moderador'] === (int)$mod['id_usuario'] ? 'selected' : '' ?>>
                                            <?= h($mod['nome_completo']) ?> (<?= h($mod['email']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="action-bar">
                                    <button type="submit" name="atualizarStatusDisputa" value="EM_ANALISE" class="action">
                                        Colocar EM_ANALISE
                                    </button>
                                    <button type="submit" name="atualizarStatusDisputa" value="AGUARDANDO_PROVAS" class="action btn-warning">
                                        Solicitar AGUARDANDO_PROVAS
                                    </button>
                                </div>
                            </form>

                            <form method="POST" action="action.php" class="card" style="background: #fff;"
                                  onsubmit="return confirm('Emitir parecer final? Esta ação encerra a disputa e executa a movimentação financeira da custódia.')">
                                <h3>2. Emitir Parecer Final</h3>
                                <input type="hidden" name="protocolo_disputa" value="<?= h($disputa['protocolo_disputa']) ?>">
                                <label class="field-label" for="mod_parecer">Moderador Responsável (ADMIN)</label>
                                <select id="mod_parecer" name="id_moderador" required>
                                    <?php foreach ($moderadores as $mod): ?>
                                        <option value="<?= (int)$mod['id_usuario'] ?>"
                                                <?= (int)$disputa['id_moderador'] === (int)$mod['id_usuario'] ? 'selected' : '' ?>>
                                            <?= h($mod['nome_completo']) ?> (<?= h($mod['email']) ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <label class="field-label" for="veredito">Veredito</label>
                                <select id="veredito" name="veredito" required>
                                    <option value="FAVORAVEL_COMPRADOR">
                                        FAVORAVEL_COMPRADOR — Estornar <?= formatMoney($disputa['montante_retido']) ?> ao comprador (Pedido CANCELADO)
                                    </option>
                                    <option value="FAVORAVEL_VENDEDOR">
                                        FAVORAVEL_VENDEDOR — Liberar <?= formatMoney($disputa['valor_liquido_vendedor']) ?> ao vendedor (Pedido CONCLUIDO)
                                    </option>
                                </select>

                                <label class="field-label" for="justificativa">Justificativa Técnica do Parecer</label>
                                <textarea id="justificativa" name="justificativa" placeholder="Fundamente a decisão com base nas evidências analisadas..." required></textarea>

                                <button type="submit" name="emitirParecer" class="action btn-success">
                                    Emitir Parecer e Encerrar Disputa
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</body>
</html>
