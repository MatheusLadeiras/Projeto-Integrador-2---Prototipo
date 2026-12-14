<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/domain.php';

$modelosRes = mysqli_query($conn, "SELECT * FROM modeloshardware ORDER BY categoria, fabricante, linha_modelo");
$usuariosRes = mysqli_query($conn, "SELECT * FROM usuarios ORDER BY nome_completo");
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hardplace - Cadastro de anúncio</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/header.php'; ?>
    <div class="wrapper">
        <div class="form-wrapper">
            <h1>Cadastro de anúncio</h1>
            <p class="inline-links">
                Adicionar nova <a href="addCategoria.php">Categoria</a> ou <a href="addModelo.php">Modelo</a>?
            </p>
            <form method="POST" action="action.php">
                <label class="field-label" for="vendedor">Vendedor</label>
                <select id="vendedor" name="vendedor" required>
                    <?php while ($usuario = mysqli_fetch_assoc($usuariosRes)) : ?>
                        <option value="<?= (int)$usuario['id_usuario'] ?>">
                            <?= h($usuario['nome_completo']) ?> (<?= h($usuario['role']) ?>)
                        </option>
                    <?php endwhile; ?>
                </select>

                <label class="field-label" for="id_parte">Modelo de Hardware</label>
                <select id="id_parte" name="id_parte" required>
                    <?php while ($modelo = mysqli_fetch_assoc($modelosRes)) : ?>
                        <option value="<?= (int)$modelo['id_parte'] ?>"
                                data-mediana="<?= h($modelo['preco_mediano_historico']) ?>">
                            <?= h($modelo['fabricante']) ?> <?= h($modelo['linha_modelo']) ?> —
                            <?= h($modelo['especificacao_tecnica']) ?> (<?= h($modelo['categoria']) ?> | Mediana: <?= formatMoney($modelo['preco_mediano_historico']) ?>)
                        </option>
                    <?php endwhile; ?>
                </select>

                <label class="field-label" for="titulo">Título do Anúncio</label>
                <input id="titulo" type="text" name="titulo" placeholder="Ex.: RTX 4070 Super em perfeito estado" required>

                <label class="field-label" for="preco_venda">Preço de Venda (R$)</label>
                <input id="preco_venda" type="number" name="preco_venda" placeholder="Preço de venda" step="0.01" min="0.01" required>

                <div id="rn01-preview" class="info-box">
                    <strong>Prévia RN01 (Antiscalping):</strong>
                    Informe o preço de venda para visualizar a taxa da plataforma (base 5%; progressiva se preço &gt; 115% da mediana histórica).
                </div>

                <label class="field-label" for="estado_item">Estado de Conservação</label>
                <select id="estado_item" name="estado_item" required>
                    <option value="NOVO">Produto novo</option>
                    <option value="USADO_EXCELENTE">Produto usado excelente</option>
                    <option value="USADO_BOM">Produto usado bom</option>
                    <option value="COM_DEFEITO">Produto com defeito</option>
                </select>

                <label class="field-label" for="status">Status Inicial</label>
                <select id="status" name="status" required>
                    <option value="ATIVO" selected>Ativo</option>
                    <option value="RASCUNHO">Rascunho</option>
                    <option value="PAUSADO">Pausado</option>
                </select>

                <div class="btn-box">
                    <button type="submit" class="btn" name="addAnuncio">Anunciar</button>
                    <a href="index.php" class="btn">Cancelar</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        (function () {
            const modeloSelect = document.getElementById('id_parte');
            const precoInput = document.getElementById('preco_venda');
            const preview = document.getElementById('rn01-preview');

            function atualizarPrevia() {
                const preco = parseFloat(precoInput.value);
                const opt = modeloSelect.options[modeloSelect.selectedIndex];
                const mediana = opt ? parseFloat(opt.getAttribute('data-mediana') || '0') : 0;

                if (!preco || preco <= 0) {
                    preview.innerHTML = '<strong>Prévia RN01 (Antiscalping):</strong> Informe o preço de venda para visualizar a taxa.';
                    preview.className = 'info-box';
                    return;
                }

                let aliquota = 5.0;
                let antiscalping = false;
                if (mediana > 0 && preco > mediana * 1.15) {
                    antiscalping = true;
                    const excesso = ((preco / mediana) - 1.15) * 100.0;
                    aliquota = Math.min(30.0, Math.round((5.0 + excesso * 0.5) * 100) / 100);
                }

                const valorTaxa = Math.round(preco * (aliquota / 100.0) * 100) / 100;
                const valorLiquido = Math.round((preco - valorTaxa) * 100) / 100;

                const fmt = (v) => 'R$ ' + v.toFixed(2).replace('.', ',');
                preview.className = antiscalping ? 'info-box info-warning' : 'info-box';
                preview.innerHTML =
                    '<strong>Cálculo Automático RN01' + (antiscalping ? ' (Antiscalping Ativado!)' : '') + ':</strong><br>' +
                    'Mediana do modelo: ' + fmt(mediana) +
                    ' | Alíquota: <strong>' + aliquota.toFixed(2).replace('.', ',') + '%</strong>' +
                    ' | Taxa plataforma: ' + fmt(valorTaxa) +
                    ' | Líquido vendedor: <strong>' + fmt(valorLiquido) + '</strong>';
            }

            modeloSelect.addEventListener('change', atualizarPrevia);
            precoInput.addEventListener('input', atualizarPrevia);
        })();
    </script>
</body>
</html>
