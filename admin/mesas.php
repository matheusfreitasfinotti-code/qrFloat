<?php
require_once '../verifica_sessao.php';
require_once '../conexao.php';
require_once '../funcoes.php';
require_once '../config.php';
$cfg_qr = mysqli_query($conexao, 'SELECT url_base FROM configuracoes WHERE id=1');
if ($cfg_qr && ($cfg_url = mysqli_fetch_assoc($cfg_qr)) && trim($cfg_url['url_base']) != '') {
    $url_base_publica = rtrim($cfg_url['url_base'], '/');
}
$erro = '';
function gerar_token_mesa($conexao)
{
    for ($i = 0; $i < 10; $i++) {
        $forte = false;
        $bytes = function_exists('openssl_random_pseudo_bytes') ? openssl_random_pseudo_bytes(18, $forte) : '';
        if (!$bytes) {
            $bytes = hash('sha256', uniqid(mt_rand(), true), true);
        }
        $token = bin2hex($bytes);
        $stmt = mysqli_prepare($conexao, 'SELECT id FROM mesas WHERE token = ?');
        mysqli_stmt_bind_param($stmt, 's', $token);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);
        $existe = mysqli_stmt_num_rows($stmt) > 0;
        mysqli_stmt_close($stmt);
        if (!$existe) {
            return $token;
        }
    }
    return false;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $erro = 'A sessão expirou. Atualize a página e tente novamente.';
    } else {
        $acao = isset($_POST['acao']) ? $_POST['acao'] : '';
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($acao == 'salvar') {
            $numero = isset($_POST['numero']) ? (int)$_POST['numero'] : 0;
            if ($numero < 1) {
                $erro = 'Informe um número de mesa válido.';
            } elseif ($id > 0) {
                $stmt = mysqli_prepare($conexao, 'UPDATE mesas SET numero = ? WHERE id = ?');
                mysqli_stmt_bind_param($stmt, 'ii', $numero, $id);
                if (mysqli_stmt_execute($stmt)) {
                    flash_definir('sucesso', 'Mesa atualizada.');
                } else {
                    $erro = 'Não foi possível atualizar; verifique se o número já existe.';
                }
                mysqli_stmt_close($stmt);
            } else {
                $token = gerar_token_mesa($conexao);
                if ($token === false) {
                    $erro = 'Não foi possível gerar um token exclusivo.';
                } else {
                    $stmt = mysqli_prepare($conexao, 'INSERT INTO mesas (numero, token, status) VALUES (?, ?, 1)');
                    mysqli_stmt_bind_param($stmt, 'is', $numero, $token);
                    if (mysqli_stmt_execute($stmt)) {
                        flash_definir('sucesso', 'Mesa cadastrada e token gerado.');
                    } else {
                        $erro = 'Não foi possível cadastrar; o número pode já estar em uso.';
                    }
                    mysqli_stmt_close($stmt);
                }
            }
            if ($erro == '') {
                header('Location: mesas.php');
                exit;
            }
        } elseif ($acao == 'alternar' && $id > 0) {
            $stmt = mysqli_prepare($conexao, 'UPDATE mesas SET status = IF(status = 1, 0, 1) WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'i', $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            flash_definir('sucesso', 'Status da mesa atualizado.');
            header('Location: mesas.php');
            exit;
        } elseif ($acao == 'excluir' && $id > 0) {
            $stmt = mysqli_prepare($conexao, 'DELETE FROM mesas WHERE id = ?');
            mysqli_stmt_bind_param($stmt, 'i', $id);
            if (mysqli_stmt_execute($stmt)) {
                flash_definir('sucesso', 'Mesa excluída.');
            } else {
                $erro = 'A mesa possui pedidos ou atendimentos históricos; desative-a em vez de excluir.';
            }
            mysqli_stmt_close($stmt);
            if ($erro == '') {
                header('Location: mesas.php');
                exit;
            }
        }
    }
}
$edicao = array('id' => 0, 'numero' => '');
if (isset($_GET['editar'])) {
    $eid = (int)$_GET['editar'];
    $st = mysqli_prepare($conexao, 'SELECT id, numero FROM mesas WHERE id = ?');
    mysqli_stmt_bind_param($st, 'i', $eid);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st, $edicao['id'], $edicao['numero']);
    if (!mysqli_stmt_fetch($st)) {
        $edicao = array('id' => 0, 'numero' => '');
    } mysqli_stmt_close($st);
}
$r = mysqli_query($conexao, 'SELECT id, numero, token, status FROM mesas ORDER BY numero');
cabecalho_admin('Gerenciamento de mesas', '../');
flash_mostrar();
if ($erro != '') {
    echo '<div class="mensagem erro">' . h($erro) . '</div>';
}
?>
<div class="bloco"><h2><?php echo $edicao['id'] ? 'Editar mesa' : 'Cadastrar mesa'; ?></h2>
<form method="post" action="mesas.php" class="form-linha"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><input type="hidden" name="acao" value="salvar"><input type="hidden" name="id" value="<?php echo (int)$edicao['id']; ?>"><label for="numero">Número da mesa</label><input type="text" name="numero" id="numero" value="<?php echo h($edicao['numero']); ?>"><input type="submit" class="botao botao-verde" value="Salvar"></form></div>
<div class="bloco"><h2>Mesas cadastradas</h2><div class="tabela-rolagem"><table><tr><th>Nº</th><th>Token / QR Code</th><th>Status</th><th>Atendimento</th><th>Ações</th></tr>
<?php while ($m = mysqli_fetch_assoc($r)) {
    $url = rtrim($url_base_publica, '/') . '/cliente/cardapio.php?token=' . rawurlencode($m['token']);
    $qr = 'https://api.qrserver.com/v1/create-qr-code/?size=240x240&format=png&qzone=2&data=' . rawurlencode($url);
    $aid_qr = 0;
    $att_status_qr = 'Disponível';
    $att = mysqli_prepare($conexao, "SELECT id,status FROM atendimentos WHERE mesa_id=? AND status IN ('Ocupada','Aguardando liberacao') ORDER BY id DESC LIMIT 1");
    mysqli_stmt_bind_param($att, 'i', $m['id']);
    mysqli_stmt_execute($att);
    mysqli_stmt_bind_result($att, $aid_qr, $att_status_qr);
    $tem_att = mysqli_stmt_fetch($att);
    mysqli_stmt_close($att);
    if (!$tem_att) {
        $aid_qr = 0;
        $att_status_qr = 'Disponível';
    } ?>
<tr class="linha-qr"><td><?php echo (int)$m['numero']; ?></td><td><code><?php echo h($m['token']); ?></code><br><a href="<?php echo h($url); ?>" target="_blank">Abrir cardápio</a><br><img class="qr-code" src="<?php echo h($qr); ?>" alt="QR Code da mesa <?php echo (int)$m['numero']; ?>"><br><a href="<?php echo h($qr); ?>" target="_blank">Baixar QR (PNG)</a> | <a href="javascript:window.print();">Imprimir QR</a></td><td><?php echo $m['status'] ? 'Ativa' : 'Inativa'; ?></td><td><?php echo h($att_status_qr); ?><?php if ($aid_qr) {
    ?><br><a href="../equipe/pagamentos.php?atendimento=<?php echo (int)$aid_qr; ?>">Atendimento #<?php echo (int)$aid_qr; ?></a><?php
                         } ?></td><td class="acoes-qr"><a href="mesas.php?editar=<?php echo (int)$m['id']; ?>">Editar</a>
<form method="post" action="mesas.php" class="form-inline"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><input type="hidden" name="acao" value="alternar"><input type="hidden" name="id" value="<?php echo (int)$m['id']; ?>"><input type="submit" value="<?php echo $m['status'] ? 'Desativar' : 'Ativar'; ?>" class="link-botao"></form>
<form method="post" action="mesas.php" class="form-inline" onsubmit="return confirmarAcao('Excluir esta mesa?');"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?php echo (int)$m['id']; ?>"><input type="submit" value="Excluir" class="link-botao"></form></td></tr>
<?php } ?></table></div><p class="dica">O QR é servido por uma API externa; o dispositivo que abre esta página precisa de internet. Para acesso por celular, ajuste config.php para o IP/hostname do computador na rede local.</p></div>
<?php html_fim(); ?>
