<?php
require_once '../verifica_sessao.php';
require_once '../conexao.php';
require_once '../funcoes.php';
$erro = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!csrf_valido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $erro = 'A sessão expirou. Atualize a página.';
    } else {
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $acao = isset($_POST['acao']) ? $_POST['acao'] : '';
        if ($acao == 'cancelar') {
            $st = mysqli_prepare($conexao, "UPDATE pedidos SET status='Cancelado' WHERE id=? AND status IN ('Pendente','Novo','Aceito','Preparando','Pronto')");
            mysqli_stmt_bind_param($st, 'i', $id);
            mysqli_stmt_execute($st);
            $n = mysqli_stmt_affected_rows($st);
            mysqli_stmt_close($st);
            flash_definir($n == 1 ? 'sucesso' : 'erro', $n == 1 ? 'Pedido cancelado.' : 'Este pedido não pode mais ser cancelado.');
            header('Location: pedidos.php');
            exit;
        }
        if ($acao == 'status') {
            $novo = isset($_POST['status']) ? $_POST['status'] : '';
            if ($novo == 'Aceito') {
                $sql = "UPDATE pedidos SET status='Aceito' WHERE id=? AND status IN ('Pendente','Novo')";
            } elseif ($novo == 'Preparando') {
                $sql = "UPDATE pedidos SET status='Preparando' WHERE id=? AND status='Aceito'";
            } elseif ($novo == 'Pronto') {
                $sql = "UPDATE pedidos SET status='Pronto' WHERE id=? AND status='Preparando'";
            } elseif ($novo == 'Entregue') {
                $sql = "UPDATE pedidos SET status='Entregue' WHERE id=? AND status='Pronto'";
            } else {
                $sql = '';
            }
            if ($sql != '') {
                $st = mysqli_prepare($conexao, $sql);
                mysqli_stmt_bind_param($st, 'i', $id);
                mysqli_stmt_execute($st);
                $n = mysqli_stmt_affected_rows($st);
                mysqli_stmt_close($st);
                flash_definir($n == 1 ? 'sucesso' : 'erro', $n == 1 ? 'Status atualizado.' : 'Transição inválida ou pedido alterado por outro usuário.');
            } else {
                flash_definir('erro', 'Status inválido.');
            } header('Location: pedidos.php');
            exit;
        }
    }
}
$estados = array('Pendente','Novo','Aceito','Preparando','Pronto','Entregue','Finalizado','Cancelado');
$status = isset($_GET['status']) ? $_GET['status'] : '';
if (!in_array($status, $estados, true)) {
    $status = '';
} $mesa_filtro = isset($_GET['mesa']) ? (int)$_GET['mesa'] : 0;
$de = isset($_GET['de']) ? $_GET['de'] : '';
$ate = isset($_GET['ate']) ? $_GET['ate'] : '';
if ($de != '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $de)) {
    $de = '';
} if ($ate != '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $ate)) {
    $ate = '';
}
$sql = "SELECT p.id,m.numero,p.status,p.data_pedido,COALESCE(SUM(i.quantidade*i.preco_unitario),0) total,COALESCE(c.nome,''),COALESCE(c.telefone,''),COALESCE(c.email,''),COALESCE(p.observacoes,'') FROM pedidos p INNER JOIN mesas m ON m.id=p.mesa_id LEFT JOIN clientes c ON c.id=p.cliente_id LEFT JOIN itens_pedido i ON i.pedido_id=p.id WHERE (?='' OR p.status=?) AND (?=0 OR m.id=?) AND (?='' OR DATE(p.data_pedido)>=?) AND (?='' OR DATE(p.data_pedido)<=?) GROUP BY p.id,m.numero,p.status,p.data_pedido,c.nome,c.telefone,c.email,p.observacoes ORDER BY p.data_pedido DESC LIMIT 200";
$st = mysqli_prepare($conexao, $sql);
mysqli_stmt_bind_param($st, 'ssiissss', $status, $status, $mesa_filtro, $mesa_filtro, $de, $de, $ate, $ate);
mysqli_stmt_execute($st);
mysqli_stmt_bind_result($st, $rid, $rmesa, $rstatus, $rdata, $rtotal, $rcliente, $rtelefone, $remail, $robs);
$pedidos = array();
while (mysqli_stmt_fetch($st)) {
    $pedidos[] = array('id' => $rid,'mesa' => $rmesa,'status' => $rstatus,'data' => $rdata,'total' => $rtotal,'cliente' => $rcliente,'telefone' => $rtelefone,'email' => $remail,'observacoes' => $robs);
} mysqli_stmt_close($st);
$mesas = mysqli_query($conexao, 'SELECT id,numero FROM mesas ORDER BY numero');
cabecalho_admin('Consulta de pedidos', '../');
flash_mostrar();
if ($erro != '') {
    echo '<div class="mensagem erro">' . h($erro) . '</div>';
}
?>
<div class="bloco"><form method="get" action="pedidos.php" class="filtro"><label>Status <select name="status"><option value="">Todos</option><?php foreach ($estados as $s) {
    ?><option value="<?php echo h($s); ?>" <?php echo $status == $s ? 'selected="selected"' : ''; ?>><?php echo h($s); ?></option><?php
                                                                                                                                             } ?></select></label><label>Mesa <select name="mesa"><option value="0">Todas</option><?php while ($m = mysqli_fetch_assoc($mesas)) {
    ?><option value="<?php echo (int)$m['id']; ?>" <?php echo $mesa_filtro == (int)$m['id'] ? 'selected="selected"' : ''; ?>><?php echo (int)$m['numero']; ?></option><?php
                                                                                                                                             } ?></select></label><label>De <input type="text" name="de" value="<?php echo h($de); ?>"></label><label>Até <input type="text" name="ate" value="<?php echo h($ate); ?>"></label><input type="submit" class="botao" value="Filtrar"></form></div>
<?php if (count($pedidos) == 0) {
    ?><div class="mensagem aviso">Nenhum pedido encontrado.</div><?php
} foreach ($pedidos as $p) {
    ?><div class="pedido-admin"><div class="pedido-admin-topo"><strong>Pedido #<?php echo (int)$p['id']; ?> — Mesa <?php echo (int)$p['mesa']; ?></strong><span class="status"><?php echo h($p['status']); ?></span></div><p><?php echo h($p['data']); ?> | Total do pedido: <strong><?php echo moeda($p['total']); ?></strong></p><p>Cliente: <strong><?php echo h($p['cliente'] != '' ? $p['cliente'] : 'Pedido legado / sem cadastro'); ?></strong><?php if ($p['telefone'] != '') {
    ?> | Telefone: <?php echo h($p['telefone']); ?><?php
    } ?><?php if ($p['email'] != '') {
    ?> | E-mail: <?php echo h($p['email']); ?><?php
    } ?></p><?php if ($p['observacoes'] != '') {
    ?><p>Observações: <?php echo h($p['observacoes']); ?></p><?php
    } ?><ul><?php $pid = (int)$p['id'];
$si = mysqli_prepare($conexao, 'SELECT i.quantidade,i.preco_unitario,pr.nome FROM itens_pedido i INNER JOIN produtos pr ON pr.id=i.produto_id WHERE i.pedido_id=?');
mysqli_stmt_bind_param($si, 'i', $pid);
mysqli_stmt_execute($si);
mysqli_stmt_bind_result($si, $qtd, $prc, $pnom); while (mysqli_stmt_fetch($si)) {
    ?><li><?php echo (int)$qtd; ?> x <?php echo h($pnom); ?> — <?php echo moeda($prc); ?> un.</li><?php
} mysqli_stmt_close($si); ?></ul>
    <?php if (in_array($p['status'], array('Pendente','Novo'), true)) {
        ?><form method="post" class="form-inline"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><input type="hidden" name="acao" value="status"><input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>"><input type="hidden" name="status" value="Aceito"><input type="submit" class="botao" value="Aceitar"></form><?php
    } elseif ($p['status'] == 'Aceito') {
        ?><form method="post" class="form-inline"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><input type="hidden" name="acao" value="status"><input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>"><input type="hidden" name="status" value="Preparando"><input type="submit" class="botao" value="Iniciar preparação"></form><?php
    } elseif ($p['status'] == 'Preparando') {
        ?><form method="post" class="form-inline"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><input type="hidden" name="acao" value="status"><input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>"><input type="hidden" name="status" value="Pronto"><input type="submit" class="botao" value="Marcar pronto"></form><?php
    } elseif ($p['status'] == 'Pronto') {
        ?><form method="post" class="form-inline"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><input type="hidden" name="acao" value="status"><input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>"><input type="hidden" name="status" value="Entregue"><input type="submit" class="botao" value="Registrar entrega"></form><?php
    } ?>
    <?php if (in_array($p['status'], array('Pendente','Novo','Aceito','Preparando','Pronto'), true)) {
        ?><form method="post" class="form-inline" onsubmit="return confirmarAcao('Cancelar este pedido?');"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><input type="hidden" name="acao" value="cancelar"><input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>"><input type="submit" class="botao botao-alerta" value="Cancelar pedido"></form><?php
    } ?>
</div>
<?php } ?>
<?php html_fim(); ?>
