<?php

require_once '../verifica_cliente.php';
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

$stmt = mysqli_prepare($conexao, 'SELECT id, status
    FROM pedidos
    WHERE cliente_id = ?
    ORDER BY data_pedido DESC
    LIMIT 100');
mysqli_stmt_bind_param($stmt, 'i', $cliente_id_sessao);
mysqli_stmt_execute($stmt);
mysqli_stmt_bind_result($stmt, $pedido_id, $status_pedido);

while (mysqli_stmt_fetch($stmt)) {
    echo '<span id="status-cliente-' . (int)$pedido_id . '">';
    echo h($status_pedido);
    echo '</span>';
}

mysqli_stmt_close($stmt);
