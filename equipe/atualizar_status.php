<?php

require_once '../verifica_acesso.php';
exigir_acesso(array('admin','garcom'));
if ($_SERVER['REQUEST_METHOD'] != 'POST' || !csrf_valido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
    flash_definir('erro', 'A sessão expirou ou a requisição não é válida.');
    header('Location: pedidos.php');
    exit;
}
$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$st = mysqli_prepare($conexao, "UPDATE pedidos SET status='Entregue' WHERE id=? AND status IN ('Pronto','Preparando')");
mysqli_stmt_bind_param($st, 'i', $id);
$ok = mysqli_stmt_execute($st) && mysqli_stmt_affected_rows($st) == 1;
mysqli_stmt_close($st);
flash_definir($ok ? 'sucesso' : 'erro', $ok ? 'Entrega registrada.' : 'O pedido mudou de status ou não está pronto.');
header('Location: pedidos.php');
exit;
