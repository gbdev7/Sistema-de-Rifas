<?php
// Exemplo de conexão - Altere com os seus dados locais
$host = 'localhost';
$db   = 'nome_do_seu_banco';
$user = 'root';
$pass = ''; 

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);
} catch (PDOException $e) {
    echo "Erro na conexão: " . $e->getMessage();
}