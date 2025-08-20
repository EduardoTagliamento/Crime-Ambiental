<?php
$servername = "localhost";
$username   = "root";     
$password   = "";         
$dbname     = "jogo";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome  = isset($_POST['nome']) ? $_POST['nome'] : null;
    $vida  = isset($_POST['vida']) ? intval($_POST['vida']) : null;
    $tempo = isset($_POST['tempo']) ? floatval($_POST['tempo']) : null; 

    if ($nome === null || $vida === null || $tempo === null) {
        echo "❌ Erro: dados inválidos. Recebido -> nome: " . var_export($nome, true) . ", vida: " . var_export($vida, true) . ", tempo: " . var_export($tempo, true);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO ranking (nome, vida, tempo) VALUES (?, ?, ?)");
    if (!$stmt) {
        echo "❌ Erro na preparação da query: " . $conn->error;
        exit;
    }

    $stmt->bind_param("sid", $nome, $vida, $tempo);

    if (!$stmt->execute()) {
        echo "❌ Erro ao executar query: " . $stmt->error;
        $stmt->close();
        exit;
    }

    $stmt->close();
    echo "✅ Resultado salvo com sucesso!";
    exit;
}

$pagina   = isset($_GET['pagina']) ? intval($_GET['pagina']) : 1;
$porPagina = 10; 
$offset   = ($pagina - 1) * $porPagina;
$sql = "SELECT * FROM ranking ORDER BY vida DESC, tempo ASC LIMIT $porPagina OFFSET $offset";
$result = $conn->query($sql);

$totalSql = "SELECT COUNT(*) as total FROM ranking";
$totalRes = $conn->query($totalSql);
$total = $totalRes->fetch_assoc()['total'];
$totalPaginas = ceil($total / $porPagina);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Ranking do Jogo</title>
    <style>
        body { font-family: Arial, sans-serif; background: #222; color: #fff; text-align: center; }
        table { margin: auto; border-collapse: collapse; width: 80%; background: #333; }
        th, td { padding: 10px; border: 1px solid #555; }
        th { background: #444; }
        tr:nth-child(even) { background: #2a2a2a; }
        .paginacao { margin-top: 20px; }
        .paginacao a { margin: 0 5px; padding: 5px 10px; background: #444; color: #fff; text-decoration: none; border-radius: 5px; }
        .paginacao a:hover { background: #666; }
    </style>
</head>
<body>
    <h1>🏆 Ranking dos Jogadores</h1>
    <table>
        <tr>
            <th>Posição</th>
            <th>Nome</th>
            <th>Vida</th>
            <th>Tempo (segundos)</th>
        </tr>
        <?php
        $posicao = $offset + 1;
        if ($result->num_rows > 0) {
            while($row = $result->fetch_assoc()) {
                // mostrar tempo com 2 casas decimais
                $tempoFormatado = number_format($row['tempo'], 2);
                echo "<tr>
                        <td>".$posicao++."</td>
                        <td>".$row['nome']."</td>
                        <td>".$row['vida']."</td>
                        <td>".$tempoFormatado."</td>
                      </tr>";
            }
        } else {
            echo "<tr><td colspan='4'>Nenhum registro encontrado</td></tr>";
        }
        ?>
    </table>

    <div class="paginacao">
        <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
            <a href="?pagina=<?php echo $i; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>
    </div>
</body>
</html>
<?php $conn->close(); ?>