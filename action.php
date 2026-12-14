<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/domain.php';

function redirectWith(string $url, string $type, string $message): void
{
    setFlash($type, $message);
    header('Location: ' . $url);
    exit;
}

/* ==================== USUÁRIOS ==================== */
if (isset($_POST['addUser'])) {
    try {
        $cpf = trim((string)($_POST['cpf'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $nome = trim((string)($_POST['nome_completo'] ?? ''));
        $senha = (string)($_POST['hash_senha'] ?? '');
        $saldoDisp = (float)($_POST['saldo_disponivel'] ?? 0);
        $saldoBloq = (float)($_POST['saldo_bloqueado'] ?? 0);
        $reputacao = (float)($_POST['reputacao_vendas'] ?? 5.0);
        $role = in_array($_POST['role'] ?? 'CLIENTE', ['ADMIN', 'CLIENTE'], true) ? $_POST['role'] : 'CLIENTE';

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO usuarios
             (cpf, email, nome_completo, hash_senha, saldo_disponivel, saldo_bloqueado, reputacao_vendas, role)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, 'ssssddds', $cpf, $email, $nome, $senha, $saldoDisp, $saldoBloq, $reputacao, $role);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        redirectWith('users.php', 'success', 'Usuário cadastrado com sucesso.');
    } catch (Throwable $e) {
        redirectWith('addUser.php', 'error', 'Erro ao cadastrar usuário: ' . $e->getMessage());
    }
}

if (isset($_POST['updateUser'])) {
    try {
        $idUsuario = (int)($_GET['id'] ?? 0);
        $cpf = trim((string)($_POST['cpf'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $nome = trim((string)($_POST['nome_completo'] ?? ''));
        $senha = (string)($_POST['hash_senha'] ?? '');
        $saldoDisp = (float)($_POST['saldo_disponivel'] ?? 0);
        $saldoBloq = (float)($_POST['saldo_bloqueado'] ?? 0);
        $reputacao = (float)($_POST['reputacao_vendas'] ?? 5.0);
        $role = in_array($_POST['role'] ?? 'CLIENTE', ['ADMIN', 'CLIENTE'], true) ? $_POST['role'] : 'CLIENTE';

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE usuarios
             SET cpf = ?, email = ?, nome_completo = ?, hash_senha = ?,
                 saldo_disponivel = ?, saldo_bloqueado = ?, reputacao_vendas = ?, role = ?
             WHERE id_usuario = ?"
        );
        mysqli_stmt_bind_param($stmt, 'ssssdddsi', $cpf, $email, $nome, $senha, $saldoDisp, $saldoBloq, $reputacao, $role, $idUsuario);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        redirectWith('users.php', 'success', 'Usuário atualizado com sucesso.');
    } catch (Throwable $e) {
        redirectWith('users.php', 'error', 'Erro ao atualizar usuário: ' . $e->getMessage());
    }
}

if (isset($_POST['creditarSaldo'])) {
    try {
        $idUsuario = (int)($_POST['id_usuario'] ?? 0);
        $valor = (float)($_POST['valor'] ?? 0);
        creditarSaldo($conn, $idUsuario, $valor);
        redirectWith('users.php', 'success', 'Saldo de ' . formatMoney($valor) . ' creditado com sucesso.');
    } catch (Throwable $e) {
        redirectWith('users.php', 'error', $e->getMessage());
    }
}

if (isset($_GET['id']) && $_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $idUsuario = (int)$_GET['id'];
        $stmt = mysqli_prepare($conn, "DELETE FROM usuarios WHERE id_usuario = ?");
        mysqli_stmt_bind_param($stmt, 'i', $idUsuario);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        redirectWith('users.php', 'success', 'Usuário removido com sucesso.');
    } catch (Throwable $e) {
        redirectWith('users.php', 'error', 'Não é possível remover este usuário pois existem pedidos vinculados a ele.');
    }
}

/* ==================== ANÚNCIOS (COM RN01) ==================== */
if (isset($_POST['addAnuncio'])) {
    try {
        $vendedor = (int)($_POST['vendedor'] ?? 0);
        $idParte = (int)($_POST['id_parte'] ?? 0);
        $titulo = trim((string)($_POST['titulo'] ?? ''));
        $precoVenda = (float)($_POST['preco_venda'] ?? 0);
        $estadoItem = (string)($_POST['estado_item'] ?? 'USADO_BOM');
        $status = (string)($_POST['status'] ?? 'ATIVO');

        $estadosValidos = ['NOVO', 'USADO_EXCELENTE', 'USADO_BOM', 'COM_DEFEITO'];
        $statusValidos = ['RASCUNHO', 'ATIVO', 'PAUSADO'];

        if ($titulo === '' || $precoVenda <= 0) {
            throw new RuntimeException('Título e preço de venda válido são obrigatórios.');
        }
        if (!in_array($estadoItem, $estadosValidos, true)) {
            throw new RuntimeException('Estado de conservação inválido.');
        }
        if (!in_array($status, $statusValidos, true)) {
            $status = 'ATIVO';
        }

        $mStmt = mysqli_prepare($conn, "SELECT preco_mediano_historico FROM modeloshardware WHERE id_parte = ?");
        mysqli_stmt_bind_param($mStmt, 'i', $idParte);
        mysqli_stmt_execute($mStmt);
        $modelo = mysqli_fetch_assoc(mysqli_stmt_get_result($mStmt));
        mysqli_stmt_close($mStmt);

        if (!$modelo) {
            throw new RuntimeException('Modelo de hardware não encontrado.');
        }

        $mediana = (float)$modelo['preco_mediano_historico'];
        $taxas = calcularTaxaAntiscalping($precoVenda, $mediana);
        $codigoAnuncio = gerarCodigoAnuncio();

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO anuncios
             (codigo_anuncio, vendedor, titulo, preco_venda, aliquota_taxa_aplicada,
              valor_taxa_plataforma, valor_liquido_vendedor, estado_item, status, id_parte)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param(
            $stmt,
            'sisddddssi',
            $codigoAnuncio,
            $vendedor,
            $titulo,
            $precoVenda,
            $taxas['aliquota'],
            $taxas['valor_taxa'],
            $taxas['valor_liquido'],
            $estadoItem,
            $status,
            $idParte
        );
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $msg = 'Anúncio criado (' . $codigoAnuncio . '). Alíquota aplicada: '
            . number_format($taxas['aliquota'], 2, ',', '.') . '%';
        if ($taxas['antiscalping_ativado']) {
            $msg .= ' (RN01 Antiscalping ativada por superar 115% da mediana histórica).';
        }

        redirectWith('index.php', 'success', $msg);
    } catch (Throwable $e) {
        redirectWith('addAnuncio.php', 'error', 'Erro ao criar anúncio: ' . $e->getMessage());
    }
}

if (isset($_GET['deleteAnuncio'])) {
    try {
        $idAnuncio = (int)$_GET['deleteAnuncio'];
        $stmt = mysqli_prepare($conn, "DELETE FROM anuncios WHERE id_anuncio = ?");
        mysqli_stmt_bind_param($stmt, 'i', $idAnuncio);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        redirectWith('index.php', 'success', 'Anúncio removido com sucesso.');
    } catch (Throwable $e) {
        redirectWith('index.php', 'error', 'Não é possível deletar um anúncio que já possui pedido vinculado.');
    }
}

/* ==================== CATEGORIAS ==================== */
if (isset($_POST['addCategoria'])) {
    try {
        $nome = trim((string)($_POST['nome'] ?? ''));
        $descricao = trim((string)($_POST['descricao'] ?? ''));
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $nome));
        $slug = trim($slug, '-') ?: ('cat-' . time());

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO categorias (slug_categoria, nome, descricao) VALUES (?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, 'sss', $slug, $nome, $descricao);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        redirectWith('addAnuncio.php', 'success', 'Categoria "' . $nome . '" criada com sucesso.');
    } catch (Throwable $e) {
        redirectWith('addCategoria.php', 'error', 'Erro ao criar categoria: ' . $e->getMessage());
    }
}

/* ==================== MODELOS HARDWARE ==================== */
if (isset($_POST['addModelo'])) {
    try {
        $fabricante = trim((string)($_POST['fabricante'] ?? ''));
        $linhaModelo = trim((string)($_POST['linha_modelo'] ?? ''));
        $especificacao = trim((string)($_POST['especificacao_tecnica'] ?? ''));
        $precoMediano = (float)($_POST['preco_mediano_historico'] ?? 0);
        $categoria = trim((string)($_POST['categoria'] ?? ''));

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO modeloshardware
             (fabricante, linha_modelo, especificacao_tecnica, preco_mediano_historico, categoria)
             VALUES (?, ?, ?, ?, ?)"
        );
        mysqli_stmt_bind_param($stmt, 'sssds', $fabricante, $linhaModelo, $especificacao, $precoMediano, $categoria);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        redirectWith('addAnuncio.php', 'success', 'Modelo de hardware cadastrado com sucesso.');
    } catch (Throwable $e) {
        redirectWith('addModelo.php', 'error', 'Erro ao cadastrar modelo: ' . $e->getMessage());
    }
}

/* ==================== COMPRA, ENVIO E CUSTÓDIA ==================== */
if (isset($_POST['comprarAnuncio'])) {
    $idAnuncio = (int)($_POST['id_anuncio'] ?? 0);
    $idComprador = (int)($_POST['id_comprador'] ?? 0);
    try {
        $idPedido = criarPedidoComCustodia($conn, $idAnuncio, $idComprador);
        redirectWith(
            'pedidoDetalhe.php?id=' . $idPedido,
            'success',
            'Compra realizada! Pedido #' . $idPedido . ' criado com saldo retido em ContaCustodia (AGUARDANDO_ENVIO).'
        );
    } catch (Throwable $e) {
        redirectWith('comprar.php?id=' . $idAnuncio, 'error', $e->getMessage());
    }
}

if (isset($_POST['registrarDespacho'])) {
    $idPedido = (int)($_POST['id_pedido'] ?? 0);
    $codigo = (string)($_POST['codigo_rastreamento'] ?? '');
    $transportadora = (string)($_POST['transportadora'] ?? '');
    try {
        registrarDespacho($conn, $idPedido, $codigo, $transportadora);
        redirectWith('pedidoDetalhe.php?id=' . $idPedido, 'success', 'Despacho registrado. Status do pedido alterado para ENVIADO.');
    } catch (Throwable $e) {
        redirectWith('pedidoDetalhe.php?id=' . $idPedido, 'error', $e->getMessage());
    }
}

if (isset($_POST['registrarEntrega'])) {
    $idPedido = (int)($_POST['id_pedido'] ?? 0);
    $dataEntrega = (string)($_POST['data_entrega_efetiva'] ?? '');
    try {
        registrarEntregaPedido($conn, $idPedido, $dataEntrega);
        redirectWith(
            'pedidoDetalhe.php?id=' . $idPedido,
            'success',
            'Entrega registrada! Janela de homologação de 48h iniciada (RN02 / RN03).'
        );
    } catch (Throwable $e) {
        redirectWith('pedidoDetalhe.php?id=' . $idPedido, 'error', $e->getMessage());
    }
}

if (isset($_POST['confirmarRecebimento'])) {
    $idPedido = (int)($_POST['id_pedido'] ?? 0);
    try {
        liberarCustodiaAoVendedor($conn, $idPedido);
        redirectWith(
            'pedidoDetalhe.php?id=' . $idPedido,
            'success',
            'Recebimento confirmado! Custódia liquidada ao vendedor, pedido CONCLUIDO e mediana de 30 dias atualizada.'
        );
    } catch (Throwable $e) {
        redirectWith('pedidoDetalhe.php?id=' . $idPedido, 'error', $e->getMessage());
    }
}

/* ==================== DISPUTAS E EVIDÊNCIAS ==================== */
if (isset($_POST['abrirDisputa'])) {
    $idPedido = (int)($_POST['id_pedido'] ?? 0);
    $motivo = (string)($_POST['motivo'] ?? '');
    $relatorio = (string)($_POST['relatorio_comprador'] ?? '');
    $files = $_FILES['evidencias'] ?? [];
    try {
        $protocolo = abrirDisputaComEvidencias($conn, $idPedido, $motivo, $relatorio, $files);
        redirectWith(
            'disputaDetalhe.php?protocolo=' . urlencode($protocolo),
            'success',
            'Disputa ' . $protocolo . ' aberta com evidências registradas! ContaCustodia congelada (CONGELADA_DISPUTA).'
        );
    } catch (Throwable $e) {
        redirectWith('addDisputa.php?id_pedido=' . $idPedido, 'error', $e->getMessage());
    }
}

if (isset($_POST['anexarEvidencia'])) {
    $protocolo = trim((string)($_POST['protocolo_disputa'] ?? ''));
    $files = $_FILES['evidencias'] ?? [];
    try {
        $qtd = anexarEvidenciasNaDisputa($conn, $protocolo, $files);
        redirectWith(
            'disputaDetalhe.php?protocolo=' . urlencode($protocolo),
            'success',
            $qtd . ' nova(s) evidência(s) anexada(s) ao dossiê com hash SHA-256.'
        );
    } catch (Throwable $e) {
        redirectWith('disputaDetalhe.php?protocolo=' . urlencode($protocolo), 'error', $e->getMessage());
    }
}

if (isset($_POST['atualizarStatusDisputa'])) {
    $protocolo = trim((string)($_POST['protocolo_disputa'] ?? ''));
    $idModerador = (int)($_POST['id_moderador'] ?? 0);
    $novoStatus = (string)($_POST['atualizarStatusDisputa'] ?? '');
    try {
        atualizarStatusDisputa($conn, $protocolo, $idModerador, $novoStatus);
        redirectWith(
            'disputaDetalhe.php?protocolo=' . urlencode($protocolo),
            'success',
            'Status da disputa atualizado para ' . $novoStatus . '.'
        );
    } catch (Throwable $e) {
        redirectWith('disputaDetalhe.php?protocolo=' . urlencode($protocolo), 'error', $e->getMessage());
    }
}

if (isset($_POST['emitirParecer'])) {
    $protocolo = trim((string)($_POST['protocolo_disputa'] ?? ''));
    $idModerador = (int)($_POST['id_moderador'] ?? 0);
    $veredito = (string)($_POST['veredito'] ?? '');
    $justificativa = (string)($_POST['justificativa'] ?? '');
    try {
        emitirParecerDisputa($conn, $protocolo, $idModerador, $veredito, $justificativa);
        $desfecho = $veredito === 'FAVORAVEL_COMPRADOR'
            ? 'Custódia estornada ao comprador e pedido CANCELADO.'
            : 'Custódia liberada ao vendedor, pedido CONCLUIDO e mediana de 30 dias atualizada.';
        redirectWith(
            'disputaDetalhe.php?protocolo=' . urlencode($protocolo),
            'success',
            'Parecer emitido (' . $veredito . ')! ' . $desfecho
        );
    } catch (Throwable $e) {
        redirectWith('disputaDetalhe.php?protocolo=' . urlencode($protocolo), 'error', $e->getMessage());
    }
}

header('Location: index.php');
exit;
