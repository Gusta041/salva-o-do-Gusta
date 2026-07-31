<?php
// Força o PHP a exibir erros em vez de dar tela branca
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Conecta com o banco
require_once 'conexao.php';

$mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome  = $_POST['nome'] ?? '';
    $email = $_POST['email'] ?? '';
    $senha = $_POST['senha'] ?? '';
    $tipo  = $_POST['tipo'] ?? 'comum';

    if (!empty($nome) && !empty($email) && !empty($senha)) {
        // Criptografia de senha obrigatória
        $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

        try {
            $sql = "INSERT INTO usuarios (nome, email, senha, tipo) VALUES (:nome, :email, :senha, :tipo)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nome'  => $nome,
                ':email' => $email,
                ':senha' => $senha_hash,
                ':tipo'  => $tipo
            ]);
            $mensagem = "<p style='color: green;'><strong>Sucesso!</strong> Usuário cadastrado com senha criptografada.</p>";
        } catch (PDOException $e) {
            $mensagem = "<p style='color: red;'><strong>Erro no Banco:</strong> " . $e->getMessage() . "</p>";
        }
    } else {
        $mensagem = "<p style='color: orange;'>Preencha todos os campos!</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Teste Backend - Cadastrar Usuário</title>
</head>
<body>

    <h2>Teste Backend: Cadastrar Usuário</h2>

    <?php if (!empty($mensagem)) echo $mensagem; ?>

    <form method="POST">
        <label>Nome:</label><br>
        <input type="text" name="nome" required><br><br>

        <label>E-mail:</label><br>
        <input type="email" name="email" required><br><br>

        <label>Senha:</label><br>
        <input type="password" name="senha" required><br><br>

        <label>Nível de Acesso:</label><br>
        <select name="tipo">
            <option value="comum">Usuário Comum</option>
            <option value="admin">Administrador</option>
        </select><br><br>

        <button type="submit">Salvar Usuário</button>
    </form>

</body>
</html>