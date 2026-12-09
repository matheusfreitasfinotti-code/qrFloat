<?php
require_once '../conexao.php';
require_once '../funcoes.php';
iniciar_sessao_qr();
$erro = '';
if (!empty($_SESSION['funcionario_id'])) {
    header('Location: painel.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!csrf_valido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $erro = 'A sessão expirou. Atualize a página.';
    } else {
        $email = isset($_POST['email']) ? strtolower(trim($_POST['email'])) : '';
        $senha = isset($_POST['senha']) ? $_POST['senha'] : '';
        $st = mysqli_prepare($conexao, 'SELECT id,nome,senha,perfil,ativo FROM funcionarios WHERE email=? LIMIT 1');
        mysqli_stmt_bind_param($st, 's', $email);
        mysqli_stmt_execute($st);
        mysqli_stmt_bind_result($st, $id, $nome, $hash, $perfil, $ativo);
        if (mysqli_stmt_fetch($st) && (int)$ativo === 1 && password_verify($senha, $hash)) {
            mysqli_stmt_close($st);
            session_regenerate_id(true);
            unset($_SESSION['usuario_id'], $_SESSION['usuario_nome'], $_SESSION['cliente_id'], $_SESSION['cliente_nome']);
            $_SESSION['funcionario_id'] = (int)$id;
            $_SESSION['funcionario_nome'] = $nome;
            $_SESSION['funcionario_perfil'] = $perfil;
            header('Location: painel.php');
            exit;
        }
        mysqli_stmt_close($st);
        $erro = 'E-mail ou senha inválidos.';
    }
}
html_inicio('Acesso da equipe', '../');
?>
<div class="cliente-layout cliente-conta"><a class="cliente-logo" href="../index.php">FLOAT PUB</a><h1>Acesso da equipe</h1><?php if ($erro != '') {
    ?><div class="cliente-mensagem cliente-erro"><?php echo h($erro); ?></div><?php
                                                                                                                            } ?><form method="post" action="login.php" class="cliente-form"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><label for="email">E-mail</label><input type="text" name="email" id="email" maxlength="150"><label for="senha">Senha</label><input type="password" name="senha" id="senha"><input type="submit" class="botao botao-verde" value="Entrar"></form><p><a href="../login.php">Acesso administrativo</a></p></div>
<?php html_fim(); ?>
