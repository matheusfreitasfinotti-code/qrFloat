<?php
require_once '../verifica_cliente.php';

$stmt_pedidos = mysqli_prepare($conexao, 'SELECT p.id, p.status, p.data_pedido, p.observacoes, m.numero
    FROM pedidos p
    INNER JOIN mesas m ON m.id = p.mesa_id
    WHERE p.cliente_id = ?
    ORDER BY p.data_pedido DESC
    LIMIT 100');
mysqli_stmt_bind_param($stmt_pedidos, 'i', $cliente_id_sessao);
mysqli_stmt_execute($stmt_pedidos);
mysqli_stmt_bind_result($stmt_pedidos, $pedido_id, $status, $data_pedido, $observacoes, $numero_mesa);

$pedidos = array();
while (mysqli_stmt_fetch($stmt_pedidos)) {
    $pedidos[] = array(
        'id' => $pedido_id,
        'status' => $status,
        'data' => $data_pedido,
        'observacoes' => $observacoes,
        'mesa' => $numero_mesa
    );
}
mysqli_stmt_close($stmt_pedidos);

html_inicio('Meus pedidos', '../');
?>
<div class="cliente-layout cliente-historico">
    <div class="cliente-cabecalho">
        <a class="cliente-logo" href="../cliente/cardapio.php">FLOAT PUB</a>
        <span>Olá, <?php echo h($_SESSION['cliente_nome']); ?></span>
    </div>

    <h1>Meus pedidos</h1>
    <p>Seu histórico e o andamento atualizado dos seus pedidos.</p>

    <div id="historico-cliente">
        <?php if (count($pedidos) == 0) { ?>
            <div class="cliente-card">
                <p>Você ainda não fez pedidos nesta conta.</p>
                <a class="botao botao-verde" href="../cliente/cardapio.php">Ver cardápio</a>
            </div>
        <?php } ?>

        <?php foreach ($pedidos as $pedido) { ?>
            <div class="cliente-card" id="pedido-cliente-<?php echo (int)$pedido['id']; ?>">
                <h2>Pedido #<?php echo (int)$pedido['id']; ?> — Mesa <?php echo (int)$pedido['mesa']; ?></h2>
                <p>
                    <?php echo h($pedido['data']); ?> —
                    <strong id="status-cliente-<?php echo (int)$pedido['id']; ?>"><?php echo h($pedido['status']); ?></strong>
                </p>
                <?php if ($pedido['observacoes'] != '') { ?>
                    <p>Observações: <?php echo h($pedido['observacoes']); ?></p>
                <?php } ?>
                <ul>
                    <?php
                    $id_pedido = (int)$pedido['id'];
                    $stmt_itens = mysqli_prepare($conexao, 'SELECT i.quantidade, i.preco_unitario, pr.nome
                        FROM itens_pedido i
                        INNER JOIN produtos pr ON pr.id = i.produto_id
                        WHERE i.pedido_id = ?');
                    mysqli_stmt_bind_param($stmt_itens, 'i', $id_pedido);
                    mysqli_stmt_execute($stmt_itens);
                    mysqli_stmt_bind_result($stmt_itens, $quantidade, $preco, $nome_produto);
                    while (mysqli_stmt_fetch($stmt_itens)) {
                        ?>
                        <li><?php echo (int)$quantidade; ?> x <?php echo h($nome_produto); ?> — <?php echo moeda($preco); ?></li>
                    <?php } ?>
                    <?php mysqli_stmt_close($stmt_itens); ?>
                </ul>
            </div>
        <?php } ?>
    </div>

    <p>
        <a href="perfil.php">Meu perfil</a> |
        <a href="logout.php">Sair</a> |
        <a href="../cliente/cardapio.php">Voltar ao cardápio</a>
    </p>
</div>
<?php html_fim(); ?>
