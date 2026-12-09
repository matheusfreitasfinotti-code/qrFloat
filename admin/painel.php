<?php
require_once '../verifica_sessao.php';
require_once '../conexao.php';
require_once '../funcoes.php';
$totais = array('mesas' => 0,'disponiveis' => 0,'ocupadas' => 0,'produtos' => 0,'recebidos' => 0,'aguardando' => 0,'preparando' => 0,'prontos' => 0,'entregues' => 0);
$r = mysqli_query($conexao, 'SELECT COUNT(*) n FROM mesas WHERE status=1');
if ($r) {
    $totais['mesas'] = (int)mysqli_fetch_assoc($r)['n'];
}
$r = mysqli_query($conexao, 'SELECT COUNT(*) n FROM produtos WHERE disponivel=1');
if ($r) {
    $totais['produtos'] = (int)mysqli_fetch_assoc($r)['n'];
}
$r = mysqli_query($conexao, "SELECT SUM(status IN ('Pendente','Novo','Aceito')) aguardando,SUM(status IN ('Preparando')) preparando,SUM(status='Pronto') prontos,SUM(status='Entregue') entregues,SUM(DATE(data_pedido)=CURDATE()) recebidos FROM pedidos");
if ($r) {
    $a = mysqli_fetch_assoc($r);
    foreach (array('aguardando','preparando','prontos','entregues','recebidos') as $k) {
        $totais[$k] = (int)$a[$k];
    }
}
$r = mysqli_query($conexao, "SELECT COUNT(DISTINCT mesa_id) n FROM atendimentos WHERE status IN ('Ocupada','Aguardando liberacao')");
if ($r) {
    $totais['ocupadas'] = (int)mysqli_fetch_assoc($r)['n'];
} $totais['disponiveis'] = max(0, $totais['mesas'] - $totais['ocupadas']);
$recentes = mysqli_query($conexao, "SELECT p.id,p.status,p.data_pedido,m.numero,COALESCE(c.nome,'') cliente FROM pedidos p INNER JOIN mesas m ON m.id=p.mesa_id LEFT JOIN clientes c ON c.id=p.cliente_id ORDER BY p.data_pedido DESC LIMIT 8");
cabecalho_admin('Painel administrativo', '../');
flash_mostrar();
?>
<p class="texto-secundario">Resumo atualizado diretamente do banco de dados. Pedidos recebidos considera o dia de hoje.</p><div class="indicadores">
<div class="indicador"><span>Pedidos recebidos hoje</span><strong><?php echo $totais['recebidos']; ?></strong></div><div class="indicador status-pendente"><span>Aguardando</span><strong><?php echo $totais['aguardando']; ?></strong></div><div class="indicador status-preparando"><span>Em preparação</span><strong><?php echo $totais['preparando']; ?></strong></div><div class="indicador status-entregue"><span>Prontos</span><strong><?php echo $totais['prontos']; ?></strong></div><div class="indicador"><span>Mesas ocupadas</span><strong><?php echo $totais['ocupadas']; ?></strong></div><div class="indicador"><span>Mesas disponíveis</span><strong><?php echo $totais['disponiveis']; ?></strong></div><div class="indicador"><span>Produtos disponíveis</span><strong><?php echo $totais['produtos']; ?></strong></div>
</div><div class="painel-links"><h2>Acesso rápido</h2><a class="atalho" href="mesas.php">Gerenciar mesas</a><a class="atalho" href="categorias.php">Gerenciar categorias</a><a class="atalho" href="produtos.php">Gerenciar produtos</a><a class="atalho" href="pedidos.php">Consultar pedidos</a><a class="atalho" href="funcionarios.php">Gerenciar equipe</a><a class="atalho" href="configuracoes.php">Configurações</a><a class="atalho" href="../cozinha/kds.php">Abrir cozinha</a><a class="atalho" href="../equipe/mesas.php">Atendimentos e pagamentos</a><a class="atalho" href="relatorios.php">Relatórios</a></div>
<div class="bloco"><h2>Atividade recente</h2><?php if (!$recentes || mysqli_num_rows($recentes) == 0) {
    ?><p>Não há pedidos registrados.</p><?php
                                             } else {
                                                    ?><div class="tabela-rolagem"><table><tr><th>Pedido</th><th>Mesa</th><th>Cliente</th><th>Status</th><th>Recebido</th></tr><?php while ($p = mysqli_fetch_assoc($recentes)) {
    ?><tr><td>#<?php echo (int)$p['id']; ?></td><td><?php echo (int)$p['numero']; ?></td><td><?php echo h($p['cliente'] != '' ? $p['cliente'] : '—'); ?></td><td><?php echo h($p['status']); ?></td><td><?php echo h($p['data_pedido']); ?></td></tr><?php
                                                    } ?></table></div><?php
                                             } ?></div>
<?php html_fim(); ?>
