<?php
session_start();

// Trava: se não estiver logado, redireciona para o login
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Painel de Testes - Moneyball</title>
</head> 
<body>
    <h1>Bem-vindo, <?php echo $_SESSION['usuario_nome']; ?>!</h1>
    <p>Seu nível de acesso é: <strong><?php echo $_SESSION['usuario_tipo']; ?></strong></p>

    <hr>

    <h3>Menu de Operações do Backend:</h3>
    <ul>
        <?php if ($_SESSION['usuario_tipo'] === 'admin'): ?>
            <li><a href="cadastrar_usuario.php">Cadastrar Novo Usuário (Admin)</a></li>
            <li><a href="importar_excel.php">Importar Planilha CSV/Excel (Admin)</a></li>
        <?php else: ?>
            <p style="color: gray;"><em>(Recursos de cadastro e importação desativados para usuário comum)</em></p>
        <?php endif; ?>
        <li><a href="estatisticas.php">Ver Perguntas Estatísticas do Vôlei</a></li>
        <li><a href="logout.php">Sair (Logout)</a></li>
    </ul>
</body>
</html>