<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/domain.php';

$query = mysqli_query($conn, "SELECT * FROM usuarios ORDER BY id_usuario ASC");
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hardplace - Usuários</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php include __DIR__ . '/header.php'; ?>
    <div class="container">
        <div class="page-header">
            <h1>Lista de usuários</h1>
            <a class="action" href="addUser.php">+ Novo Usuário</a>
        </div>

        <?php if (!$query || mysqli_num_rows($query) === 0): ?>
            <div class="empty-state">Nenhum usuário cadastrado.</div>
        <?php else: ?>
        <table>
            <tr>
                <th>#</th>
                <th>CPF</th>
                <th>Email</th>
                <th>Nome Completo</th>
                <th>Saldo Disponível</th>
                <th>Saldo Bloqueado</th>
                <th>Reputação</th>
                <th>Perfil</th>
                <th>Creditar Saldo</th>
                <th>Ações</th>
            </tr>
            <?php
            $no = 1;
            while ($usuarios = mysqli_fetch_assoc($query)) : ?>
            <tr>
                <td><?= $no++ ?></td>
                <td><?= h($usuarios['cpf']) ?></td>
                <td><?= h($usuarios['email']) ?></td>
                <td><?= h($usuarios['nome_completo']) ?></td>
                <td><strong><?= formatMoney($usuarios['saldo_disponivel']) ?></strong></td>
                <td><?= formatMoney($usuarios['saldo_bloqueado']) ?></td>
                <td><?= number_format((float)$usuarios['reputacao_vendas'], 1, ',', '.') ?></td>
                <td>
                    <span class="badge <?= $usuarios['role'] === 'ADMIN' ? 'badge-info' : 'badge-neutral' ?>">
                        <?= h($usuarios['role']) ?>
                    </span>
                </td>
                <td>
                    <form method="POST" action="action.php" class="inline-form">
                        <input type="hidden" name="id_usuario" value="<?= (int)$usuarios['id_usuario'] ?>">
                        <input type="number" name="valor" step="0.01" min="0.01" placeholder="R$" required>
                        <button type="submit" name="creditarSaldo" class="action btn-success">+ Creditar</button>
                    </form>
                </td>
                <td class="actions-cell">
                    <a class="action" href="editUser.php?id=<?= (int)$usuarios['id_usuario'] ?>">Edit</a>
                    <a href="action.php?id=<?= (int)$usuarios['id_usuario'] ?>" class="action btn-delete"
                       onclick="return confirm('Tem certeza que deseja deletar esse usuário?')">Delete</a>
                </td>
            </tr>
            <?php endwhile; ?>
        </table>
        <?php endif; ?>
    </div>
</body>
</html>
