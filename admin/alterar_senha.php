<?php
require_once '../verifica_sessao.php';
require_once '../conexao.php';
require_once '../funcoes.php';
$erro = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $erro = 'A sessão expirou. Atualize a página.';
    } else {
        $atual = isset($_POST['senha_atual']) ? $_POST['senha_atual'] : '';
        $nova = isset($_POST['senha_nova']) ? $_POST['senha_nova'] : '';
        $confirmacao = isset($_POST['confirmacao']) ? $_POST['confirmacao'] : '';
        $uid = (int)$_SESSION['usuario_id'];
        if (strlen($nova) < 6 || strlen($nova) > 72) {
            $erro = 'A nova senha deve ter entre 6 e 72 caracteres.';
        } elseif ($nova !== $confirmacao) {
            $erro = 'A confirmação não corresponde à nova senha.';
        } else {
            $st = mysqli_prepare($conexao, 'SELECT senha FROM usuarios WHERE id=?');
            mysqli_stmt_bind_param($st, 'i', $uid);
            mysqli_stmt_execute($st);
            mysqli_stmt_bind_result($st, $hash);
            $achou = mysqli_stmt_fetch($st);
            mysqli_stmt_close($st);
            if (!$achou || !password_verify($atual, $hash)) {
                $erro = 'A senha atual está incorreta.';
            } else {
                $novo_hash = password_hash($nova, PASSWORD_DEFAULT);
                $up = mysqli_prepare($conexao, 'UPDATE usuarios SET senha=? WHERE id=?');
                mysqli_stmt_bind_param($up, 'si', $novo_hash, $uid);
                if (mysqli_stmt_execute($up)) {
                    flash_definir('sucesso', 'Senha atualizada com sucesso.');
                } else {
                    $erro = 'Não foi possível atualizar a senha.';
                }
                mysqli_stmt_close($up);
                if ($erro == '') {
                     header('Location: alterar_senha.php');
                     exit;
                }
            }
        }
    }
}
cabecalho_admin('Alterar senha', '../');
flash_mostrar();
if ($erro != '') {
    echo '<div class="mensagem erro">' . h($erro) . '</div>';
}
?>
<div class="bloco"><form method="post" action="alterar_senha.php" class="form-produto"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><label for="senha_atual">Senha atual</label><input type="password" name="senha_atual" id="senha_atual"><label for="senha_nova">Nova senha (mínimo 6 caracteres)</label><input type="password" name="senha_nova" id="senha_nova"><label for="confirmacao">Confirme a nova senha</label><input type="password" name="confirmacao" id="confirmacao"><input type="submit" value="Atualizar senha" class="botao botao-verde"></form></div>
<?php html_fim(); ?>
