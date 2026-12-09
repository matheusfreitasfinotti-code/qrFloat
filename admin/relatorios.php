<?php
require_once '../verifica_sessao.php';
require_once '../conexao.php';
require_once '../funcoes.php';

$hoje = date('Y-m-d');
$inicio_mes = date('Y-m-01');
$de = isset($_GET['de']) ? $_GET['de'] : $inicio_mes;
$ate = isset($_GET['ate']) ? $_GET['ate'] : $hoje;

function data_valida_qr($data)
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $data, $m)) {
        return false;
    }

    return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}

if (!data_valida_qr($de)) {
    $de = $inicio_mes;
}

if (!data_valida_qr($ate)) {
    $ate = $hoje;
}

if ($de > $ate) {
    $tmp = $de;
    $de = $ate;
    $ate = $tmp;
}

$sql = "SELECT COUNT(*),COALESCE(SUM(t.total),0),COALESCE(AVG(t.total),0)
        FROM (
            SELECT pp.pedido_id, SUM(pp.valor_aplicado) total
            FROM pagamentos pg
            INNER JOIN pagamentos_pedidos pp ON pp.pagamento_id = pg.id
            WHERE pg.status = 'Registrado'
              AND DATE(pg.data_pagamento) BETWEEN ? AND ?
            GROUP BY pp.pedido_id
        ) t";

$st = mysqli_prepare($conexao, $sql);
mysqli_stmt_bind_param($st, 'ss', $de, $ate);
mysqli_stmt_execute($st);
mysqli_stmt_bind_result($st, $pedidos_pagos, $faturamento, $media);
mysqli_stmt_fetch($st);
mysqli_stmt_close($st);

$sql = "SELECT pr.nome, SUM(i.quantidade), SUM(i.quantidade * i.preco_unitario)
        FROM itens_pedido i
        INNER JOIN pedidos p ON p.id = i.pedido_id
        INNER JOIN produtos pr ON pr.id = i.produto_id
        WHERE p.status IN ('Entregue','Finalizado')
          AND DATE(p.data_pedido) BETWEEN ? AND ?
        GROUP BY pr.id, pr.nome
        ORDER BY SUM(i.quantidade) DESC
        LIMIT 20";

$st = mysqli_prepare($conexao, $sql);
mysqli_stmt_bind_param($st, 'ss', $de, $ate);
mysqli_stmt_execute($st);
mysqli_stmt_bind_result($st, $pn, $pq, $pv);

$mais = array();

while (mysqli_stmt_fetch($st)) {
    $mais[] = array(
        'nome' => $pn,
        'qtd' => $pq,
        'valor' => $pv,
    );
}

mysqli_stmt_close($st);

$sql = "SELECT m.numero, COUNT(DISTINCT pp.pedido_id), COALESCE(SUM(pp.valor_aplicado),0)
        FROM pagamentos pg
        INNER JOIN pagamentos_pedidos pp ON pp.pagamento_id = pg.id
        INNER JOIN pedidos p ON p.id = pp.pedido_id
        INNER JOIN atendimentos a ON a.id = p.atendimento_id
        INNER JOIN mesas m ON m.id = a.mesa_id
        WHERE pg.status = 'Registrado'
          AND DATE(pg.data_pagamento) BETWEEN ? AND ?
        GROUP BY m.id, m.numero
        ORDER BY SUM(pp.valor_aplicado) DESC, m.numero";

$st = mysqli_prepare($conexao, $sql);
mysqli_stmt_bind_param($st, 'ss', $de, $ate);
mysqli_stmt_execute($st);
mysqli_stmt_bind_result($st, $mn, $mp, $mv);

$movimento = array();

while (mysqli_stmt_fetch($st)) {
    $movimento[] = array(
        'mesa' => $mn,
        'pedidos' => $mp,
        'valor' => $mv,
    );
}

mysqli_stmt_close($st);

cabecalho_admin('Relatórios de vendas', '../');
?>

<div class="bloco">
    <form method="get" action="relatorios.php" class="filtro">
        <label>
            De (AAAA-MM-DD)
            <input type="text" name="de" value="<?php echo h($de); ?>">
        </label>

        <label>
            Até (AAAA-MM-DD)
            <input type="text" name="ate" value="<?php echo h($ate); ?>">
        </label>

        <input type="submit" class="botao" value="Atualizar">
    </form>
</div>

<div class="indicadores">
    <div class="indicador">
        <span>Pagamentos registrados</span>
        <strong><?php echo moeda($faturamento); ?></strong>
    </div>

    <div class="indicador">
        <span>Pedidos com pagamento</span>
        <strong><?php echo (int) $pedidos_pagos; ?></strong>
    </div>

    <div class="indicador">
        <span>Média recebida por pedido</span>
        <strong><?php echo moeda($media); ?></strong>
    </div>
</div>

<div class="bloco">
    <h2>Produtos entregues</h2>

    <div class="tabela-rolagem">
        <table>
            <tr>
                <th>Produto</th>
                <th>Quantidade entregue</th>
                <th>Valor dos pedidos entregues</th>
            </tr>

            <?php foreach ($mais as $p) { ?>
                <tr>
                    <td><?php echo h($p['nome']); ?></td>
                    <td><?php echo (int) $p['qtd']; ?></td>
                    <td><?php echo moeda($p['valor']); ?></td>
                </tr>
            <?php } ?>
        </table>
    </div>
</div>

<div class="bloco">
    <h2>Pagamentos por mesa</h2>

    <div class="tabela-rolagem">
        <table>
            <tr>
                <th>Mesa</th>
                <th>Pedidos com valor pago</th>
                <th>Valor recebido</th>
            </tr>

            <?php foreach ($movimento as $m) { ?>
                <tr>
                    <td><?php echo (int) $m['mesa']; ?></td>
                    <td><?php echo (int) $m['pedidos']; ?></td>
                    <td><?php echo moeda($m['valor']); ?></td>
                </tr>
            <?php } ?>
        </table>
    </div>
</div>

<p class="dica">
    Faturamento considera somente pagamentos com status Registrado no período.
    A lista de produtos mostra itens entregues; pedido entregue não é tratado automaticamente como pago.
</p>

<?php
html_fim();
