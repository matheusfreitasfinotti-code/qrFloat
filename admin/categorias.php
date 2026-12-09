<?php
require_once '../verifica_sessao.php';
require_once '../conexao.php';
require_once '../funcoes.php';
$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $erro = 'A sessão expirou. Atualize a página e tente novamente.';
    } else {
        $acao = isset($_POST['acao']) ? $_POST['acao'] : '';
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($acao == 'salvar') {
            $nome = isset($_POST['nome']) ? trim($_POST['nome']) : '';
            $ordem = isset($_POST['ordem']) ? (int)$_POST['ordem'] : 0;
            $status = isset($_POST['status']) ? 1 : 0;
            if ($nome == '' || strlen($nome) > 100) {
                $erro = 'Informe um nome de até 100 caracteres.';
            } elseif ($id > 0) {
                $st = mysqli_prepare($conexao, 'UPDATE categorias SET nome = ?, ordem = ?, status = ? WHERE id = ?');
                mysqli_stmt_bind_param($st, 'siii', $nome, $ordem, $status, $id);
                if (mysqli_stmt_execute($st)) {
                    flash_definir('sucesso', 'Categoria atualizada.');
                } else {
                    $erro = 'Não foi possível atualizar a categoria.';
                }
                mysqli_stmt_close($st);
            } else {
                $st = mysqli_prepare($conexao, 'INSERT INTO categorias (nome, ordem, status) VALUES (?, ?, ?)');
                mysqli_stmt_bind_param($st, 'sii', $nome, $ordem, $status);
                if (mysqli_stmt_execute($st)) {
                    flash_definir('sucesso', 'Categoria cadastrada.');
                } else {
                    $erro = 'Não foi possível cadastrar a categoria.';
                }
                mysqli_stmt_close($st);
            }
            if ($erro == '') {
                header('Location: categorias.php');
                exit;
            }
        } elseif ($acao == 'alternar' && $id > 0) {
            $st = mysqli_prepare($conexao, 'UPDATE categorias SET status = IF(status = 1, 0, 1) WHERE id = ?');
            mysqli_stmt_bind_param($st, 'i', $id);
            mysqli_stmt_execute($st);
            mysqli_stmt_close($st);
            flash_definir('sucesso', 'Status da categoria atualizado.');
            header('Location: categorias.php');
            exit;
        } elseif ($acao == 'excluir' && $id > 0) {
            $st = mysqli_prepare($conexao, 'DELETE FROM categorias WHERE id = ?');
            mysqli_stmt_bind_param($st, 'i', $id);
            if (mysqli_stmt_execute($st)) {
                flash_definir('sucesso', 'Categoria excluída.');
            } else {
                $erro = 'A categoria possui produtos vinculados e não pode ser excluída.';
            }
            mysqli_stmt_close($st);
            if ($erro == '') {
                header('Location: categorias.php');
                exit;
            }
        }
    }
}
$edicao = array('id' => 0, 'nome' => '', 'ordem' => 0, 'status' => 1);
if (isset($_GET['editar'])) {
    $eid = (int)$_GET['editar'];
    $st = mysqli_prepare($conexao, 'SELECT id, nome, ordem, status FROM categorias WHERE id = ?');
    mysqli_stmt_bind_param($st, 'i', $eid);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st, $edicao['id'], $edicao['nome'], $edicao['ordem'], $edicao['status']);
    if (!mysqli_stmt_fetch($st)) {
        $edicao = array('id' => 0,'nome' => '','ordem' => 0,'status' => 1);
    } mysqli_stmt_close($st);
}
$r = mysqli_query($conexao, 'SELECT c.id, c.nome, c.ordem, c.status, COUNT(p.id) AS produtos FROM categorias c LEFT JOIN produtos p ON p.categoria_id = c.id GROUP BY c.id ORDER BY c.ordem, c.nome');
cabecalho_admin('Gerenciamento de categorias', '../');
flash_mostrar();
if ($erro != '') {
    echo '<div class="mensagem erro">' . h($erro) . '</div>';
}
?>
<div class="bloco"><h2><?php echo $edicao['id'] ? 'Editar categoria' : 'Cadastrar categoria'; ?></h2><form method="post" action="categorias.php" class="form-linha"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><input type="hidden" name="acao" value="salvar"><input type="hidden" name="id" value="<?php echo (int)$edicao['id']; ?>"><label for="nome">Nome</label><input type="text" id="nome" name="nome" maxlength="100" value="<?php echo h($edicao['nome']); ?>"><label for="ordem">Ordem</label><input type="text" id="ordem" name="ordem" value="<?php echo (int)$edicao['ordem']; ?>"><label><input type="checkbox" name="status" value="1" <?php echo $edicao['status'] ? 'checked="checked"' : ''; ?>> Ativa</label><input type="submit" class="botao botao-verde" value="Salvar"></form></div>
<div class="bloco"><h2>Categorias cadastradas</h2><div class="tabela-rolagem"><table><tr><th>Ordem</th><th>Nome</th><th>Produtos</th><th>Status</th><th>Ações</th></tr><?php while ($c = mysqli_fetch_assoc($r)) {
    ?><tr><td><?php echo (int)$c['ordem']; ?></td><td><?php echo h($c['nome']); ?></td><td><?php echo (int)$c['produtos']; ?></td><td><?php echo $c['status'] ? 'Ativa' : 'Inativa'; ?></td><td><a href="categorias.php?editar=<?php echo (int)$c['id']; ?>">Editar</a>
<form method="post" action="categorias.php" class="form-inline"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><input type="hidden" name="acao" value="alternar"><input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>"><input type="submit" class="link-botao" value="<?php echo $c['status'] ? 'Desativar' : 'Ativar'; ?>"></form>
<form method="post" action="categorias.php" class="form-inline" onsubmit="return confirmarAcao('Excluir esta categoria?');"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?php echo (int)$c['id']; ?>"><input type="submit" class="link-botao" value="Excluir"></form></td></tr><?php
                                                                                                                                                                       } ?></table></div></div>
<?php html_fim(); ?>
