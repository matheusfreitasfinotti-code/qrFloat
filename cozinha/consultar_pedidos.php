<?php

require_once '../verifica_acesso.php';
exigir_acesso(array('admin', 'cozinha'));
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

function coluna_kds($classe, $titulo, $id, $cartoes)
{
    echo '<div class="coluna-kds">';
    echo '<h2 class="' . $classe . '">' . $titulo . '</h2>';
    echo '<div id="' . $id . '" class="lista-kds">';
    if ($cartoes == '') {
        echo '<p class="texto-secundario">Nenhum pedido.</p>';
    } else {
        echo $cartoes;
    }
    echo '</div></div>';
}

$resultado = mysqli_query($conexao, "SELECT p.id, m.numero, p.status, p.data_pedido, p.observacoes, COALESCE(c.nome, '') AS cliente
    FROM pedidos p
    INNER JOIN mesas m ON m.id = p.mesa_id
    LEFT JOIN clientes c ON c.id = p.cliente_id
    WHERE p.status IN ('Pendente', 'Novo', 'Aceito', 'Preparando', 'Pronto')
    ORDER BY FIELD(p.status, 'Pendente', 'Novo', 'Aceito', 'Preparando', 'Pronto'), p.data_pedido ASC
    LIMIT 100");

if (!$resultado) {
    header('HTTP/1.1 500 Internal Server Error');
    echo '<div class="mensagem erro">Não foi possível consultar os pedidos.</div>';
    exit;
}

$cartoes_novos = '';
$cartoes_preparacao = '';
$cartoes_prontos = '';
$stmt_itens = mysqli_prepare($conexao, 'SELECT i.quantidade, pr.nome
    FROM itens_pedido i
    INNER JOIN produtos pr ON pr.id = i.produto_id
    WHERE i.pedido_id = ?
    ORDER BY i.id');

while ($pedido = mysqli_fetch_assoc($resultado)) {
    $pedido_id = (int)$pedido['id'];
    $numero_mesa = (int)$pedido['numero'];
    $itens_html = '<ul>';

    mysqli_stmt_bind_param($stmt_itens, 'i', $pedido_id);
    mysqli_stmt_execute($stmt_itens);
    mysqli_stmt_bind_result($stmt_itens, $quantidade, $nome_produto);
    while (mysqli_stmt_fetch($stmt_itens)) {
        $itens_html .= '<li>' . (int)$quantidade . ' x ' . h($nome_produto) . '</li>';
    }
    mysqli_stmt_free_result($stmt_itens);
    $itens_html .= '</ul>';

    $cartao = '<div class="cartao-kds">';
    $cartao .= '<h3>Pedido #' . $pedido_id . ' — Mesa ' . $numero_mesa . '</h3>';
    $cartao .= '<p class="data-kds">' . h($pedido['data_pedido']) . '</p>';
    if ($pedido['cliente'] != '') {
        $cartao .= '<p class="cliente-kds">Cliente: ' . h($pedido['cliente']) . '</p>';
    }
    $cartao .= $itens_html;
    if ($pedido['observacoes'] != '') {
        $cartao .= '<p class="observacao-kds">Obs.: ' . h($pedido['observacoes']) . '</p>';
    }
    $cartao .= '<p class="status-kds">Status: ' . h($pedido['status']) . '</p>';

    if ($pedido['status'] == 'Pendente' || $pedido['status'] == 'Novo') {
        $cartao .= '<button type="button" class="botao botao-verde kds-avancar" id="kds-Aceito-' . $pedido_id . '">Aceitar pedido</button>';
        $cartoes_novos .= $cartao . '</div>';
    } elseif ($pedido['status'] == 'Aceito') {
        $cartao .= '<button type="button" class="botao botao-verde kds-avancar" id="kds-Preparando-' . $pedido_id . '">Iniciar preparação</button>';
        $cartoes_novos .= $cartao . '</div>';
    } elseif ($pedido['status'] == 'Preparando') {
        $cartao .= '<button type="button" class="botao botao-verde kds-avancar" id="kds-Pronto-' . $pedido_id . '">Marcar pronto</button>';
        $cartoes_preparacao .= $cartao . '</div>';
    } else {
        $cartoes_prontos .= $cartao . '</div>';
    }
}

mysqli_free_result($resultado);
mysqli_stmt_close($stmt_itens);

coluna_kds('cabecalho-pendente', 'Novos / aceitos', 'kds-novos', $cartoes_novos);
coluna_kds('cabecalho-preparando', 'Em preparação', 'kds-preparando', $cartoes_preparacao);
coluna_kds('cabecalho-entregue', 'Prontos para entrega', 'kds-prontos', $cartoes_prontos);
