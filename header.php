<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/domain.php';
$flash = consumeFlash();
?>
<header class="site-header">
    <h2>
        <a href="index.php">Hardplace - Your place for hardware</a>
    </h2>
    <nav class="site-nav">
        <a href="index.php">Anúncios</a>
        <a href="pedidos.php">Pedidos</a>
        <a href="disputas.php">Disputas</a>
        <a href="users.php">Usuários</a>
        <a href="addUser.php">Cadastro</a>
    </nav>
</header>
<?php if ($flash): ?>
<div class="flash-container">
    <div class="flash flash-<?= h($flash['type']) ?>">
        <?= h($flash['message']) ?>
    </div>
</div>
<?php endif; ?>
