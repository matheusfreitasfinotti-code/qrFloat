<?php
require_once '../verifica_sessao.php';
require_once '../conexao.php';
require_once '../funcoes.php';
$erro = '';
function salvar_imagem_produto(&$erro)
{
    if (!isset($_FILES['imagem']) || !isset($_FILES['imagem']['error']) || $_FILES['imagem']['error'] == UPLOAD_ERR_NO_FILE) {
        return '';
    }
    if ($_FILES['imagem']['error'] != UPLOAD_ERR_OK || $_FILES['imagem']['size'] > 2097152) {
        $erro = 'A imagem excede 2 MB ou ocorreu falha no envio.';
        return '';
    }
    $info = @getimagesize($_FILES['imagem']['tmp_name']);
    if (!$info || !isset($info['mime'])) {
        $erro = 'O arquivo enviado não é uma imagem válida.';
        return '';
    }
    $mapa = array('image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif');
    if (!isset($mapa[$info['mime']])) {
        $erro = 'Use somente imagem JPG, PNG ou GIF.';
        return '';
    }
    $nome = 'produto_' . md5(uniqid(mt_rand(), true)) . '.' . $mapa[$info['mime']];
    $destino = dirname(__FILE__) . '/../imagens/produtos/' . $nome;
    if (!move_uploaded_file($_FILES['imagem']['tmp_name'], $destino)) {
        $erro = 'Não foi possível salvar a imagem.';
        return '';
    }
    return 'imagens/produtos/' . $nome;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $erro = 'A sessão expirou. Atualize a página e tente novamente.';
    } else {
        $acao = isset($_POST['acao']) ? $_POST['acao'] : '';
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($acao == 'salvar') {
            $nome = isset($_POST['nome']) ? trim($_POST['nome']) : '';
            $desc = isset($_POST['descricao']) ? trim($_POST['descricao']) : '';
            $cat = isset($_POST['categoria_id']) ? (int)$_POST['categoria_id'] : 0;
            $preco_txt = isset($_POST['preco']) ? trim($_POST['preco']) : '';
            $preco_txt = str_replace(',', '.', $preco_txt);
            $disp = isset($_POST['disponivel']) ? 1 : 0;
            $destaque = isset($_POST['destaque']) ? 1 : 0;
            if ($nome == '' || strlen($nome) > 150 || $cat < 1 || !preg_match('/^[0-9]{1,8}(\.[0-9]{1,2})?$/', $preco_txt)) {
                $erro = 'Preencha nome, categoria e preço válido (ex.: 25,90).';
            }
            $imagem = salvar_imagem_produto($erro);
            if ($erro == '' && $id > 0) {
                if ($imagem != '') {
                    $st = mysqli_prepare($conexao, 'UPDATE produtos SET categoria_id=?, nome=?, descricao=?, preco=?, imagem=?, disponivel=?, destaque=? WHERE id=?');
                    mysqli_stmt_bind_param($st, 'issdsiii', $cat, $nome, $desc, $preco_txt, $imagem, $disp, $destaque, $id);
                } else {
                    $st = mysqli_prepare($conexao, 'UPDATE produtos SET categoria_id=?, nome=?, descricao=?, preco=?, disponivel=?, destaque=? WHERE id=?');
                    mysqli_stmt_bind_param($st, 'issdiii', $cat, $nome, $desc, $preco_txt, $disp, $destaque, $id);
                }
                if (mysqli_stmt_execute($st)) {
                    flash_definir('sucesso', 'Produto atualizado.');
                } else {
                    $erro = 'Não foi possível atualizar o produto.';
                }
                mysqli_stmt_close($st);
            } elseif ($erro == '') {
                $st = mysqli_prepare($conexao, 'INSERT INTO produtos (categoria_id, nome, descricao, preco, imagem, disponivel, destaque) VALUES (?, ?, ?, ?, ?, ?, ?)');
                mysqli_stmt_bind_param($st, 'issdsii', $cat, $nome, $desc, $preco_txt, $imagem, $disp, $destaque);
                if (mysqli_stmt_execute($st)) {
                    flash_definir('sucesso', 'Produto cadastrado.');
                } else {
                    $erro = 'Não foi possível cadastrar o produto.';
                }
                mysqli_stmt_close($st);
            }
            if ($erro == '') {
                header('Location: produtos.php');
                exit;
            }
        } elseif ($acao == 'alternar' && $id > 0) {
            $st = mysqli_prepare($conexao, 'UPDATE produtos SET disponivel = IF(disponivel = 1, 0, 1) WHERE id = ?');
            mysqli_stmt_bind_param($st, 'i', $id);
            mysqli_stmt_execute($st);
            mysqli_stmt_close($st);
            flash_definir('sucesso', 'Disponibilidade atualizada.');
            header('Location: produtos.php');
            exit;
        } elseif ($acao == 'excluir' && $id > 0) {
            $st = mysqli_prepare($conexao, 'DELETE FROM produtos WHERE id = ?');
            mysqli_stmt_bind_param($st, 'i', $id);
            if (mysqli_stmt_execute($st)) {
                flash_definir('sucesso', 'Produto excluído.');
            } else {
                $erro = 'O produto aparece em pedidos anteriores e não pode ser excluído.';
            }
            mysqli_stmt_close($st);
            if ($erro == '') {
                header('Location: produtos.php');
                exit;
            }
        }
    }
}
$edicao = array('id' => 0,'categoria_id' => 0,'nome' => '','descricao' => '','preco' => '','imagem' => '','disponivel' => 1,'destaque' => 0);
if (isset($_GET['editar'])) {
    $eid = (int)$_GET['editar'];
    $st = mysqli_prepare($conexao, 'SELECT id,categoria_id,nome,descricao,preco,imagem,disponivel,destaque FROM produtos WHERE id=?');
    mysqli_stmt_bind_param($st, 'i', $eid);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st, $edicao['id'], $edicao['categoria_id'], $edicao['nome'], $edicao['descricao'], $edicao['preco'], $edicao['imagem'], $edicao['disponivel'], $edicao['destaque']);
    if (!mysqli_stmt_fetch($st)) {
        $edicao = array('id' => 0,'categoria_id' => 0,'nome' => '','descricao' => '','preco' => '','imagem' => '','disponivel' => 1,'destaque' => 0);
    } mysqli_stmt_close($st);
}
$cats = mysqli_query($conexao, 'SELECT id,nome FROM categorias ORDER BY ordem,nome');
$filtro = isset($_GET['categoria']) ? (int)$_GET['categoria'] : 0;
if ($filtro > 0) {
    $st = mysqli_prepare($conexao, 'SELECT p.id,p.nome,p.descricao,p.preco,p.imagem,p.disponivel,p.destaque,c.nome AS categoria FROM produtos p INNER JOIN categorias c ON c.id=p.categoria_id WHERE p.categoria_id=? ORDER BY p.nome');
    mysqli_stmt_bind_param($st, 'i', $filtro);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st, $pid, $pnome, $pdesc, $ppreco, $pimg, $pdisp, $pdestaque, $pcat);
    $lista = array();
    while (mysqli_stmt_fetch($st)) {
        $lista[] = array('id' => $pid,'nome' => $pnome,'descricao' => $pdesc,'preco' => $ppreco,'imagem' => $pimg,'disponivel' => $pdisp,'destaque' => $pdestaque,'categoria' => $pcat);
    } mysqli_stmt_close($st);
} else {
    $r = mysqli_query($conexao, 'SELECT p.id,p.nome,p.descricao,p.preco,p.imagem,p.disponivel,p.destaque,c.nome AS categoria FROM produtos p INNER JOIN categorias c ON c.id=p.categoria_id ORDER BY c.ordem,p.nome');
    $lista = array();
    while ($p = mysqli_fetch_assoc($r)) {
        $lista[] = $p;
    }
}
cabecalho_admin('Gerenciamento de produtos', '../');
flash_mostrar();
if ($erro != '') {
    echo '<div class="mensagem erro">' . h($erro) . '</div>';
}
?>
<div class="bloco"><h2><?php echo $edicao['id'] ? 'Editar produto' : 'Cadastrar produto'; ?></h2><form method="post" action="produtos.php" enctype="multipart/form-data" class="form-produto"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><input type="hidden" name="acao" value="salvar"><input type="hidden" name="id" value="<?php echo (int)$edicao['id']; ?>">
<label for="nome">Nome</label><input type="text" name="nome" id="nome" maxlength="150" value="<?php echo h($edicao['nome']); ?>">
<label for="categoria_id">Categoria</label><select name="categoria_id" id="categoria_id"><option value="">Selecione</option><?php mysqli_data_seek($cats, 0); while ($c = mysqli_fetch_assoc($cats)) {
    ?><option value="<?php echo (int)$c['id']; ?>" <?php echo ((int)$edicao['categoria_id'] == (int)$c['id']) ? 'selected="selected"' : ''; ?>><?php echo h($c['nome']); ?></option><?php
                                                                                                                            } ?></select>
<label for="descricao">Descrição</label><textarea name="descricao" id="descricao" rows="3"><?php echo h($edicao['descricao']); ?></textarea>
<label for="preco">Preço (ex.: 25,90)</label><input type="text" name="preco" id="preco" value="<?php echo h($edicao['preco']); ?>">
<label for="imagem">Imagem (JPG/PNG/GIF, até 2 MB)</label><input type="file" name="imagem" id="imagem" accept="image/jpeg,image/png,image/gif"><?php if ($edicao['imagem'] != '') {
    ?><p><img class="miniatura" src="../<?php echo h($edicao['imagem']); ?>" alt="Imagem atual"></p><?php
                                                                                                                                               } ?>
<label><input type="checkbox" name="disponivel" value="1" <?php echo $edicao['disponivel'] ? 'checked="checked"' : ''; ?>> Disponível para pedidos</label><label><input type="checkbox" name="destaque" value="1" <?php echo $edicao['destaque'] ? 'checked="checked"' : ''; ?>> Exibir na área de destaques</label><input type="submit" class="botao botao-verde" value="Salvar produto"></form></div>
<div class="bloco"><h2>Produtos cadastrados</h2><form method="get" action="produtos.php" class="filtro"><label for="categoria">Filtrar categoria</label><select name="categoria" id="categoria"><option value="0">Todas</option><?php mysqli_data_seek($cats, 0); while ($c = mysqli_fetch_assoc($cats)) {
    ?><option value="<?php echo (int)$c['id']; ?>" <?php echo $filtro == (int)$c['id'] ? 'selected="selected"' : ''; ?>><?php echo h($c['nome']); ?></option><?php
                                                                                                                                                                                                                                } ?></select><input type="submit" class="botao" value="Filtrar"></form><div class="tabela-rolagem"><table><tr><th>Imagem</th><th>Produto</th><th>Categoria</th><th>Preço</th><th>Disponível</th><th>Ações</th></tr><?php foreach ($lista as $p) {
    ?><tr><td><?php if ($p['imagem'] != '') {
    ?><img class="miniatura" src="../<?php echo h($p['imagem']); ?>" alt=""><?php
    } ?></td><td><strong><?php echo h($p['nome']); ?></strong><br><?php echo h($p['descricao']); ?></td><td><?php echo h($p['categoria']); ?></td><td><?php echo moeda($p['preco']); ?></td><td><?php echo $p['disponivel'] ? 'Sim' : 'Não'; ?></td><td><a href="produtos.php?editar=<?php echo (int)$p['id']; ?>">Editar</a><form method="post" action="produtos.php" class="form-inline"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><input type="hidden" name="acao" value="alternar"><input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>"><input type="submit" class="link-botao" value="<?php echo $p['disponivel'] ? 'Indisponibilizar' : 'Disponibilizar'; ?>"></form><form method="post" action="produtos.php" class="form-inline" onsubmit="return confirmarAcao('Excluir este produto?');"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><input type="hidden" name="acao" value="excluir"><input type="hidden" name="id" value="<?php echo (int)$p['id']; ?>"><input type="submit" class="link-botao" value="Excluir"></form></td></tr><?php
                                                                                                                                                                                                                                } ?></table></div></div>
<?php html_fim(); ?>
