<?php

require_once '../conexao.php';
require_once '../funcoes.php';
header('Content-Type: text/html; charset=utf-8');

$token = isset($_GET['token']) ? trim($_GET['token']) : '';
$stmt_mesa = mysqli_prepare($conexao, 'SELECT id FROM mesas WHERE token = ? AND status = 1 LIMIT 1');
mysqli_stmt_bind_param($stmt_mesa, 's', $token);
mysqli_stmt_execute($stmt_mesa);
mysqli_stmt_bind_result($stmt_mesa, $mesa_id);
$mesa_valida = mysqli_stmt_fetch($stmt_mesa);
mysqli_stmt_close($stmt_mesa);

if (!$mesa_valida) {
    header('HTTP/1.1 403 Forbidden');
    echo '<div class="cliente-mensagem cliente-erro">Mesa inválida ou inativa.</div>';
    exit;
}

$config_query = mysqli_query($conexao, 'SELECT funcionando FROM configuracoes WHERE id = 1');
$configuracao = $config_query ? mysqli_fetch_assoc($config_query) : false;
$estabelecimento_aberto = !$configuracao || (int)$configuracao['funcionando'] == 1;

$resultado = mysqli_query($conexao, 'SELECT p.id, p.nome, p.descricao, p.preco, p.imagem
    FROM produtos p
    INNER JOIN categorias c ON c.id = p.categoria_id
    WHERE p.disponivel = 1 AND c.status = 1
    ORDER BY c.ordem, c.nome, p.nome');

if (!$resultado) {
    header('HTTP/1.1 500 Internal Server Error');
    echo '<div class="cliente-mensagem cliente-erro">Não foi possível consultar os produtos.</div>';
    exit;
}

echo '<div class="cliente-grade">';
$tem_produtos = false;
while ($produto = mysqli_fetch_assoc($resultado)) {
    $tem_produtos = true;
    $imagem = $produto['imagem'] != '' ? '../' . $produto['imagem'] : '../imagens/produtos/placeholder.jpg';
    echo '<div class="produto-card cliente-produto">';
    echo '<img class="produto-foto" src="' . h($imagem) . '" alt="' . h($produto['nome']) . '">';
    echo '<div class="produto-info">';
    echo '<h3 class="nome-produto">' . h($produto['nome']) . '</h3>';
    echo '<p>' . h($produto['descricao']) . '</p>';
    echo '<div class="produto-rodape"><strong class="valor-produto">' . moeda($produto['preco']) . '</strong>';
    if ($estabelecimento_aberto) {
        echo '<button type="button" class="botao botao-verde adicionar" id="adicionar-' . (int)$produto['id'] . '">Adicionar</button>';
    } else {
        echo '<button type="button" class="botao botao-verde adicionar" disabled="disabled">Indisponível</button>';
    }
    echo '</div></div></div>';
}
mysqli_free_result($resultado);
echo '</div>';

if (!$tem_produtos) {
    echo '<p class="cliente-mensagem cliente-aviso">Não há produtos disponíveis no momento.</p>';
}
