<?php
require_once 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['arquivo_csv'])) {
    $arquivo = $_FILES['arquivo_csv']['tmp_name'];

    if (!empty($arquivo)) {
        $handle = fopen($arquivo, "r");

        // Ignora a primeira linha (cabeçalho)
        fgetcsv($handle, 1000, ";");

        $sql = "INSERT INTO jogadores (nome, posicao, idade, altura, status) VALUES (:nome, :posicao, :idade, :altura, :status)";
        $stmt = $pdo->prepare($sql);

        $total = 0;
        while (($linha = fgetcsv($handle, 1000, ";")) !== FALSE) {
            $stmt->execute([
                ':nome'    => $linha[0],
                ':posicao' => $linha[1],
                ':idade'   => $linha[2],
                ':altura'  => $linha[3],
                ':status'  => $linha[4]
            ]);
            $total++;
        }
        fclose($handle);
        echo "Importação concluída! $total registros inseridos no banco.";
    }
}
?>
j
<h2>Teste Backend: Importar CSV/Excel</h2>
<form method="POST" enctype="multipart/form-data">
    <input type="file" name="arquivo_csv" accept=".csv" required><br><br>
    <button type="submit">Importar para o Banco</button>
</form>