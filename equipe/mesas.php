<?php
require_once '../verifica_acesso.php';
$perfil = exigir_acesso(array('admin','garcom'));
require_once '../funcoes.php';

function valor_centavos_equipe($valor)
{
    $valor = str_replace(',', '.', trim((string)$valor));
    if (!preg_match('/^[0-9]+(\.[0-9]{1,2})?$/', $valor)) {
        return 0;
    }
    $partes = explode('.', $valor);
    $dec = isset($partes[1]) ? str_pad($partes[1], 2, '0') : '00';
    return ((int)$partes[0]) * 100 + (int)substr($dec, 0, 2);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!csrf_valido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        flash_definir('erro', 'A sessão expirou.');
        header('Location: mesas.php');
        exit;
    }
    $atendimento_id = isset($_POST['atendimento_id']) ? (int)$_POST['atendimento_id'] : 0;
    $erro = '';
    mysqli_autocommit($conexao, false);
    $q = mysqli_prepare($conexao, 'SELECT mesa_id FROM atendimentos WHERE id=?');
    mysqli_stmt_bind_param($q, 'i', $atendimento_id);
    mysqli_stmt_execute($q);
    mysqli_stmt_bind_result($q, $mesa_id);
    $existe = mysqli_stmt_fetch($q);
    mysqli_stmt_close($q);
    if (!$existe) {
        $erro = 'Atendimento não localizado.';
    }
    if ($erro == '') {
        $mesa_lock = mysqli_prepare($conexao, 'SELECT id FROM mesas WHERE id=? FOR UPDATE');
        mysqli_stmt_bind_param($mesa_lock, 'i', $mesa_id);
        mysqli_stmt_execute($mesa_lock);
        mysqli_stmt_bind_result($mesa_lock, $mesa_travada);
        $mesa_ok = mysqli_stmt_fetch($mesa_lock);
        mysqli_stmt_close($mesa_lock);
        $att_lock = mysqli_prepare($conexao, 'SELECT mesa_id,status FROM atendimentos WHERE id=? FOR UPDATE');
        mysqli_stmt_bind_param($att_lock, 'i', $atendimento_id);
        mysqli_stmt_execute($att_lock);
        mysqli_stmt_bind_result($att_lock, $mesa_att, $status_att);
        $att_ok = mysqli_stmt_fetch($att_lock);
        mysqli_stmt_close($att_lock);
        if (!$mesa_ok || !$att_ok || (int)$mesa_att != (int)$mesa_id) {
            $erro = 'Atendimento não localizado ou mesa inválida.';
        } elseif ($status_att == 'Finalizado') {
            $erro = 'O atendimento já foi encerrado.';
        }
    }
    if ($erro == '') {
        $pend = mysqli_prepare($conexao, "SELECT COUNT(*) FROM pedidos WHERE atendimento_id=? AND status IN ('Pendente','Novo','Aceito','Preparando','Pronto')");
        mysqli_stmt_bind_param($pend, 'i', $atendimento_id);
        mysqli_stmt_execute($pend);
        mysqli_stmt_bind_result($pend, $pedidos_pendentes);
        mysqli_stmt_fetch($pend);
        mysqli_stmt_close($pend);
        if ((int)$pedidos_pendentes > 0) {
            $erro = 'Há pedidos que ainda não foram entregues. Aguarde a equipe antes de encerrar.';
        }
    }
    if ($erro == '') {
        $total = mysqli_prepare($conexao, "SELECT COALESCE(SUM(i.quantidade*i.preco_unitario),0) FROM pedidos p INNER JOIN itens_pedido i ON i.pedido_id=p.id WHERE p.atendimento_id=? AND p.status IN ('Entregue','Finalizado')");
        mysqli_stmt_bind_param($total, 'i', $atendimento_id);
        mysqli_stmt_execute($total);
        mysqli_stmt_bind_result($total, $total_db);
        mysqli_stmt_fetch($total);
        mysqli_stmt_close($total);
        $pago = mysqli_prepare($conexao, "SELECT COALESCE(SUM(valor),0) FROM pagamentos WHERE atendimento_id=? AND status='Registrado'");
        mysqli_stmt_bind_param($pago, 'i', $atendimento_id);
        mysqli_stmt_execute($pago);
        mysqli_stmt_bind_result($pago, $pago_db);
        mysqli_stmt_fetch($pago);
        mysqli_stmt_close($pago);
        $saldo = valor_centavos_equipe($total_db) - valor_centavos_equipe($pago_db);
        if ($saldo > 0) {
            $up = mysqli_prepare($conexao, "UPDATE atendimentos SET status='Aguardando liberacao' WHERE id=? AND status='Ocupada'");
            mysqli_stmt_bind_param($up, 'i', $atendimento_id);
            mysqli_stmt_execute($up);
            $alteradas = mysqli_stmt_affected_rows($up);
            mysqli_stmt_close($up);
            if ($status_att != 'Aguardando liberacao' && $alteradas != 1) {
                $erro = 'Não foi possível alterar o estado da mesa.';
            } elseif (!mysqli_commit($conexao)) {
                $erro = 'Falha ao salvar o atendimento.';
            } else {
                flash_definir('sucesso', 'Mesa aguardando pagamento. Não aceitará novos pedidos até o encerramento.');
            }
        } else {
            $funcionario_id = isset($_SESSION['funcionario_id']) ? (int)$_SESSION['funcionario_id'] : null;
            if ($funcionario_id === null) {
                $up = mysqli_prepare($conexao, "UPDATE atendimentos SET status='Finalizado',data_fechamento=NOW() WHERE id=? AND status IN ('Ocupada','Aguardando liberacao')");
            } else {
                $up = mysqli_prepare($conexao, "UPDATE atendimentos SET status='Finalizado',data_fechamento=NOW(),fechado_por=? WHERE id=? AND status IN ('Ocupada','Aguardando liberacao')");
            }
            if ($funcionario_id === null) {
                mysqli_stmt_bind_param($up, 'i', $atendimento_id);
            } else {
                mysqli_stmt_bind_param($up, 'ii', $funcionario_id, $atendimento_id);
            }
            mysqli_stmt_execute($up);
            $alteradas = mysqli_stmt_affected_rows($up);
            mysqli_stmt_close($up);
            if ($alteradas != 1) {
                $erro = 'Não foi possível encerrar o atendimento.';
            } elseif (!mysqli_commit($conexao)) {
                $erro = 'Falha ao encerrar o atendimento.';
            } else {
                flash_definir('sucesso', 'Atendimento encerrado. A mesa está disponível novamente.');
            }
        }
    }
    if ($erro != '') {
        mysqli_rollback($conexao);
        flash_definir('erro', $erro);
    }
    mysqli_autocommit($conexao, true);
    header('Location: mesas.php');
    exit;
}
$mesas = mysqli_query($conexao, 'SELECT id,numero,status FROM mesas ORDER BY numero');
if ($perfil == 'admin') {
    cabecalho_admin('Mesas e atendimentos', '../');
} else {
    html_inicio('Mesas e atendimentos', '../');
    echo '<div class="equipe-topo"><strong>FLOAT PUB — GARÇOM</strong><span>' . h($_SESSION['funcionario_nome']) . '</span><a href="painel.php">Voltar</a><a href="logout.php">Sair</a></div><h1>Mesas e atendimentos</h1>';
}
flash_mostrar();
?>
<div class="bloco"><p>O status administrativo da mesa e o ciclo de atendimento são separados. O histórico permanece no banco após o fechamento.</p><div class="tabela-rolagem"><table><tr><th>Mesa</th><th>Estado</th><th>Atendimento</th><th>Conta / ação</th></tr>
<?php while ($mesa = mysqli_fetch_assoc($mesas)) {
    $mesa_id = (int)$mesa['id'];
    $q = mysqli_prepare($conexao, "SELECT id,status,data_abertura FROM atendimentos WHERE mesa_id=? AND status IN ('Ocupada','Aguardando liberacao') ORDER BY id DESC LIMIT 1");
    mysqli_stmt_bind_param($q, 'i', $mesa_id);
    mysqli_stmt_execute($q);
    mysqli_stmt_bind_result($q, $at_id, $at_status, $abertura);
    $ativo = mysqli_stmt_fetch($q);
    mysqli_stmt_close($q); ?>
<tr><td><?php echo (int)$mesa['numero']; ?><?php if (!(int)$mesa['status']) {
    echo ' (inativa)';
        } ?></td><td><?php echo $ativo ? h($at_status) : 'Disponível'; ?></td><td><?php echo $ativo ? '#' . (int)$at_id . ' — ' . h($abertura) : '—'; ?></td><td><?php if ($ativo) {
    ?><a href="pagamentos.php?atendimento=<?php echo (int)$at_id; ?>">Ver conta e pagamentos</a><?php if ($at_status == 'Ocupada') {
    ?><form method="post" action="mesas.php" class="form-inline" onsubmit="return confirmarAcao('Bloquear novos pedidos e iniciar o fechamento desta mesa?');"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><input type="hidden" name="atendimento_id" value="<?php echo (int)$at_id; ?>"><input type="submit" class="link-botao" value="Solicitar fechamento"></form><?php
    }
        } else {
            echo 'Sem atendimento aberto';
        } ?></td></tr>
<?php } ?></table></div></div>
<?php html_fim(); ?>
