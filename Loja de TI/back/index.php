<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit;

$pdo = new PDO('mysql:host=localhost;dbname=LojaTI;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

function responder($dados, $status = 200) {
    http_response_code($status);
    echo json_encode($dados, JSON_UNESCAPED_UNICODE);
    exit;
}

function create($pdo) {
    $d = json_decode(file_get_contents('php://input'), true) ?? $_POST;

    if (empty($d['Nome']) || empty($d['Email'])) {
        responder(['erro' => 'Nome e Email são obrigatórios'], 400);
    }

    try {
        $stmt = $pdo->prepare('INSERT INTO Clientes (Nome, Email, Telefone, Endereco) VALUES (?, ?, ?, ?)');
        $stmt->execute([$d['Nome'], $d['Email'], $d['Telefone'] ?? null, $d['Endereco'] ?? null]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            responder(['erro' => 'E-mail já cadastrado'], 409);
        }
        responder(['erro' => 'Erro ao criar cliente'], 500);
    }

    responder(['mensagem' => 'Cliente criado', 'id' => $pdo->lastInsertId()], 201);
}

function read($pdo) {
    responder($pdo->query('SELECT * FROM Clientes')->fetchAll());
}

$rota = trim($_SERVER['PATH_INFO'] ?? '', '/');
$metodo = $_SERVER['REQUEST_METHOD'];

if ($rota === 'clientes' && $metodo === 'GET') read($pdo);
if ($rota === 'clientes/create' && $metodo === 'POST') create($pdo);

responder(['erro' => 'Rota não encontrada'], 404);