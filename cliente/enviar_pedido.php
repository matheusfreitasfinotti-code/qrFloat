<?php

require_once '../conexao.php';
require_once '../funcoes.php';
iniciar_sessao_qr();

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

function resposta_pedido($mensagem, $classe, $codigo)
{
    if ($codigo == 401) {
        header('HTTP/1.1 401 Unauthorized');
    } elseif ($codigo == 403) {
        header('HTTP/1.1 403 Forbidden');
    } elseif ($codigo == 405) {
        header('HTTP/1.1 405 Method Not Allowed');
    } elseif ($codigo == 409) {
        header('HTTP/1.1 409 Conflict');
    } elseif ($codigo == 500) {
        header('HTTP/1.1 500 Internal Server Error');
    } elseif ($codigo == 400) {
        header('HTTP/1.1 400 Bad Request');
    }

    echo '<div class="cliente-mensagem ' . h($classe) . '">' . h($mensagem) . '</div>';
    exit;
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    resposta_pedido('Método não permitido.', 'cliente-erro', 405);
}

if (!csrf_valido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
    resposta_pedido('A sessão expirou. Atualize o cardápio e tente novamente.', 'cliente-erro', 403);
}

$token_mesa = isset($_POST['token']) ? trim($_POST['token']) : '';
$observacoes = isset($_POST['observacoes']) && is_string($_POST['observacoes']) ? trim($_POST['observacoes']) : '';
$ids_produtos = isset($_POST['produto_id']) ? $_POST['produto_id'] : array();
$quantidades = isset($_POST['quantidade']) ? $_POST['quantidade'] : array();

if ($token_mesa == '' || strlen($token_mesa) > 64) {
    resposta_pedido('Mesa inválida.', 'cliente-erro', 400);
}
if (strlen($observacoes) > 1000) {
    resposta_pedido('As observações devem ter no máximo 1000 caracteres.', 'cliente-erro', 400);
}
if (
    !is_array($ids_produtos) || !is_array($quantidades) ||
    count($ids_produtos) < 1 || count($ids_produtos) > 30 ||
    count($ids_produtos) != count($quantidades)
) {
    resposta_pedido('O carrinho está vazio ou contém itens inválidos.', 'cliente-erro', 400);
}

$itens_normalizados = array();
foreach ($ids_produtos as $indice => $valor_id) {
    if (!isset($quantidades[$indice]) || !is_scalar($valor_id) || !is_scalar($quantidades[$indice])) {
        resposta_pedido('Há um item inválido no pedido.', 'cliente-erro', 400);
    }

    $valor_quantidade = (string)$quantidades[$indice];
    $valor_id = (string)$valor_id;
    if (!preg_match('/^[0-9]+$/', $valor_id) || !preg_match('/^[0-9]+$/', $valor_quantidade)) {
        resposta_pedido('O produto ou a quantidade não é válido.', 'cliente-erro', 400);
    }

    $id_produto = (int)$valor_id;
    $quantidade = (int)$valor_quantidade;
    if ($id_produto < 1 || $quantidade < 1 || $quantidade > 50) {
        resposta_pedido('Quantidade ou produto inválido.', 'cliente-erro', 400);
    }

    if (!isset($itens_normalizados[$id_produto])) {
        $itens_normalizados[$id_produto] = 0;
    }
    $itens_normalizados[$id_produto] += $quantidade;
    if ($itens_normalizados[$id_produto] > 50) {
        resposta_pedido('Quantidade máxima por produto: 50.', 'cliente-erro', 400);
    }
}

if (empty($itens_normalizados)) {
    resposta_pedido('O carrinho está vazio.', 'cliente-erro', 400);
}

if (empty($_SESSION['cliente_id'])) {
    $stmt_mesa = mysqli_prepare($conexao, 'SELECT id FROM mesas WHERE token = ? AND status = 1 LIMIT 1');
    mysqli_stmt_bind_param($stmt_mesa, 's', $token_mesa);
    mysqli_stmt_execute($stmt_mesa);
    mysqli_stmt_bind_result($stmt_mesa, $mesa_encontrada);
    $mesa_valida = mysqli_stmt_fetch($stmt_mesa);
    mysqli_stmt_close($stmt_mesa);

    if (!$mesa_valida) {
        resposta_pedido('A mesa está inativa ou não foi localizada.', 'cliente-erro', 400);
    }

    $_SESSION['pedido_pendente'] = array(
        'token' => $token_mesa,
        'itens' => $itens_normalizados,
        'observacoes' => $observacoes
    );
    resposta_pedido('Entre ou crie uma conta para confirmar o pedido.', 'cliente-aviso', 401);
}

$cliente_id = (int)$_SESSION['cliente_id'];
$stmt_cliente = mysqli_prepare($conexao, 'SELECT id FROM clientes WHERE id = ? AND ativo = 1 LIMIT 1');
mysqli_stmt_bind_param($stmt_cliente, 'i', $cliente_id);
mysqli_stmt_execute($stmt_cliente);
mysqli_stmt_bind_result($stmt_cliente, $cliente_encontrado);
$cliente_ativo = mysqli_stmt_fetch($stmt_cliente);
mysqli_stmt_close($stmt_cliente);

if (!$cliente_ativo) {
    unset($_SESSION['cliente_id']);
    unset($_SESSION['cliente_nome']);
    $_SESSION['pedido_pendente'] = array(
        'token' => $token_mesa,
        'itens' => $itens_normalizados,
        'observacoes' => $observacoes
    );
    resposta_pedido('Entre novamente para confirmar o pedido.', 'cliente-aviso', 401);
}

$config_query = mysqli_query($conexao, 'SELECT funcionando FROM configuracoes WHERE id = 1');
$configuracao = $config_query ? mysqli_fetch_assoc($config_query) : false;
if ($configuracao && !(int)$configuracao['funcionando']) {
    resposta_pedido('O estabelecimento está fechado para novos pedidos.', 'cliente-erro', 409);
}

mysqli_autocommit($conexao, false);

$stmt_mesa = mysqli_prepare($conexao, 'SELECT id FROM mesas WHERE token = ? AND status = 1 LIMIT 1 FOR UPDATE');
mysqli_stmt_bind_param($stmt_mesa, 's', $token_mesa);
mysqli_stmt_execute($stmt_mesa);
mysqli_stmt_bind_result($stmt_mesa, $mesa_id);
$mesa_valida = mysqli_stmt_fetch($stmt_mesa);
mysqli_stmt_close($stmt_mesa);

if (!$mesa_valida) {
    mysqli_rollback($conexao);
    mysqli_autocommit($conexao, true);
    resposta_pedido('A mesa está inativa ou não foi localizada.', 'cliente-erro', 409);
}

$stmt_atendimento = mysqli_prepare($conexao, "SELECT id, status FROM atendimentos WHERE mesa_id = ? AND status IN ('Ocupada', 'Aguardando liberacao') ORDER BY id DESC LIMIT 1 FOR UPDATE");
mysqli_stmt_bind_param($stmt_atendimento, 'i', $mesa_id);
mysqli_stmt_execute($stmt_atendimento);
mysqli_stmt_bind_result($stmt_atendimento, $atendimento_id, $status_atendimento);
$tem_atendimento = mysqli_stmt_fetch($stmt_atendimento);
mysqli_stmt_close($stmt_atendimento);

if ($tem_atendimento && $status_atendimento == 'Aguardando liberacao') {
    mysqli_rollback($conexao);
    mysqli_autocommit($conexao, true);
    resposta_pedido('A mesa está aguardando encerramento pela equipe. Chame um funcionário.', 'cliente-erro', 409);
}

if (!$tem_atendimento) {
    $stmt_novo_atendimento = mysqli_prepare($conexao, "INSERT INTO atendimentos (mesa_id, status) VALUES (?, 'Ocupada')");
    mysqli_stmt_bind_param($stmt_novo_atendimento, 'i', $mesa_id);
    if (!mysqli_stmt_execute($stmt_novo_atendimento)) {
        mysqli_stmt_close($stmt_novo_atendimento);
        mysqli_rollback($conexao);
        mysqli_autocommit($conexao, true);
        resposta_pedido('Não foi possível iniciar o atendimento da mesa.', 'cliente-erro', 500);
    }
    $atendimento_id = mysqli_insert_id($conexao);
    mysqli_stmt_close($stmt_novo_atendimento);
}

$itens_validados = array();
$stmt_produto = mysqli_prepare($conexao, 'SELECT p.nome, p.preco
    FROM produtos p
    INNER JOIN categorias c ON c.id = p.categoria_id
    WHERE p.id = ? AND p.disponivel = 1 AND c.status = 1
    LIMIT 1');
mysqli_stmt_bind_result($stmt_produto, $nome_produto, $preco_produto);

foreach ($itens_normalizados as $id_produto => $quantidade) {
    $id_consulta = (int)$id_produto;
    mysqli_stmt_bind_param($stmt_produto, 'i', $id_consulta);
    mysqli_stmt_execute($stmt_produto);

    if (!mysqli_stmt_fetch($stmt_produto)) {
        mysqli_stmt_free_result($stmt_produto);
        mysqli_stmt_close($stmt_produto);
        mysqli_rollback($conexao);
        mysqli_autocommit($conexao, true);
        resposta_pedido('Um produto não está mais disponível. Atualize o cardápio.', 'cliente-erro', 409);
    }

    $itens_validados[] = array(
        'id' => (int)$id_produto,
        'quantidade' => (int)$quantidade,
        'preco' => (string)$preco_produto
    );
    mysqli_stmt_free_result($stmt_produto);
}
mysqli_stmt_close($stmt_produto);

$stmt_pedido = mysqli_prepare($conexao, "INSERT INTO pedidos (mesa_id, cliente_id, atendimento_id, status, observacoes) VALUES (?, ?, ?, 'Novo', ?)");
mysqli_stmt_bind_param($stmt_pedido, 'iiis', $mesa_id, $cliente_id, $atendimento_id, $observacoes);
if (!mysqli_stmt_execute($stmt_pedido)) {
    mysqli_stmt_close($stmt_pedido);
    mysqli_rollback($conexao);
    mysqli_autocommit($conexao, true);
    resposta_pedido('Não foi possível registrar o pedido.', 'cliente-erro', 500);
}
$pedido_id = mysqli_insert_id($conexao);
mysqli_stmt_close($stmt_pedido);

$stmt_item = mysqli_prepare($conexao, 'INSERT INTO itens_pedido (pedido_id, produto_id, quantidade, preco_unitario) VALUES (?, ?, ?, ?)');
foreach ($itens_validados as $item) {
    $id_produto = $item['id'];
    $quantidade = $item['quantidade'];
    $preco = $item['preco'];

    mysqli_stmt_bind_param($stmt_item, 'iiis', $pedido_id, $id_produto, $quantidade, $preco);
    if (!mysqli_stmt_execute($stmt_item)) {
        mysqli_stmt_close($stmt_item);
        mysqli_rollback($conexao);
        mysqli_autocommit($conexao, true);
        resposta_pedido('Não foi possível registrar os itens do pedido.', 'cliente-erro', 500);
    }
}
mysqli_stmt_close($stmt_item);

if (!mysqli_commit($conexao)) {
    mysqli_rollback($conexao);
    mysqli_autocommit($conexao, true);
    resposta_pedido('Não foi possível confirmar o pedido.', 'cliente-erro', 500);
}

mysqli_autocommit($conexao, true);
unset($_SESSION['pedido_pendente']);
header('HTTP/1.1 200 OK');
echo '<div class="cliente-mensagem cliente-sucesso">';
echo 'Pedido enviado à equipe. Pedido #' . (int)$pedido_id . '. ';
echo '<a href="../clientes/pedidos.php">Acompanhar em Meus pedidos</a>.';
echo '</div>';
