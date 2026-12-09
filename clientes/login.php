<?php
require_once '../conexao.php';
require_once '../funcoes.php';
iniciar_sessao_qr();
$erro = '';
$token_mesa = isset($_GET['token']) ? trim($_GET['token']) : '';
if (!empty($_SESSION['pedido_pendente']) && isset($_SESSION['pedido_pendente']['token'])) {
    $token_mesa = $_SESSION['pedido_pendente']['token'];
}
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $token_mesa = isset($_POST['token']) ? trim($_POST['token']) : $token_mesa;
    if (!csrf_valido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $erro = 'A sessão expirou. Atualize a página.';
    } else {
        $email = isset($_POST['email']) ? strtolower(trim($_POST['email'])) : '';
        $senha = isset($_POST['senha']) ? $_POST['senha'] : '';
        $stmt = mysqli_prepare($conexao, 'SELECT id,nome,senha,ativo FROM clientes WHERE email=? LIMIT 1');
        mysqli_stmt_bind_param($stmt, 's', $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $id_db, $nome_db, $hash_db, $ativo_db);
        if (mysqli_stmt_fetch($stmt) && (int)$ativo_db == 1 && password_verify($senha, $hash_db)) {
            mysqli_stmt_close($stmt);
            $pedido_pendente = isset($_SESSION['pedido_pendente']) ? $_SESSION['pedido_pendente'] : null;
            session_regenerate_id(true);
            unset($_SESSION['usuario_id'], $_SESSION['usuario_nome']);
            unset($_SESSION['funcionario_id'], $_SESSION['funcionario_nome'], $_SESSION['funcionario_perfil']);
            if (is_array($pedido_pendente)) {
                $_SESSION['pedido_pendente'] = $pedido_pendente;
            }
            $_SESSION['cliente_id'] = (int)$id_db;
            $_SESSION['cliente_nome'] = $nome_db;
            $destino = '../cliente/cardapio.php';
            if ($token_mesa != '') {
                $destino .= '?token=' . rawurlencode($token_mesa);
            }
            header('Location: ' . $destino);
            exit;
        }
        mysqli_stmt_close($stmt);
        $erro = 'E-mail ou senha inválidos.';
    }
}
html_inicio('Entrar na conta', '../');
?>
<div class="cliente-layout cliente-conta"><a class="cliente-logo" href="../index.php">FLOAT PUB</a><h1>Entrar</h1><p>Acesse para confirmar pedidos e acompanhar seu histórico.</p>
<?php if ($erro != '') {
    ?><div class="cliente-mensagem cliente-erro"><?php echo h($erro); ?></div><?php
} ?>
<form method="post" action="login.php" class="cliente-form"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><input type="hidden" name="token" value="<?php echo h($token_mesa); ?>"><label for="email">E-mail</label><input type="text" name="email" id="email" maxlength="150" value="<?php echo h(isset($_POST['email']) ? $_POST['email'] : ''); ?>"><label for="senha">Senha</label><input type="password" name="senha" id="senha"><input type="submit" class="botao botao-verde" value="Entrar"></form>
<p>Primeira vez? <a href="cadastro.php?token=<?php echo rawurlencode($token_mesa); ?>">Criar conta</a></p><p><a href="../cliente/cardapio.php?token=<?php echo rawurlencode($token_mesa); ?>">Voltar ao cardápio</a></p></div>
<?php html_fim(); ?>
