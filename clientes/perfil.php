<?php
require_once '../verifica_cliente.php';
$erro = '';
$sucesso = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!csrf_valido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $erro = 'A sessão expirou. Atualize o formulário.';
    } else {
        $nome = isset($_POST['nome']) ? trim($_POST['nome']) : '';
        $telefone = isset($_POST['telefone']) ? trim($_POST['telefone']) : '';
        $email = isset($_POST['email']) ? strtolower(trim($_POST['email'])) : '';
        $senha_atual = isset($_POST['senha_atual']) ? $_POST['senha_atual'] : '';
        $senha_nova = isset($_POST['senha_nova']) ? $_POST['senha_nova'] : '';
        if ($nome == '' || strlen($nome) > 150) {
            $erro = 'Informe seu nome completo.';
        } elseif (!preg_match('/^[0-9+() .-]{8,30}$/', $telefone)) {
            $erro = 'Informe um telefone válido.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $erro = 'Informe um e-mail válido.';
        } elseif ($senha_nova != '' && (strlen($senha_nova) < 6 || strlen($senha_nova) > 72)) {
            $erro = 'A nova senha deve ter entre 6 e 72 caracteres.';
        }
        if ($erro == '') {
            $du = mysqli_prepare($conexao, 'SELECT id FROM clientes WHERE email=? AND id<>? LIMIT 1');
            mysqli_stmt_bind_param($du, 'si', $email, $cliente_id_sessao);
            mysqli_stmt_execute($du);
            mysqli_stmt_store_result($du);
            $duplicado = mysqli_stmt_num_rows($du) > 0;
            mysqli_stmt_close($du);
            if ($duplicado) {
                $erro = 'Esse e-mail já está em uso.';
            }
        }
        if ($erro == '' && $senha_nova != '') {
            $q = mysqli_prepare($conexao, 'SELECT senha FROM clientes WHERE id=?');
            mysqli_stmt_bind_param($q, 'i', $cliente_id_sessao);
            mysqli_stmt_execute($q);
            mysqli_stmt_bind_result($q, $hash_atual);
            mysqli_stmt_fetch($q);
            mysqli_stmt_close($q);
            if (!password_verify($senha_atual, $hash_atual)) {
                $erro = 'A senha atual está incorreta.';
            }
        }
        if ($erro == '') {
            mysqli_autocommit($conexao, false);
            $up = mysqli_prepare($conexao, 'UPDATE clientes SET nome=?,telefone=?,email=? WHERE id=?');
            mysqli_stmt_bind_param($up, 'sssi', $nome, $telefone, $email, $cliente_id_sessao);
            $ok = mysqli_stmt_execute($up);
            mysqli_stmt_close($up);
            if ($ok && $senha_nova != '') {
                $hash_novo = password_hash($senha_nova, PASSWORD_DEFAULT);
                $pass = mysqli_prepare($conexao, 'UPDATE clientes SET senha=? WHERE id=?');
                mysqli_stmt_bind_param($pass, 'si', $hash_novo, $cliente_id_sessao);
                $ok = mysqli_stmt_execute($pass);
                mysqli_stmt_close($pass);
            }
            if ($ok && mysqli_commit($conexao)) {
                $_SESSION['cliente_nome'] = $nome;
                $sucesso = $senha_nova != '' ? 'Dados e senha atualizados.' : 'Dados atualizados.';
            } else {
                mysqli_rollback($conexao);
                $erro = 'Não foi possível salvar as alterações.';
            }
            mysqli_autocommit($conexao, true);
        }
    }
}
$q = mysqli_prepare($conexao, 'SELECT nome,telefone,email FROM clientes WHERE id=?');
mysqli_stmt_bind_param($q, 'i', $cliente_id_sessao);
mysqli_stmt_execute($q);
mysqli_stmt_bind_result($q, $nome_atual, $telefone_atual, $email_atual);
mysqli_stmt_fetch($q);
mysqli_stmt_close($q);
html_inicio('Meu perfil', '../');
?>
<div class="cliente-layout cliente-conta"><div class="cliente-cabecalho"><a class="cliente-logo" href="../cliente/cardapio.php">FLOAT PUB</a><a href="pedidos.php">Meus pedidos</a></div><h1>Meu perfil</h1><p>Olá, <?php echo h($nome_atual); ?></p>
<?php if ($erro != '') {
    ?><div class="cliente-mensagem cliente-erro"><?php echo h($erro); ?></div><?php
} if ($sucesso != '') {
    ?><div class="cliente-mensagem cliente-sucesso"><?php echo h($sucesso); ?></div><?php
} ?>
<form method="post" action="perfil.php" class="cliente-form"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><label for="nome">Nome completo</label><input type="text" name="nome" id="nome" maxlength="150" value="<?php echo h($nome_atual); ?>"><label for="telefone">Telefone</label><input type="text" name="telefone" id="telefone" maxlength="30" value="<?php echo h($telefone_atual); ?>"><label for="email">E-mail</label><input type="text" name="email" id="email" maxlength="150" value="<?php echo h($email_atual); ?>"><hr><h2>Alterar senha (opcional)</h2><label for="senha_atual">Senha atual</label><input type="password" name="senha_atual" id="senha_atual"><label for="senha_nova">Nova senha</label><input type="password" name="senha_nova" id="senha_nova"><input type="submit" class="botao botao-verde" value="Salvar alterações"></form><p><a href="logout.php">Sair da conta</a></p></div>
<?php html_fim(); ?>
