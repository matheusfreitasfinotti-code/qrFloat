<?php
require_once '../verifica_acesso.php';
$perfil = exigir_acesso(array('admin','garcom'));
require_once '../funcoes.php';

function valor_centavos_pagamento($valor)
{
    $valor = str_replace(',', '.', trim((string)$valor));
    if (!preg_match('/^[0-9]+(\.[0-9]{1,2})?$/', $valor)) {
        return 0;
    }
    $partes = explode('.', $valor);
    $centavos = isset($partes[1]) ? str_pad($partes[1], 2, '0') : '00';
    return ((int)$partes[0]) * 100 + (int)substr($centavos, 0, 2);
}
function decimal_centavos_pagamento($centavos)
{
    return sprintf('%d.%02d', (int)floor($centavos / 100), (int)($centavos % 100));
}
function redirecionar_pagamentos($id)
{
    $url = 'pagamentos.php';
    if ((int)$id > 0) {
        $url .= '?atendimento=' . (int)$id;
    }
    header('Location: ' . $url);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $atendimento_id = isset($_POST['atendimento_id']) ? (int)$_POST['atendimento_id'] : 0;
    if (!csrf_valido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        flash_definir('erro', 'A sessão expirou.');
        redirecionar_pagamentos($atendimento_id);
    }
    $pedido_id = isset($_POST['pedido_id']) ? (int)$_POST['pedido_id'] : 0;
    $valor_centavos = valor_centavos_pagamento(isset($_POST['valor']) ? $_POST['valor'] : '');
    $forma = isset($_POST['forma']) ? $_POST['forma'] : '';
    $erro = '';
    if ($atendimento_id < 1 || $pedido_id < 1 || $valor_centavos < 1 || !in_array($forma, array('Dinheiro','Cartao','Pix'), true)) {
        $erro = 'Informe pedido, valor positivo e forma de pagamento válida.';
    }
    if ($erro == '') {
        mysqli_autocommit($conexao, false);
        $at = mysqli_prepare($conexao, 'SELECT status FROM atendimentos WHERE id=? FOR UPDATE');
        mysqli_stmt_bind_param($at, 'i', $atendimento_id);
        mysqli_stmt_execute($at);
        mysqli_stmt_bind_result($at, $status_atendimento);
        $at_ok = mysqli_stmt_fetch($at);
        mysqli_stmt_close($at);
        if (!$at_ok || $status_atendimento != 'Aguardando liberacao') {
            $erro = 'O atendimento não está aguardando pagamento ou já foi encerrado.';
        }
        $ord = mysqli_prepare($conexao, 'SELECT status FROM pedidos WHERE id=? AND atendimento_id=? FOR UPDATE');
        mysqli_stmt_bind_param($ord, 'ii', $pedido_id, $atendimento_id);
        mysqli_stmt_execute($ord);
        mysqli_stmt_bind_result($ord, $status_pedido);
        $ord_ok = mysqli_stmt_fetch($ord);
        mysqli_stmt_close($ord);
        if (!$ord_ok || $status_pedido != 'Entregue') {
            $erro = 'O pedido não está disponível para pagamento.';
        }
        if ($erro == '') {
            $tot = mysqli_prepare($conexao, 'SELECT COALESCE(SUM(quantidade*preco_unitario),0) FROM itens_pedido WHERE pedido_id=?');
            mysqli_stmt_bind_param($tot, 'i', $pedido_id);
            mysqli_stmt_execute($tot);
            mysqli_stmt_bind_result($tot, $total_db);
            mysqli_stmt_fetch($tot);
            mysqli_stmt_close($tot);
            $pag = mysqli_prepare($conexao, "SELECT COALESCE(SUM(pp.valor_aplicado),0) FROM pagamentos_pedidos pp INNER JOIN pagamentos pg ON pg.id=pp.pagamento_id WHERE pp.pedido_id=? AND pg.status='Registrado'");
            mysqli_stmt_bind_param($pag, 'i', $pedido_id);
            mysqli_stmt_execute($pag);
            mysqli_stmt_bind_result($pag, $pago_db);
            mysqli_stmt_fetch($pag);
            mysqli_stmt_close($pag);
            $total_centavos = valor_centavos_pagamento($total_db);
            $pago_centavos = valor_centavos_pagamento($pago_db);
            $saldo = $total_centavos - $pago_centavos;
            if ($valor_centavos > $saldo) {
                $erro = 'O valor excede o saldo do pedido: ' . moeda(decimal_centavos_pagamento(max(0, $saldo))) . '.';
            }
        }
        if ($erro == '') {
            $valor_db = decimal_centavos_pagamento($valor_centavos);
            $funcionario_id = isset($_SESSION['funcionario_id']) ? (int)$_SESSION['funcionario_id'] : null;
            if ($funcionario_id === null) {
                $ins = mysqli_prepare($conexao, "INSERT INTO pagamentos (atendimento_id,funcionario_id,valor,forma,status) VALUES (?,NULL,?,?,'Registrado')");
                mysqli_stmt_bind_param($ins, 'iss', $atendimento_id, $valor_db, $forma);
            } else {
                $ins = mysqli_prepare($conexao, "INSERT INTO pagamentos (atendimento_id,funcionario_id,valor,forma,status) VALUES (?,?,?,?,'Registrado')");
                mysqli_stmt_bind_param($ins, 'iiss', $atendimento_id, $funcionario_id, $valor_db, $forma);
            }
            if (!mysqli_stmt_execute($ins)) {
                $erro = 'Não foi possível registrar o pagamento.';
            } else {
                $pagamento_id = mysqli_insert_id($conexao);
                mysqli_stmt_close($ins);
                $al = mysqli_prepare($conexao, 'INSERT INTO pagamentos_pedidos (pagamento_id,pedido_id,valor_aplicado) VALUES (?,?,?)');
                mysqli_stmt_bind_param($al, 'iis', $pagamento_id, $pedido_id, $valor_db);
                if (!mysqli_stmt_execute($al)) {
                    $erro = 'Não foi possível vincular o pagamento ao pedido.';
                }
                mysqli_stmt_close($al);
                if ($erro == '' && ($pago_centavos + $valor_centavos) >= $total_centavos) {
                    $up = mysqli_prepare($conexao, "UPDATE pedidos SET status='Finalizado' WHERE id=? AND status='Entregue'");
                    mysqli_stmt_bind_param($up, 'i', $pedido_id);
                    mysqli_stmt_execute($up);
                    mysqli_stmt_close($up);
                }
            }
        }
        if ($erro == '') {
            $ab = mysqli_prepare($conexao, "SELECT COUNT(*) FROM pedidos WHERE atendimento_id=? AND status NOT IN ('Finalizado','Cancelado')");
            mysqli_stmt_bind_param($ab, 'i', $atendimento_id);
            mysqli_stmt_execute($ab);
            mysqli_stmt_bind_result($ab, $pedidos_abertos);
            mysqli_stmt_fetch($ab);
            mysqli_stmt_close($ab);
            if ((int)$pedidos_abertos == 0) {
                $funcionario_id = isset($_SESSION['funcionario_id']) ? (int)$_SESSION['funcionario_id'] : null;
                if ($funcionario_id === null) {
                    $fecha = mysqli_prepare($conexao, "UPDATE atendimentos SET status='Finalizado',data_fechamento=NOW() WHERE id=? AND status='Aguardando liberacao'");
                } else {
                    $fecha = mysqli_prepare($conexao, "UPDATE atendimentos SET status='Finalizado',data_fechamento=NOW(),fechado_por=? WHERE id=? AND status='Aguardando liberacao'");
                }
                if ($funcionario_id === null) {
                    mysqli_stmt_bind_param($fecha, 'i', $atendimento_id);
                } else {
                    mysqli_stmt_bind_param($fecha, 'ii', $funcionario_id, $atendimento_id);
                }
                mysqli_stmt_execute($fecha);
                mysqli_stmt_close($fecha);
            }
            if (mysqli_commit($conexao)) {
                flash_definir('sucesso', 'Pagamento presencial registrado.');
            } else {
                mysqli_rollback($conexao);
                $erro = 'Falha ao confirmar o pagamento.';
            }
        }
        if ($erro != '') {
            mysqli_rollback($conexao);
        }
        mysqli_autocommit($conexao, true);
    }
    if ($erro != '') {
        flash_definir('erro', $erro);
    }
    redirecionar_pagamentos($atendimento_id);
}

$alvo = isset($_GET['atendimento']) ? (int)$_GET['atendimento'] : 0;
if ($perfil == 'admin') {
    cabecalho_admin('Pagamentos presenciais', '../');
} else {
    html_inicio('Pagamentos presenciais', '../');
    echo '<div class="equipe-topo"><strong>FLOAT PUB — GARÇOM</strong><span>' . h($_SESSION['funcionario_nome']) . '</span><a href="painel.php">Voltar</a><a href="logout.php">Sair</a></div><h1>Pagamentos presenciais</h1>';
}
flash_mostrar();
?>
<div class="bloco"><p>O pagamento é presencial e precisa ser registrado por pedido. Entrega não significa pagamento; o saldo é conferido e atualizado dentro de uma transação.</p>
<?php
$atendimentos = mysqli_query($conexao, "SELECT a.id,a.status,a.data_abertura,m.numero FROM atendimentos a INNER JOIN mesas m ON m.id=a.mesa_id WHERE a.status='Aguardando liberacao' ORDER BY a.data_abertura ASC");
if (!$atendimentos || mysqli_num_rows($atendimentos) == 0) {
    ?><p class="texto-secundario">Não há atendimentos aguardando pagamento.</p><?php
} else {
    while ($at = mysqli_fetch_assoc($atendimentos)) {
        $aid = (int)$at['id']; ?>
<div class="pedido-admin"><h2>Mesa <?php echo (int)$at['numero']; ?> — Atendimento #<?php echo $aid; ?></h2><p>Aberto em <?php echo h($at['data_abertura']); ?> — <?php echo h($at['status']); ?></p><div class="tabela-rolagem"><table><tr><th>Pedido</th><th>Cliente</th><th>Status</th><th>Total</th><th>Pago</th><th>Saldo</th></tr>
            <?php
            $orders = mysqli_query($conexao, "SELECT p.id,p.status,COALESCE(c.nome,'') cliente,COALESCE((SELECT SUM(i.quantidade*i.preco_unitario) FROM itens_pedido i WHERE i.pedido_id=p.id),0) total,COALESCE((SELECT SUM(pp.valor_aplicado) FROM pagamentos_pedidos pp INNER JOIN pagamentos pg ON pg.id=pp.pagamento_id WHERE pp.pedido_id=p.id AND pg.status='Registrado'),0) pago FROM pedidos p LEFT JOIN clientes c ON c.id=p.cliente_id WHERE p.atendimento_id=$aid ORDER BY p.data_pedido,p.id");
            $opcoes = array();
            while ($o = mysqli_fetch_assoc($orders)) {
                $saldo_pedido = valor_centavos_pagamento($o['total']) - valor_centavos_pagamento($o['pago']); ?>
<tr><td>#<?php echo (int)$o['id']; ?></td><td><?php echo h($o['cliente'] != '' ? $o['cliente'] : 'Pedido legado / sem cadastro'); ?></td><td><?php echo h($o['status']); ?></td><td><?php echo moeda($o['total']); ?></td><td><?php echo moeda($o['pago']); ?></td><td><?php echo moeda(decimal_centavos_pagamento(max(0, $saldo_pedido))); ?></td></tr>
                <?php if ($o['status'] == 'Entregue' && $saldo_pedido > 0) {
                    $opcoes[] = array('id' => (int)$o['id'],'saldo' => decimal_centavos_pagamento($saldo_pedido));
                }
            }
            ?>
</table></div>
            <?php if (count($opcoes) > 0) {
                ?><form method="post" action="pagamentos.php" class="form-produto"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><input type="hidden" name="atendimento_id" value="<?php echo $aid; ?>"><label for="pedido-<?php echo $aid; ?>">Pedido a pagar</label><select name="pedido_id" id="pedido-<?php echo $aid; ?>"><?php foreach ($opcoes as $op) {
    ?><option value="<?php echo $op['id']; ?>">Pedido #<?php echo $op['id']; ?> — saldo <?php echo moeda($op['saldo']); ?></option><?php
                } ?></select><label for="valor-<?php echo $aid; ?>">Valor recebido (ex.: 25,90)</label><input type="text" name="valor" id="valor-<?php echo $aid; ?>"><label for="forma-<?php echo $aid; ?>">Forma de pagamento</label><select name="forma" id="forma-<?php echo $aid; ?>"><option value="Dinheiro">Dinheiro</option><option value="Cartao">Cartão</option><option value="Pix">Pix</option></select><input type="submit" class="botao botao-verde" value="Registrar pagamento"></form><?php
            } else {
                ?><p>Não há pedidos entregues com saldo pendente.</p><?php
            }
            if ($aid == $alvo) {
                ?><h3>Pagamentos registrados</h3><ul><?php $pagamentos = mysqli_query($conexao, "SELECT id,valor,forma,data_pagamento FROM pagamentos WHERE atendimento_id=$aid AND status='Registrado' ORDER BY data_pagamento DESC"); while ($pg = mysqli_fetch_assoc($pagamentos)) {
    ?><li><?php echo h($pg['data_pagamento']); ?> — <?php echo h($pg['forma']); ?> — <?php echo moeda($pg['valor']); ?></li><?php
                } ?></ul><?php
            } ?></div>
    <?php }
} ?>
</div>
<?php html_fim(); ?>
