<?php

$host_bd = 'localhost';
$usuario_bd = 'root';
$senha_bd = '';
$nome_bd = 'qr_float';

$conexao = mysqli_connect($host_bd, $usuario_bd, $senha_bd, $nome_bd);
if (!$conexao) {
    error_log('QR Float: falha de conexão MySQL: ' . mysqli_connect_error());
    header('HTTP/1.1 500 Internal Server Error');
    die('Não foi possível conectar ao banco de dados. Confira conexao.php e importe banco.sql.');
}
if (!mysqli_set_charset($conexao, 'utf8')) {
    error_log('QR Float: não foi possível configurar charset UTF-8.');
}
