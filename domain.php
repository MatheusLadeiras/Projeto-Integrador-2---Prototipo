<?php

/**
 * Camada de regras de negócio do Hardplace (baseada em UpdatedClassDiagram(1).txt).
 * Implementa métodos transacionais para Usuario, ModeloHardware, Anuncio, Pedido,
 * ContaCustodia, Envio, Disputa e EvidenciaDisputa, incluindo RN01 a RN05.
 */

function h($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function formatMoney($value): string
{
    return 'R$ ' . number_format((float)$value, 2, ',', '.');
}

function formatDateTimeBr(?string $value): string
{
    if (!$value) {
        return '-';
    }
    $ts = strtotime($value);
    return $ts ? date('d/m/Y H:i', $ts) : $value;
}

function setFlash(string $type, string $message): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['flash'] = [
            'type' => $type,
            'message' => $message,
        ];
    }
}

function consumeFlash(): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function statusBadgeClass(string $status): string
{
    return match ($status) {
        'ATIVO', 'CONCLUIDO', 'LIQUIDADA_VENDEDOR', 'FAVORAVEL_VENDEDOR' => 'badge-success',
        'VENDIDO', 'ENVIADO', 'ENTREGUE', 'EM_ANALISE', 'RETIDA' => 'badge-info',
        'AGUARDANDO_ENVIO', 'AGUARDANDO_PROVAS', 'PAUSADO', 'RASCUNHO', 'PENDENTE', 'ABERTA' => 'badge-warning',
        'EM_DISPUTA', 'CONGELADA_DISPUTA', 'CANCELADO', 'ESTORNADA_COMPRADOR', 'FAVORAVEL_COMPRADOR' => 'badge-danger',
        'ENCERRADA' => 'badge-neutral',
        default => 'badge-neutral',
    };
}

function gerarCodigoAnuncio(): string
{
    return 'AN-' . date('YmdHis') . '-' . strtoupper(bin2hex(random_bytes(3)));
}

/**
 * RN01 (Antiscalping):
 * Taxa base de 5%. Se precoVenda > 1.15 * mediana (com mediana > 0),
 * a alíquota sobe progressivamente até o teto de 30%.
 */
function calcularTaxaAntiscalping(float $precoVenda, float $mediana): array
{
    $taxaBase = 5.0;
    $aliquota = $taxaBase;
    $antiscalpingAtivado = false;

    if ($mediana > 0 && $precoVenda > ($mediana * 1.15)) {
        $antiscalpingAtivado = true;
        $excessoPercentual = (($precoVenda / $mediana) - 1.15) * 100.0;
        $aliquota = min(30.0, round($taxaBase + ($excessoPercentual * 0.5), 2));
    }

    $valorTaxa = round($precoVenda * ($aliquota / 100.0), 2);
    $valorLiquido = round($precoVenda - $valorTaxa, 2);

    return [
        'aliquota' => $aliquota,
        'valor_taxa' => $valorTaxa,
        'valor_liquido' => $valorLiquido,
        'antiscalping_ativado' => $antiscalpingAtivado,
    ];
}

/**
 * ModeloHardware::recalcularMediana30Dias()
 * Recalcula o preço mediano histórico com base nos pedidos CONCLUIDO nos últimos 30 dias.
 */
function recalcularMediana30Dias(mysqli $conn, int $idParte): ?float
{
    $stmt = mysqli_prepare(
        $conn,
        "SELECT p.valor_total_transacao
         FROM pedidos p
         INNER JOIN anuncios a ON a.id_anuncio = p.id_anuncio
         WHERE a.id_parte = ?
           AND p.status = 'CONCLUIDO'
           AND p.data_hora_criacao >= (NOW() - INTERVAL 30 DAY)
         ORDER BY p.valor_total_transacao ASC"
    );
    mysqli_stmt_bind_param($stmt, 'i', $idParte);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $valores = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $valores[] = (float)$row['valor_total_transacao'];
    }
    mysqli_stmt_close($stmt);

    $count = count($valores);
    if ($count === 0) {
        return null;
    }

    $mid = intdiv($count, 2);
    $mediana = ($count % 2 === 1)
        ? $valores[$mid]
        : round(($valores[$mid - 1] + $valores[$mid]) / 2.0, 2);

    $upd = mysqli_prepare(
        $conn,
        "UPDATE modeloshardware SET preco_mediano_historico = ? WHERE id_parte = ?"
    );
    mysqli_stmt_bind_param($upd, 'di', $mediana, $idParte);
    mysqli_stmt_execute($upd);
    mysqli_stmt_close($upd);

    return $mediana;
}

/**
 * Usuario::creditarSaldo(valor)
 */
function creditarSaldo(mysqli $conn, int $idUsuario, float $valor): void
{
    if ($valor <= 0) {
        throw new RuntimeException('O valor para crédito deve ser maior que zero.');
    }

    $stmt = mysqli_prepare($conn, "SELECT id_usuario FROM usuarios WHERE id_usuario = ?");
    mysqli_stmt_bind_param($stmt, 'i', $idUsuario);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if (!mysqli_fetch_assoc($res)) {
        mysqli_stmt_close($stmt);
        throw new RuntimeException('Usuário não encontrado.');
    }
    mysqli_stmt_close($stmt);

    $upd = mysqli_prepare(
        $conn,
        "UPDATE usuarios SET saldo_disponivel = saldo_disponivel + ? WHERE id_usuario = ?"
    );
    mysqli_stmt_bind_param($upd, 'di', $valor, $idUsuario);
    mysqli_stmt_execute($upd);
    mysqli_stmt_close($upd);
}

/**
 * Usuario::bloquearSaldo(valor)
 * Deve ser chamada preferencialmente dentro de uma transação ativa.
 */
function bloquearSaldo(mysqli $conn, int $idUsuario, float $valor): void
{
    if ($valor <= 0) {
        throw new RuntimeException('O valor a bloquear deve ser maior que zero.');
    }

    $stmt = mysqli_prepare(
        $conn,
        "SELECT nome_completo, saldo_disponivel FROM usuarios WHERE id_usuario = ? FOR UPDATE"
    );
    mysqli_stmt_bind_param($stmt, 'i', $idUsuario);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $usuario = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if (!$usuario) {
        throw new RuntimeException('Comprador não encontrado.');
    }

    $saldoAtual = (float)$usuario['saldo_disponivel'];
    if ($saldoAtual < $valor) {
        throw new RuntimeException(
            'Saldo disponível insuficiente para ' . $usuario['nome_completo']
            . ' (disponível: ' . formatMoney($saldoAtual)
            . ', necessário: ' . formatMoney($valor) . ').'
        );
    }

    $upd = mysqli_prepare(
        $conn,
        "UPDATE usuarios
         SET saldo_disponivel = saldo_disponivel - ?,
             saldo_bloqueado = saldo_bloqueado + ?
         WHERE id_usuario = ?"
    );
    mysqli_stmt_bind_param($upd, 'ddi', $valor, $valor, $idUsuario);
    mysqli_stmt_execute($upd);
    mysqli_stmt_close($upd);
}

/**
 * Fluxo de Compra: cria Pedido (AGUARDANDO_ENVIO) + ContaCustodia (RETIDA),
 * bloqueia o saldo do comprador e marca o Anuncio como VENDIDO.
 */
function criarPedidoComCustodia(mysqli $conn, int $idAnuncio, int $idComprador): int
{
    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id_anuncio, vendedor, preco_venda, status
             FROM anuncios
             WHERE id_anuncio = ?
             FOR UPDATE"
        );
        mysqli_stmt_bind_param($stmt, 'i', $idAnuncio);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $anuncio = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if (!$anuncio) {
            throw new RuntimeException('Anúncio não encontrado.');
        }
        if ($anuncio['status'] !== 'ATIVO') {
            throw new RuntimeException('Este anúncio não está disponível para compra (status atual: ' . $anuncio['status'] . ').');
        }
        if ((int)$anuncio['vendedor'] === $idComprador) {
            throw new RuntimeException('O vendedor não pode comprar o próprio anúncio.');
        }

        $precoVenda = (float)$anuncio['preco_venda'];
        bloquearSaldo($conn, $idComprador, $precoVenda);

        $updAnuncio = mysqli_prepare(
            $conn,
            "UPDATE anuncios SET status = 'VENDIDO' WHERE id_anuncio = ?"
        );
        mysqli_stmt_bind_param($updAnuncio, 'i', $idAnuncio);
        mysqli_stmt_execute($updAnuncio);
        mysqli_stmt_close($updAnuncio);

        $insPedido = mysqli_prepare(
            $conn,
            "INSERT INTO pedidos (id_anuncio, id_comprador, valor_total_transacao, status)
             VALUES (?, ?, ?, 'AGUARDANDO_ENVIO')"
        );
        mysqli_stmt_bind_param($insPedido, 'iid', $idAnuncio, $idComprador, $precoVenda);
        mysqli_stmt_execute($insPedido);
        $idPedido = (int)mysqli_insert_id($conn);
        mysqli_stmt_close($insPedido);

        $insCustodia = mysqli_prepare(
            $conn,
            "INSERT INTO contas_custodia (id_pedido, montante_retido, status)
             VALUES (?, ?, 'RETIDA')"
        );
        mysqli_stmt_bind_param($insCustodia, 'id', $idPedido, $precoVenda);
        mysqli_stmt_execute($insCustodia);
        mysqli_stmt_close($insCustodia);

        mysqli_commit($conn);
        return $idPedido;
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        throw $e;
    }
}

/**
 * Registra o despacho postal (Envio) e altera Pedido para ENVIADO.
 */
function registrarDespacho(
    mysqli $conn,
    int $idPedido,
    string $codigoRastreamento,
    string $transportadora
): void {
    $codigoRastreamento = trim($codigoRastreamento);
    $transportadora = trim($transportadora);

    if ($codigoRastreamento === '' || $transportadora === '') {
        throw new RuntimeException('Código de rastreamento e transportadora são obrigatórios.');
    }

    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT status FROM pedidos WHERE id_pedido = ? FOR UPDATE"
        );
        mysqli_stmt_bind_param($stmt, 'i', $idPedido);
        mysqli_stmt_execute($stmt);
        $pedido = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$pedido) {
            throw new RuntimeException('Pedido não encontrado.');
        }
        if ($pedido['status'] !== 'AGUARDANDO_ENVIO') {
            throw new RuntimeException('Somente pedidos AGUARDANDO_ENVIO podem ser despachados.');
        }

        $insEnvio = mysqli_prepare(
            $conn,
            "INSERT INTO envios (id_pedido, codigo_rastreamento, transportadora, data_despacho)
             VALUES (?, ?, ?, NOW())"
        );
        mysqli_stmt_bind_param($insEnvio, 'iss', $idPedido, $codigoRastreamento, $transportadora);
        if (!mysqli_stmt_execute($insEnvio)) {
            $err = mysqli_error($conn);
            mysqli_stmt_close($insEnvio);
            throw new RuntimeException('Não foi possível registrar o envio (verifique se o código de rastreamento já existe): ' . $err);
        }
        mysqli_stmt_close($insEnvio);

        $updPedido = mysqli_prepare(
            $conn,
            "UPDATE pedidos SET status = 'ENVIADO' WHERE id_pedido = ?"
        );
        mysqli_stmt_bind_param($updPedido, 'i', $idPedido);
        mysqli_stmt_execute($updPedido);
        mysqli_stmt_close($updPedido);

        mysqli_commit($conn);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        throw $e;
    }
}

/**
 * Envio::registrarEntrega(data) + Pedido::iniciarJanelaHomologacao48h()
 */
function registrarEntregaPedido(mysqli $conn, int $idPedido, ?string $dataEntregaInput = null): void
{
    $dataEntregaInput = trim((string)($dataEntregaInput ?? ''));
    if ($dataEntregaInput !== '') {
        $normalized = str_replace('T', ' ', $dataEntregaInput);
        if (strlen($normalized) === 16) {
            $normalized .= ':00';
        }
        $dtEntrega = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $normalized);
        if (!$dtEntrega) {
            throw new RuntimeException('Formato de data/hora de entrega inválido.');
        }
    } else {
        $dtEntrega = new DateTimeImmutable('now');
    }

    $dataEntregaStr = $dtEntrega->format('Y-m-d H:i:s');
    $dataLimiteStr = $dtEntrega->modify('+48 hours')->format('Y-m-d H:i:s');

    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT status FROM pedidos WHERE id_pedido = ? FOR UPDATE"
        );
        mysqli_stmt_bind_param($stmt, 'i', $idPedido);
        mysqli_stmt_execute($stmt);
        $pedido = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$pedido) {
            throw new RuntimeException('Pedido não encontrado.');
        }
        if ($pedido['status'] !== 'ENVIADO') {
            throw new RuntimeException('Somente pedidos ENVIADO podem ter entrega registrada.');
        }

        $envStmt = mysqli_prepare(
            $conn,
            "SELECT id_envio FROM envios WHERE id_pedido = ? ORDER BY id_envio DESC LIMIT 1 FOR UPDATE"
        );
        mysqli_stmt_bind_param($envStmt, 'i', $idPedido);
        mysqli_stmt_execute($envStmt);
        $envio = mysqli_fetch_assoc(mysqli_stmt_get_result($envStmt));
        mysqli_stmt_close($envStmt);

        if (!$envio) {
            throw new RuntimeException('Nenhum despacho encontrado para este pedido.');
        }

        $updEnvio = mysqli_prepare(
            $conn,
            "UPDATE envios SET data_entrega_efetiva = ? WHERE id_envio = ?"
        );
        $idEnvio = (int)$envio['id_envio'];
        mysqli_stmt_bind_param($updEnvio, 'si', $dataEntregaStr, $idEnvio);
        mysqli_stmt_execute($updEnvio);
        mysqli_stmt_close($updEnvio);

        $updPedido = mysqli_prepare(
            $conn,
            "UPDATE pedidos
             SET status = 'ENTREGUE',
                 data_limite_homologacao = ?
             WHERE id_pedido = ?"
        );
        mysqli_stmt_bind_param($updPedido, 'si', $dataLimiteStr, $idPedido);
        mysqli_stmt_execute($updPedido);
        mysqli_stmt_close($updPedido);

        mysqli_commit($conn);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        throw $e;
    }
}

/**
 * ContaCustodia::liberarAoVendedor()
 * Credita o valor líquido ao vendedor, baixa o saldo bloqueado do comprador,
 * liquida a custódia, conclui o pedido e recalcula a mediana de 30 dias.
 */
function liberarCustodiaAoVendedor(
    mysqli $conn,
    int $idPedido,
    bool $transacaoExterna = false
): void {
    if (!$transacaoExterna) {
        mysqli_begin_transaction($conn);
    }

    try {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT p.id_pedido, p.id_comprador, p.status AS status_pedido,
                    a.vendedor, a.id_parte, a.valor_liquido_vendedor,
                    c.id_custodia_transacao, c.montante_retido, c.status AS status_custodia
             FROM pedidos p
             INNER JOIN anuncios a ON a.id_anuncio = p.id_anuncio
             INNER JOIN contas_custodia c ON c.id_pedido = p.id_pedido
             WHERE p.id_pedido = ?
             FOR UPDATE"
        );
        mysqli_stmt_bind_param($stmt, 'i', $idPedido);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$row) {
            throw new RuntimeException('Pedido ou conta de custódia não encontrados.');
        }

        if (!$transacaoExterna) {
            if ($row['status_pedido'] !== 'ENTREGUE') {
                throw new RuntimeException('A liberação manual só é permitida para pedidos com status ENTREGUE.');
            }
            if ($row['status_custodia'] !== 'RETIDA') {
                throw new RuntimeException('A custódia não está em estado RETIDA (atual: ' . $row['status_custodia'] . ').');
            }
        } else {
            if (!in_array($row['status_custodia'], ['RETIDA', 'CONGELADA_DISPUTA'], true)) {
                throw new RuntimeException('Custódia já finalizada (status: ' . $row['status_custodia'] . ').');
            }
        }

        $montanteRetido = (float)$row['montante_retido'];
        $valorLiquidoVendedor = (float)$row['valor_liquido_vendedor'];
        $idComprador = (int)$row['id_comprador'];
        $idVendedor = (int)$row['vendedor'];
        $idCustodia = (int)$row['id_custodia_transacao'];
        $idParte = (int)$row['id_parte'];

        $updComprador = mysqli_prepare(
            $conn,
            "UPDATE usuarios
             SET saldo_bloqueado = GREATEST(0, saldo_bloqueado - ?)
             WHERE id_usuario = ?"
        );
        mysqli_stmt_bind_param($updComprador, 'di', $montanteRetido, $idComprador);
        mysqli_stmt_execute($updComprador);
        mysqli_stmt_close($updComprador);

        $updVendedor = mysqli_prepare(
            $conn,
            "UPDATE usuarios
             SET saldo_disponivel = saldo_disponivel + ?
             WHERE id_usuario = ?"
        );
        mysqli_stmt_bind_param($updVendedor, 'di', $valorLiquidoVendedor, $idVendedor);
        mysqli_stmt_execute($updVendedor);
        mysqli_stmt_close($updVendedor);

        $updCustodia = mysqli_prepare(
            $conn,
            "UPDATE contas_custodia SET status = 'LIQUIDADA_VENDEDOR' WHERE id_custodia_transacao = ?"
        );
        mysqli_stmt_bind_param($updCustodia, 'i', $idCustodia);
        mysqli_stmt_execute($updCustodia);
        mysqli_stmt_close($updCustodia);

        $updPedido = mysqli_prepare(
            $conn,
            "UPDATE pedidos SET status = 'CONCLUIDO' WHERE id_pedido = ?"
        );
        mysqli_stmt_bind_param($updPedido, 'i', $idPedido);
        mysqli_stmt_execute($updPedido);
        mysqli_stmt_close($updPedido);

        recalcularMediana30Dias($conn, $idParte);

        if (!$transacaoExterna) {
            mysqli_commit($conn);
        }
    } catch (Throwable $e) {
        if (!$transacaoExterna) {
            mysqli_rollback($conn);
        }
        throw $e;
    }
}

/**
 * ContaCustodia::estornarAoComprador()
 * Devolve o montante retido ao saldo disponível do comprador, encerra a custódia
 * como ESTORNADA_COMPRADOR e cancela o pedido.
 */
function estornarCustodiaAoComprador(
    mysqli $conn,
    int $idPedido,
    bool $transacaoExterna = false
): void {
    if (!$transacaoExterna) {
        mysqli_begin_transaction($conn);
    }

    try {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT p.id_pedido, p.id_comprador,
                    c.id_custodia_transacao, c.montante_retido, c.status AS status_custodia
             FROM pedidos p
             INNER JOIN contas_custodia c ON c.id_pedido = p.id_pedido
             WHERE p.id_pedido = ?
             FOR UPDATE"
        );
        mysqli_stmt_bind_param($stmt, 'i', $idPedido);
        mysqli_stmt_execute($stmt);
        $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$row) {
            throw new RuntimeException('Pedido ou conta de custódia não encontrados.');
        }
        if (!in_array($row['status_custodia'], ['RETIDA', 'CONGELADA_DISPUTA'], true)) {
            throw new RuntimeException('Custódia já finalizada (status: ' . $row['status_custodia'] . ').');
        }

        $montanteRetido = (float)$row['montante_retido'];
        $idComprador = (int)$row['id_comprador'];
        $idCustodia = (int)$row['id_custodia_transacao'];

        $updComprador = mysqli_prepare(
            $conn,
            "UPDATE usuarios
             SET saldo_bloqueado = GREATEST(0, saldo_bloqueado - ?),
                 saldo_disponivel = saldo_disponivel + ?
             WHERE id_usuario = ?"
        );
        mysqli_stmt_bind_param($updComprador, 'ddi', $montanteRetido, $montanteRetido, $idComprador);
        mysqli_stmt_execute($updComprador);
        mysqli_stmt_close($updComprador);

        $updCustodia = mysqli_prepare(
            $conn,
            "UPDATE contas_custodia SET status = 'ESTORNADA_COMPRADOR' WHERE id_custodia_transacao = ?"
        );
        mysqli_stmt_bind_param($updCustodia, 'i', $idCustodia);
        mysqli_stmt_execute($updCustodia);
        mysqli_stmt_close($updCustodia);

        $updPedido = mysqli_prepare(
            $conn,
            "UPDATE pedidos SET status = 'CANCELADO' WHERE id_pedido = ?"
        );
        mysqli_stmt_bind_param($updPedido, 'i', $idPedido);
        mysqli_stmt_execute($updPedido);
        mysqli_stmt_close($updPedido);

        if (!$transacaoExterna) {
            mysqli_commit($conn);
        }
    } catch (Throwable $e) {
        if (!$transacaoExterna) {
            mysqli_rollback($conn);
        }
        throw $e;
    }
}

/**
 * RN02 / RN04: Libera automaticamente ao vendedor todos os pedidos ENTREGUE
 * cuja janela de homologação de 48h já expirou sem disputa aberta.
 */
function processarHomologacoesExpiradas(mysqli $conn): int
{
    $sql = "SELECT p.id_pedido
            FROM pedidos p
            LEFT JOIN disputas d ON d.id_pedido = p.id_pedido
            WHERE p.status = 'ENTREGUE'
              AND p.data_limite_homologacao IS NOT NULL
              AND p.data_limite_homologacao <= NOW()
              AND d.protocolo_disputa IS NULL";

    $result = mysqli_query($conn, $sql);
    if (!$result) {
        return 0;
    }

    $processados = 0;
    while ($row = mysqli_fetch_assoc($result)) {
        try {
            liberarCustodiaAoVendedor($conn, (int)$row['id_pedido']);
            $processados++;
        } catch (Throwable $e) {
            // Ignora falhas individuais para não travar a listagem
        }
    }

    return $processados;
}

/**
 * Normaliza a estrutura de $_FILES (upload único ou múltiplo) ou lista sintética em testes.
 */
function normalizarListaArquivos(array $filesInput): array
{
    if (empty($filesInput)) {
        return [];
    }

    // Formato nativo do PHP $_FILES['evidencias']
    if (isset($filesInput['name'])) {
        $items = [];
        if (is_array($filesInput['name'])) {
            $total = count($filesInput['name']);
            for ($i = 0; $i < $total; $i++) {
                if (($filesInput['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $items[] = [
                    'name' => $filesInput['name'][$i],
                    'tmp_name' => $filesInput['tmp_name'][$i],
                    'error' => $filesInput['error'][$i],
                    'size' => $filesInput['size'][$i] ?? 0,
                    'is_local' => false,
                ];
            }
        } else {
            if (($filesInput['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $items[] = [
                    'name' => $filesInput['name'],
                    'tmp_name' => $filesInput['tmp_name'],
                    'error' => $filesInput['error'],
                    'size' => $filesInput['size'] ?? 0,
                    'is_local' => false,
                ];
            }
        }
        return $items;
    }

    return $filesInput;
}

/**
 * Salva arquivos de evidência em uploads/evidencias/ e retorna metadados com hash SHA-256.
 */
function salvarArquivosEvidencia(string $protocolo, array $filesInput): array
{
    $arquivos = normalizarListaArquivos($filesInput);
    if (empty($arquivos)) {
        return [];
    }

    $uploadDir = __DIR__ . '/uploads/evidencias';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
        throw new RuntimeException('Não foi possível criar o diretório de evidências.');
    }

    $maxBytes = 10 * 1024 * 1024; // 10 MB
    $extPermitidas = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf', 'mp4', 'webm', 'txt'];
    $salvos = [];

    foreach ($arquivos as $file) {
        $error = $file['error'] ?? UPLOAD_ERR_OK;
        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Erro no upload do arquivo de evidência (código ' . $error . ').');
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath)) {
            throw new RuntimeException('Arquivo temporário de evidência não encontrado.');
        }

        $size = (int)($file['size'] ?? filesize($tmpPath));
        if ($size <= 0 || $size > $maxBytes) {
            throw new RuntimeException('Cada arquivo de evidência deve ter entre 1 byte e 10 MB.');
        }

        $originalName = (string)($file['name'] ?? 'evidencia.bin');
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, $extPermitidas, true)) {
            throw new RuntimeException(
                'Extensão não permitida (.' . $ext . '). Permitidas: ' . implode(', ', $extPermitidas) . '.'
            );
        }

        $filename = $protocolo . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $destPath = $uploadDir . '/' . $filename;

        $moved = !empty($file['is_local'])
            ? copy($tmpPath, $destPath)
            : move_uploaded_file($tmpPath, $destPath);

        if (!$moved) {
            throw new RuntimeException('Falha ao gravar o arquivo de evidência no servidor.');
        }

        $mime = function_exists('mime_content_type')
            ? (mime_content_type($destPath) ?: 'application/octet-stream')
            : 'application/octet-stream';

        $salvos[] = [
            'disk_path' => $destPath,
            'hash_arquivo' => hash_file('sha256', $destPath),
            'url_armazenamento' => 'uploads/evidencias/' . $filename,
            'tipo_mime' => $mime,
        ];
    }

    return $salvos;
}

/**
 * RN03 / RN05: Abre uma Disputa (ABERTA / PENDENTE), anexa >= 1 EvidenciaDisputa,
 * congela a ContaCustodia (CONGELADA_DISPUTA) e coloca o Pedido em EM_DISPUTA.
 */
function abrirDisputaComEvidencias(
    mysqli $conn,
    int $idPedido,
    string $motivo,
    string $relatorioComprador,
    array $filesInput
): string {
    $motivosValidos = ['DEFEITO_FUNCIONAL', 'DANO_TRANSPORTE', 'ITEM_DIVERGENTE'];
    $relatorioComprador = trim($relatorioComprador);

    if (!in_array($motivo, $motivosValidos, true)) {
        throw new RuntimeException('Motivo de disputa inválido.');
    }
    if ($relatorioComprador === '') {
        throw new RuntimeException('O relatório do comprador é obrigatório.');
    }

    $arquivosSalvos = [];
    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT p.id_pedido, p.status, p.data_limite_homologacao,
                    c.id_custodia_transacao, c.status AS status_custodia
             FROM pedidos p
             INNER JOIN contas_custodia c ON c.id_pedido = p.id_pedido
             WHERE p.id_pedido = ?
             FOR UPDATE"
        );
        mysqli_stmt_bind_param($stmt, 'i', $idPedido);
        mysqli_stmt_execute($stmt);
        $pedido = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$pedido) {
            throw new RuntimeException('Pedido não encontrado.');
        }
        if ($pedido['status'] !== 'ENTREGUE') {
            throw new RuntimeException('Só é possível abrir disputa para pedidos com status ENTREGUE.');
        }

        // RN03: Restrito a 48h pós-entrega
        if (empty($pedido['data_limite_homologacao']) || time() > strtotime($pedido['data_limite_homologacao'])) {
            throw new RuntimeException(
                'Prazo de 48h pós-entrega expirado (RN03). Não é mais possível abrir disputa para este pedido.'
            );
        }

        $chk = mysqli_prepare($conn, "SELECT protocolo_disputa FROM disputas WHERE id_pedido = ?");
        mysqli_stmt_bind_param($chk, 'i', $idPedido);
        mysqli_stmt_execute($chk);
        if (mysqli_fetch_assoc(mysqli_stmt_get_result($chk))) {
            mysqli_stmt_close($chk);
            throw new RuntimeException('Já existe uma disputa registrada para este pedido.');
        }
        mysqli_stmt_close($chk);

        $protocolo = 'DSP-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

        // RN05: Obrigatório anexar ao menos 1 evidência
        $arquivosSalvos = salvarArquivosEvidencia($protocolo, $filesInput);
        if (count($arquivosSalvos) === 0) {
            throw new RuntimeException('É obrigatório anexar ao menos 1 evidência para abrir a disputa (RN05).');
        }

        $insDisputa = mysqli_prepare(
            $conn,
            "INSERT INTO disputas
             (protocolo_disputa, id_pedido, motivo, relatorio_comprador, status, veredito)
             VALUES (?, ?, ?, ?, 'ABERTA', 'PENDENTE')"
        );
        mysqli_stmt_bind_param($insDisputa, 'siss', $protocolo, $idPedido, $motivo, $relatorioComprador);
        mysqli_stmt_execute($insDisputa);
        mysqli_stmt_close($insDisputa);

        $insEv = mysqli_prepare(
            $conn,
            "INSERT INTO evidencias_disputa (protocolo_disputa, hash_arquivo, url_armazenamento, tipo_mime)
             VALUES (?, ?, ?, ?)"
        );
        foreach ($arquivosSalvos as $ev) {
            mysqli_stmt_bind_param(
                $insEv,
                'ssss',
                $protocolo,
                $ev['hash_arquivo'],
                $ev['url_armazenamento'],
                $ev['tipo_mime']
            );
            mysqli_stmt_execute($insEv);
        }
        mysqli_stmt_close($insEv);

        // ContaCustodia::congelarPorDisputa()
        $updCustodia = mysqli_prepare(
            $conn,
            "UPDATE contas_custodia SET status = 'CONGELADA_DISPUTA' WHERE id_pedido = ?"
        );
        mysqli_stmt_bind_param($updCustodia, 'i', $idPedido);
        mysqli_stmt_execute($updCustodia);
        mysqli_stmt_close($updCustodia);

        $updPedido = mysqli_prepare(
            $conn,
            "UPDATE pedidos SET status = 'EM_DISPUTA' WHERE id_pedido = ?"
        );
        mysqli_stmt_bind_param($updPedido, 'i', $idPedido);
        mysqli_stmt_execute($updPedido);
        mysqli_stmt_close($updPedido);

        mysqli_commit($conn);
        return $protocolo;
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        foreach ($arquivosSalvos as $ev) {
            if (!empty($ev['disk_path']) && is_file($ev['disk_path'])) {
                @unlink($ev['disk_path']);
            }
        }
        throw $e;
    }
}

/**
 * Permite anexar novas evidências ao dossiê enquanto a disputa não estiver ENCERRADA.
 */
function anexarEvidenciasNaDisputa(mysqli $conn, string $protocolo, array $filesInput): int
{
    $stmt = mysqli_prepare($conn, "SELECT status FROM disputas WHERE protocolo_disputa = ?");
    mysqli_stmt_bind_param($stmt, 's', $protocolo);
    mysqli_stmt_execute($stmt);
    $disputa = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$disputa) {
        throw new RuntimeException('Disputa não encontrada.');
    }
    if ($disputa['status'] === 'ENCERRADA') {
        throw new RuntimeException('Não é possível anexar evidências a uma disputa já encerrada.');
    }

    $arquivosSalvos = salvarArquivosEvidencia($protocolo, $filesInput);
    if (count($arquivosSalvos) === 0) {
        throw new RuntimeException('Selecione ao menos um arquivo para anexar.');
    }

    mysqli_begin_transaction($conn);
    try {
        $insEv = mysqli_prepare(
            $conn,
            "INSERT INTO evidencias_disputa (protocolo_disputa, hash_arquivo, url_armazenamento, tipo_mime)
             VALUES (?, ?, ?, ?)"
        );
        foreach ($arquivosSalvos as $ev) {
            mysqli_stmt_bind_param(
                $insEv,
                'ssss',
                $protocolo,
                $ev['hash_arquivo'],
                $ev['url_armazenamento'],
                $ev['tipo_mime']
            );
            mysqli_stmt_execute($insEv);
        }
        mysqli_stmt_close($insEv);
        mysqli_commit($conn);
        return count($arquivosSalvos);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        foreach ($arquivosSalvos as $ev) {
            if (!empty($ev['disk_path']) && is_file($ev['disk_path'])) {
                @unlink($ev['disk_path']);
            }
        }
        throw $e;
    }
}

function validarModeradorAdmin(mysqli $conn, int $idModerador): void
{
    $stmt = mysqli_prepare($conn, "SELECT role FROM usuarios WHERE id_usuario = ?");
    mysqli_stmt_bind_param($stmt, 'i', $idModerador);
    mysqli_stmt_execute($stmt);
    $mod = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$mod || $mod['role'] !== 'ADMIN') {
        throw new RuntimeException('Apenas usuários com perfil ADMIN podem mediar ou julgar disputas.');
    }
}

/**
 * Atualiza status intermediário da disputa (EM_ANALISE ou AGUARDANDO_PROVAS).
 */
function atualizarStatusDisputa(
    mysqli $conn,
    string $protocolo,
    int $idModerador,
    string $novoStatus
): void {
    if (!in_array($novoStatus, ['EM_ANALISE', 'AGUARDANDO_PROVAS'], true)) {
        throw new RuntimeException('Status intermediário inválido.');
    }
    validarModeradorAdmin($conn, $idModerador);

    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT status FROM disputas WHERE protocolo_disputa = ? FOR UPDATE"
        );
        mysqli_stmt_bind_param($stmt, 's', $protocolo);
        mysqli_stmt_execute($stmt);
        $disputa = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$disputa) {
            throw new RuntimeException('Disputa não encontrada.');
        }
        if ($disputa['status'] === 'ENCERRADA') {
            throw new RuntimeException('Esta disputa já foi encerrada.');
        }

        $upd = mysqli_prepare(
            $conn,
            "UPDATE disputas SET id_moderador = ?, status = ? WHERE protocolo_disputa = ?"
        );
        mysqli_stmt_bind_param($upd, 'iss', $idModerador, $novoStatus, $protocolo);
        mysqli_stmt_execute($upd);
        mysqli_stmt_close($upd);

        mysqli_commit($conn);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        throw $e;
    }
}

/**
 * Disputa::emitirParecer(veredito, justificativa)
 * Encerra a disputa e executa estornarAoComprador() ou liberarAoVendedor().
 */
function emitirParecerDisputa(
    mysqli $conn,
    string $protocolo,
    int $idModerador,
    string $veredito,
    string $justificativa
): void {
    $justificativa = trim($justificativa);
    if (!in_array($veredito, ['FAVORAVEL_COMPRADOR', 'FAVORAVEL_VENDEDOR'], true)) {
        throw new RuntimeException('Veredito inválido.');
    }
    if ($justificativa === '') {
        throw new RuntimeException('A justificativa do parecer é obrigatória.');
    }
    validarModeradorAdmin($conn, $idModerador);

    mysqli_begin_transaction($conn);
    try {
        $stmt = mysqli_prepare(
            $conn,
            "SELECT id_pedido, status FROM disputas WHERE protocolo_disputa = ? FOR UPDATE"
        );
        mysqli_stmt_bind_param($stmt, 's', $protocolo);
        mysqli_stmt_execute($stmt);
        $disputa = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$disputa) {
            throw new RuntimeException('Disputa não encontrada.');
        }
        if ($disputa['status'] === 'ENCERRADA') {
            throw new RuntimeException('Esta disputa já foi encerrada anteriormente.');
        }

        $upd = mysqli_prepare(
            $conn,
            "UPDATE disputas
             SET id_moderador = ?,
                 status = 'ENCERRADA',
                 veredito = ?,
                 justificativa_veredito = ?
             WHERE protocolo_disputa = ?"
        );
        mysqli_stmt_bind_param($upd, 'isss', $idModerador, $veredito, $justificativa, $protocolo);
        mysqli_stmt_execute($upd);
        mysqli_stmt_close($upd);

        $idPedido = (int)$disputa['id_pedido'];
        if ($veredito === 'FAVORAVEL_COMPRADOR') {
            estornarCustodiaAoComprador($conn, $idPedido, true);
        } else {
            liberarCustodiaAoVendedor($conn, $idPedido, true);
        }

        mysqli_commit($conn);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        throw $e;
    }
}
