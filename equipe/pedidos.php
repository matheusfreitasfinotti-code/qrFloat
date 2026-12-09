<?php
require_once '../verifica_acesso.php';
$perfil = exigir_acesso(array('admin','garcom'));
require_once '../funcoes.php';
$r = mysqli_query($conexao, "SELECT p.id,p.status,p.data_pedido,p.observacoes,m.numero,COALESCE(c.nome,'') AS cliente FROM pedidos p INNER JOIN mesas m ON m.id=p.mesa_id LEFT JOIN clientes c ON c.id=p.cliente_id WHERE p.status IN ('Pronto','Entregue','Preparando') ORDER BY FIELD(p.status,'Pronto','Preparando','Entregue'),p.data_pedido ASC LIMIT 100");
if ($perfil == 'admin') {
    cabecalho_admin('Pedidos para entrega', '../');
} else {
    html_inicio('Pedidos para entrega', '../');
    echo '<div class="equipe-topo"><strong>FLOAT PUB — GARÇOM</strong><span>' . h($_SESSION['funcionario_nome']) . '</span><a href="painel.php">Voltar</a><a href="logout.php">Sair</a></div><h1>Pedidos para entrega</h1>';
}
?>
<div class="bloco"><p>Pedidos prontos aparecem primeiro. Ao entregar, registre a transição nesta tela.</p><?php if (!$r || mysqli_num_rows($r) == 0) {
    ?><p class="texto-secundario">Não há pedidos aguardando entrega.</p><?php
                                                                                                          } else {
                                                                                                              while ($p = mysqli_fetch_assoc($r)) {
                                                                                                                    ?><div class="pedido-admin"><h2>Pedido #<?php echo (int)$p['id']; ?> — Mesa <?php echo (int)$p['numero']; ?></h2><p><?php echo h($p['data_pedido']); ?> | <?php echo h($p['status']); ?><?php if ($p['cliente'] != '') {
    ?> | Cliente: <?php echo h($p['cliente']); ?><?php
                                                                                                                    } ?></p><?php if ($p['observacoes'] != '') {
    ?><p>Observações: <?php echo h($p['observacoes']); ?></p><?php
                                                                                                                    } ?><ul><?php $pid = (int)$p['id'];
$si = mysqli_prepare($conexao, 'SELECT i.quantidade,pr.nome FROM itens_pedido i INNER JOIN produtos pr ON pr.id=i.produto_id WHERE i.pedido_id=?');
mysqli_stmt_bind_param($si, 'i', $pid);
mysqli_stmt_execute($si);
mysqli_stmt_bind_result($si, $q, $n); while (mysqli_stmt_fetch($si)) {
    ?><li><?php echo (int)$q; ?> x <?php echo h($n); ?></li><?php
} mysqli_stmt_close($si); ?></ul><?php if ($p['status'] == 'Pronto' || $p['status'] == 'Preparando') {
    ?><form method="post" action="atualizar_status.php"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>"><input type="hidden" name="status" value="Entregue"><input type="submit" class="botao botao-verde" value="Registrar entrega"></form><?php
} ?></div><?php
                                                                                                              }
                                                                                                          } ?></div>
<?php html_fim(); ?>
