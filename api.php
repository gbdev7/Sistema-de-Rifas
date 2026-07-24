<?php
header("Content-Type: application/json");
require_once "conexao.php";

$acao = $_GET['acao'] ?? '';
$email_admin_definido = "admin@hotmail.com";

// 1. CADASTRO DE USUÁRIO
if ($acao == 'cadastro') {
    $dados = json_decode(file_get_contents("php://input"), true);
    $nome = $dados['nome'] ?? '';
    $cpf = $dados['cpf'] ?? '';
    $email = $dados['email'] ?? '';
    $senha = $dados['senha'] ?? '';

    if (empty($nome) || empty($cpf) || empty($email) || empty($senha)) {
        echo json_encode(["sucesso" => false, "mensagem" => "Todos os campos são obrigatórios."]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        echo json_encode(["sucesso" => false, "mensagem" => "Este e-mail já está sendo utilizado por outra conta."]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE cpf = ?");
    $stmt->execute([$cpf]);
    if ($stmt->fetch()) {
        echo json_encode(["sucesso" => false, "mensagem" => "Este CPF já está cadastrado no sistema."]);
        exit;
    }

    $tipo = ($email === $email_admin_definido) ? 'admin' : 'cliente';

    $stmtInsert = $pdo->prepare("INSERT INTO usuarios (nome, cpf, email, senha, tipo) VALUES (?, ?, ?, ?, ?)");
    $stmtInsert->execute([$nome, $cpf, $email, $senha, $tipo]);

    echo json_encode(["sucesso" => true, "mensagem" => "Conta criada com total sucesso!"]);
}

// 2. LOGIN NO SISTEMA
if ($acao == 'login') {
    $dados = json_decode(file_get_contents("php://input"), true);
    $email = $dados['email'] ?? '';
    $senha = $dados['senha'] ?? '';

    $stmt = $pdo->prepare("SELECT id_usuario, nome, email, tipo FROM usuarios WHERE email = ? AND senha = ?");
    $stmt->execute([$email, $senha]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($usuario) {
        if ($usuario['email'] === $email_admin_definido && $usuario['tipo'] !== 'admin') {
            $pdo->query("UPDATE usuarios SET tipo = 'admin' WHERE email = '$email_admin_definido'");
            $usuario['tipo'] = 'admin';
        }
        echo json_encode(["sucesso" => true, "usuario" => $usuario]);
    } else {
        echo json_encode(["sucesso" => false, "mensagem" => "E-mail ou senha incorretos."]);
    }
}

// 3. BUSCAR STATUS DA RIFA ATIVA
if ($acao == 'buscar_status') {
    $stmt = $pdo->query("SELECT * FROM rifas WHERE status = 'ativo' ORDER BY id_rifa DESC LIMIT 1");
    $rifa = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$rifa) {
        echo json_encode(["rifa" => null, "numeros_comprados" => []]);
        exit;
    }

    $stmtNumeros = $pdo->prepare("SELECT numero_escolhido FROM bilhetes WHERE id_rifa = ?");
    $stmtNumeros->execute([$rifa['id_rifa']]);
    $numeros = $stmtNumeros->fetchAll(PDO::FETCH_COLUMN);

    echo json_encode([
        "rifa" => $rifa,
        "numeros_comprados" => array_map('intval', $numeros)
    ]);
}

// 4. COMPRAR/RESERVAR NÚMEROS
if ($acao == 'comprar') {
    $dados = json_decode(file_get_contents("php://input"), true);
    $id_rifa = $dados['id_rifa'] ?? null;
    $id_usuario = $dados['id_usuario'] ?? null;
    $numeros = $dados['numeros'] ?? [];

    if (!$id_rifa || !$id_usuario || empty($numeros)) {
        echo json_encode(["sucesso" => false, "mensagem" => "Sua sessão expirou ou dados inválidos."]);
        exit;
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO bilhetes (id_rifa, id_usuario, numero_escolhido) VALUES (?, ?, ?)");
        
        foreach ($numeros as $numero) {
            $stmt->execute([$id_rifa, $id_usuario, $numero]);
        }
        $pdo->commit();
        echo json_encode(["sucesso" => true, "mensagem" => "Números comprados com sucesso!"]);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(["sucesso" => false, "mensagem" => "Opa! Um dos números selecionados acabou de ser escolhido por outro usuário."]);
    }
}

// 5. ADMIN: CRIAR RIFA
if ($acao == 'criar_rifa') {
    $dados = json_decode(file_get_contents("php://input"), true);
    $nome_premio = $dados['nome_premio'] ?? '';

    if (empty($nome_premio)) {
        echo json_encode(["sucesso" => false, "mensagem" => "Nome do prêmio é obrigatório."]);
        exit;
    }

    $pdo->query("UPDATE rifas SET status = 'sorteado' WHERE status = 'ativo'");
    $stmt = $pdo->prepare("INSERT INTO rifas (nome_premio, valor_numero) VALUES (?, 10.00)");
    $stmt->execute([$nome_premio]);

    echo json_encode(["sucesso" => true, "mensagem" => "Nova rifa criada!"]);
}

// 6. ADMIN: SORTEAR (ATUALIZADO COM INFO DO GANHADOR E COTAS)
if ($acao == 'sortear') {
    $dados = json_decode(file_get_contents("php://input"), true);
    $id_rifa = $dados['id_rifa'] ?? null;

    // Busca todos os bilhetes vendidos com os dados dos usuários
    $stmtBilhetes = $pdo->prepare("
        SELECT b.numero_escolhido, b.id_usuario, u.nome 
        FROM bilhetes b 
        INNER JOIN usuarios u ON b.id_usuario = u.id_usuario 
        WHERE b.id_rifa = ?
    ");
    $stmtBilhetes->execute([$id_rifa]);
    $bilhetes = $stmtBilhetes->fetchAll(PDO::FETCH_ASSOC);

    if (empty($bilhetes)) {
        echo json_encode(["sucesso" => false, "mensagem" => "Ninguém comprou números para esta rifa ainda!"]);
        exit;
    }

    // Seleciona um bilhete vencedor aleatório
    $bilheteGanhador = $bilhetes[array_rand($bilhetes)];
    $vencedorNumero = $bilheteGanhador['numero_escolhido'];
    $idVencedor = $bilheteGanhador['id_usuario'];
    $nomeVencedor = $bilheteGanhador['nome'];

    // Conta quantos bilhetes no total ESSE usuário comprou NESSA rifa específica
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM bilhetes WHERE id_rifa = ? AND id_usuario = ?");
    $stmtCount->execute([$id_rifa, $idVencedor]);
    $totalCotas = $stmtCount->fetchColumn();

    // Atualiza o número sorteado na tabela de rifas
    $stmtUpdate = $pdo->prepare("UPDATE rifas SET numero_sorteado = ? WHERE id_rifa = ?");
    $stmtUpdate->execute([$vencedorNumero, $id_rifa]);

    echo json_encode([
        "sucesso" => true, 
        "vencedor" => $vencedorNumero,
        "nome_ganhador" => $nomeVencedor,
        "total_cotas" => $totalCotas
    ]);
}
?>