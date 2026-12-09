<?php
require_once '../verifica_sessao.php';
require_once '../conexao.php';
require_once '../funcoes.php';
$erro = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!csrf_valido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $erro = 'A sessão expirou. Atualize a página.';
    } else {
        $acao = isset($_POST['acao']) ? $_POST['acao'] : '';
        $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        if ($acao == 'salvar') {
            $nome = trim(isset($_POST['nome']) ? $_POST['nome'] : '');
            $telefone = trim(isset($_POST['telefone']) ? $_POST['telefone'] : '');
            $email = strtolower(trim(isset($_POST['email']) ? $_POST['email'] : ''));
            $perfil = isset($_POST['perfil']) ? $_POST['perfil'] : '';
            $senha = isset($_POST['senha']) ? $_POST['senha'] : '';
            $ativo = isset($_POST['ativo']) ? 1 : 0;
            if ($nome == '' || strlen($nome) > 150) {
                $erro = 'Informe um nome válido.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
                $erro = 'Informe um e-mail válido.';
            } elseif (!in_array($perfil, array('cozinha','garcom'), true)) {
                $erro = 'Perfil inválido.';
            } elseif ($id == 0 && (strlen($senha) < 6 || strlen($senha) > 72)) {
                $erro = 'A senha inicial deve ter de 6 a 72 caracteres.';
            } elseif ($senha != '' && (strlen($senha) < 6 || strlen($senha) > 72)) {
                $erro = 'A senha deve ter de 6 a 72 caracteres.';
            }
            if ($erro == '') {
                $ck = mysqli_prepare($conexao, 'SELECT id FROM funcionarios WHERE email=? AND id<>? LIMIT 1');
                mysqli_stmt_bind_param($ck, 'si', $email, $id);
                mysqli_stmt_execute($ck);
                mysqli_stmt_store_result($ck);
                $dup = mysqli_stmt_num_rows($ck) > 0;
                mysqli_stmt_close($ck);
                if ($dup) {
                    $erro = 'Esse e-mail já pertence a uma conta da equipe.';
                }
            }
            if ($erro == '') {
                if ($id > 0 && $senha == '') {
                    $st = mysqli_prepare($conexao, 'UPDATE funcionarios SET nome=?,telefone=?,email=?,perfil=?,ativo=? WHERE id=?');
                    mysqli_stmt_bind_param($st, 'ssssii', $nome, $telefone, $email, $perfil, $ativo, $id);
                } elseif ($id > 0) {
                    $hash = password_hash($senha, PASSWORD_DEFAULT);
                    $st = mysqli_prepare($conexao, 'UPDATE funcionarios SET nome=?,telefone=?,email=?,perfil=?,ativo=?,senha=? WHERE id=?');
                    mysqli_stmt_bind_param($st, 'ssssisi', $nome, $telefone, $email, $perfil, $ativo, $hash, $id);
                } else {
                    $hash = password_hash($senha, PASSWORD_DEFAULT);
                    $st = mysqli_prepare($conexao, 'INSERT INTO funcionarios (nome,telefone,email,senha,perfil,ativo) VALUES (?,?,?,?,?,?)');
                    mysqli_stmt_bind_param($st, 'sssssi', $nome, $telefone, $email, $hash, $perfil, $ativo);
                }
                if (mysqli_stmt_execute($st)) {
                    flash_definir('sucesso', $id ? 'Funcionário atualizado.' : 'Funcionário cadastrado.');
                } else {
                    $erro = 'Não foi possível salvar; verifique e-mail e dados.';
                }
                mysqli_stmt_close($st);
                if ($erro == '') {
                    header('Location: funcionarios.php');
                    exit;
                }
            }
        } elseif ($acao == 'alternar' && $id > 0) {
            $st = mysqli_prepare($conexao, 'UPDATE funcionarios SET ativo=IF(ativo=1,0,1) WHERE id=?');
            mysqli_stmt_bind_param($st, 'i', $id);
            mysqli_stmt_execute($st);
            mysqli_stmt_close($st);
            flash_definir('sucesso', 'Status da conta alterado.');
            header('Location: funcionarios.php');
            exit;
        }
    }
}
$ed = array('id' => 0,'nome' => '','telefone' => '','email' => '','perfil' => 'cozinha','ativo' => 1);
if (isset($_GET['editar'])) {
    $eid = (int)$_GET['editar'];
    $st = mysqli_prepare($conexao, 'SELECT id,nome,telefone,email,perfil,ativo FROM funcionarios WHERE id=?');
    mysqli_stmt_bind_param($st, 'i', $eid);
    mysqli_stmt_execute($st);
    mysqli_stmt_bind_result($st, $ed['id'], $ed['nome'], $ed['telefone'], $ed['email'], $ed['perfil'], $ed['ativo']);
    if (!mysqli_stmt_fetch($st)) {
        $ed = array('id' => 0,'nome' => '','telefone' => '','email' => '','perfil' => 'cozinha','ativo' => 1);
    } mysqli_stmt_close($st);
}
$r = mysqli_query($conexao, 'SELECT id,nome,telefone,email,perfil,ativo FROM funcionarios ORDER BY nome');
cabecalho_admin('Funcionários', '../');
flash_mostrar();
if ($erro != '') {
    echo '<div class="mensagem erro">' . h($erro) . '</div>';
}
?>
<div class="bloco"><h2><?php echo $ed['id'] ? 'Editar funcionário' : 'Cadastrar funcionário'; ?></h2><form method="post" action="funcionarios.php" class="form-produto"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><input type="hidden" name="acao" value="salvar"><input type="hidden" name="id" value="<?php echo (int)$ed['id']; ?>"><label for="nome">Nome</label><input type="text" name="nome" id="nome" maxlength="150" value="<?php echo h($ed['nome']); ?>"><label for="telefone">Telefone</label><input type="text" name="telefone" id="telefone" maxlength="30" value="<?php echo h($ed['telefone']); ?>"><label for="email">E-mail</label><input type="text" name="email" id="email" maxlength="150" value="<?php echo h($ed['email']); ?>"><label for="perfil">Perfil</label><select name="perfil" id="perfil"><option value="cozinha" <?php echo $ed['perfil'] == 'cozinha' ? 'selected="selected"' : ''; ?>>Cozinha</option><option value="garcom" <?php echo $ed['perfil'] == 'garcom' ? 'selected="selected"' : ''; ?>>Garçom</option></select><label for="senha">Senha <?php echo $ed['id'] ? '(em branco para manter)' : '(mínimo 6 caracteres)'; ?></label><input type="password" name="senha" id="senha"><label><input type="checkbox" name="ativo" value="1" <?php echo $ed['ativo'] ? 'checked="checked"' : ''; ?>> Conta ativa</label><input type="submit" class="botao botao-verde" value="Salvar"></form></div>
<div class="bloco"><h2>Contas cadastradas</h2><div class="tabela-rolagem"><table><tr><th>Nome</th><th>Contato</th><th>Perfil</th><th>Status</th><th>Ações</th></tr><?php while ($f = mysqli_fetch_assoc($r)) {
    ?><tr><td><?php echo h($f['nome']); ?></td><td><?php echo h($f['email']); ?><br><?php echo h($f['telefone']); ?></td><td><?php echo h($f['perfil']); ?></td><td><?php echo $f['ativo'] ? 'Ativo' : 'Inativo'; ?></td><td><a href="funcionarios.php?editar=<?php echo (int)$f['id']; ?>">Editar / redefinir senha</a><form method="post" class="form-inline"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><input type="hidden" name="acao" value="alternar"><input type="hidden" name="id" value="<?php echo (int)$f['id']; ?>"><input type="submit" class="link-botao" value="<?php echo $f['ativo'] ? 'Desativar' : 'Ativar'; ?>"></form></td></tr><?php
                                                                                                                                                                   } ?></table></div></div>
<?php html_fim(); ?>
