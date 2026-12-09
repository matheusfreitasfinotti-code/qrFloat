<?php
require_once 'conexao.php';
require_once 'funcoes.php';
iniciar_sessao_qr();
if (!empty($_SESSION['usuario_id'])) {
    header('Location: admin/painel.php');
    exit;
}
$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $erro = 'A sessão expirou. Atualize a página.';
    } else {
        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
        $senha = isset($_POST['senha']) ? $_POST['senha'] : '';
        $stmt = mysqli_prepare($conexao, 'SELECT id,nome,senha FROM usuarios WHERE email=? LIMIT 1');
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, 's', $email);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $id_db, $nome_db, $hash_db);
            if (mysqli_stmt_fetch($stmt) && password_verify($senha, $hash_db)) {
                mysqli_stmt_close($stmt);
                session_regenerate_id(true);
                unset($_SESSION['cliente_id'], $_SESSION['cliente_nome']);
                unset($_SESSION['funcionario_id'], $_SESSION['funcionario_nome'], $_SESSION['funcionario_perfil']);
                $_SESSION['usuario_id'] = (int)$id_db;
                $_SESSION['usuario_nome'] = $nome_db;
                $_SESSION['csrf_qr'] = '';
                csrf_token();
                header('Location: admin/painel.php');
                exit;
            }
            mysqli_stmt_close($stmt);
            $erro = 'E-mail ou senha inválidos.';
        } else {
            error_log('QR Float: falha ao preparar consulta de login: ' . mysqli_error($conexao));
            $erro = 'Não foi possível validar o acesso.';
        }
    }
}
html_inicio('Acesso administrativo', '');
?>
<div class="login-caixa"><div class="marca login-marca">QR <strong>FLOAT</strong></div><h1>Acesso administrativo</h1><p class="texto-secundario">Entre para gerenciar o Float Pub.</p>
<?php if ($erro != '') {
    ?><div class="mensagem erro"><?php echo h($erro); ?></div><?php
} ?>
<form method="post" action="login.php"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><label for="email">E-mail</label><input type="text" name="email" id="email" maxlength="150"><label for="senha">Senha</label><input type="password" name="senha" id="senha"><input type="submit" value="Entrar" class="botao botao-verde"></form>
<p class="dica">Acesso inicial: admin@qrfloat.com / 123456. Altere a senha após a instalação.</p></div>
<?php html_fim(); ?>
