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
        $erro = 'A sessão expirou. Atualize o formulário.';
    } else {
        $nome = isset($_POST['nome']) ? trim($_POST['nome']) : '';
        $telefone = isset($_POST['telefone']) ? trim($_POST['telefone']) : '';
        $email = isset($_POST['email']) ? strtolower(trim($_POST['email'])) : '';
        $senha = isset($_POST['senha']) ? $_POST['senha'] : '';
        $confirmacao = isset($_POST['confirmacao']) ? $_POST['confirmacao'] : '';
        if ($nome == '' || strlen($nome) > 150) {
            $erro = 'Informe seu nome completo.';
        } elseif (!preg_match('/^[0-9+() .-]{8,30}$/', $telefone)) {
            $erro = 'Informe um telefone válido.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $erro = 'Informe um e-mail válido.';
        } elseif (strlen($senha) < 6 || strlen($senha) > 72) {
            $erro = 'A senha deve ter de 6 a 72 caracteres.';
        } elseif ($senha !== $confirmacao) {
            $erro = 'A confirmação de senha não confere.';
        } else {
            $check = mysqli_prepare($conexao, 'SELECT id FROM clientes WHERE email = ? LIMIT 1');
            mysqli_stmt_bind_param($check, 's', $email);
            mysqli_stmt_execute($check);
            mysqli_stmt_store_result($check);
            $duplicado = mysqli_stmt_num_rows($check) > 0;
            mysqli_stmt_close($check);
            if ($duplicado) {
                $erro = 'Já existe uma conta com esse e-mail.';
            } else {
                $hash = password_hash($senha, PASSWORD_DEFAULT);
                $stmt = mysqli_prepare($conexao, 'INSERT INTO clientes (nome, telefone, email, senha, ativo) VALUES (?, ?, ?, ?, 1)');
                mysqli_stmt_bind_param($stmt, 'ssss', $nome, $telefone, $email, $hash);
                if (mysqli_stmt_execute($stmt)) {
                    $cliente_id = mysqli_insert_id($conexao);
                    mysqli_stmt_close($stmt);
                    $pedido_pendente = isset($_SESSION['pedido_pendente']) ? $_SESSION['pedido_pendente'] : null;
                    session_regenerate_id(true);
                    unset($_SESSION['usuario_id'], $_SESSION['usuario_nome']);
                    unset($_SESSION['funcionario_id'], $_SESSION['funcionario_nome'], $_SESSION['funcionario_perfil']);
                    if (is_array($pedido_pendente)) {
                        $_SESSION['pedido_pendente'] = $pedido_pendente;
                    }
                    $_SESSION['cliente_id'] = (int)$cliente_id;
                    $_SESSION['cliente_nome'] = $nome;
                    $destino = '../cliente/cardapio.php';
                    if ($token_mesa != '') {
                        $destino .= '?token=' . rawurlencode($token_mesa);
                    }
                    header('Location: ' . $destino);
                    exit;
                } else {
                    $erro = 'Não foi possível criar a conta. Confira se o e-mail já está cadastrado.';
                    mysqli_stmt_close($stmt);
                }
            }
        }
    }
}
html_inicio('Criar conta', '../');
?>
<div class="cliente-layout cliente-conta"><a class="cliente-logo" href="../index.php">FLOAT PUB</a><h1>Criar sua conta</h1><p>Para enviar o pedido, precisamos identificar sua conta.</p>
<?php if ($erro != '') {
    ?><div class="cliente-mensagem cliente-erro"><?php echo h($erro); ?></div><?php
} ?>
<form method="post" action="cadastro.php" class="cliente-form"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><input type="hidden" name="token" value="<?php echo h($token_mesa); ?>"><label for="nome">Nome completo</label><input type="text" name="nome" id="nome" maxlength="150" value="<?php echo h(isset($_POST['nome']) ? $_POST['nome'] : ''); ?>"><label for="telefone">Telefone</label><input type="text" name="telefone" id="telefone" maxlength="30" value="<?php echo h(isset($_POST['telefone']) ? $_POST['telefone'] : ''); ?>"><label for="email">E-mail</label><input type="text" name="email" id="email" maxlength="150" value="<?php echo h(isset($_POST['email']) ? $_POST['email'] : ''); ?>"><label for="senha">Senha (6 a 72 caracteres)</label><input type="password" name="senha" id="senha"><label for="confirmacao">Confirme a senha</label><input type="password" name="confirmacao" id="confirmacao"><input type="submit" class="botao botao-verde" value="Criar conta"></form>
<p>Já tem conta? <a href="login.php?token=<?php echo rawurlencode($token_mesa); ?>">Entrar</a></p><p><a href="../cliente/cardapio.php?token=<?php echo rawurlencode($token_mesa); ?>">Voltar ao cardápio</a></p></div>
<?php html_fim(); ?>
