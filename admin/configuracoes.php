<?php
require_once '../verifica_sessao.php';
require_once '../conexao.php';
require_once '../funcoes.php';
$erro = '';
$st = mysqli_query($conexao, 'SELECT nome_estabelecimento,logotipo,telefone,horario_funcionamento,funcionando,url_base FROM configuracoes WHERE id=1');
$cfg = $st ? mysqli_fetch_assoc($st) : false;
if (!$cfg) {
    $cfg = array('nome_estabelecimento' => 'Float Pub','logotipo' => '','telefone' => '','horario_funcionamento' => '','funcionando' => 1,'url_base' => 'http://localhost:8080/qr_float');
}
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!csrf_valido(isset($_POST['csrf']) ? $_POST['csrf'] : '')) {
        $erro = 'A sessão expirou. Atualize a página.';
    } else {
        $nome = trim(isset($_POST['nome_estabelecimento']) ? $_POST['nome_estabelecimento'] : '');
        $telefone = trim(isset($_POST['telefone']) ? $_POST['telefone'] : '');
        $horario = trim(isset($_POST['horario_funcionamento']) ? $_POST['horario_funcionamento'] : '');
        $aberto = isset($_POST['funcionando']) ? 1 : 0;
        $url = trim(isset($_POST['url_base']) ? $_POST['url_base'] : '');
        $logo = $cfg['logotipo'];
        if ($nome == '' || strlen($nome) > 150) {
            $erro = 'Informe um nome válido.';
        } elseif (strlen($telefone) > 40 || strlen($horario) > 255) {
            $erro = 'Telefone ou horário ultrapassa o tamanho permitido.';
        } elseif (!filter_var($url, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $url)) {
            $erro = 'Informe uma URL completa acessível pelos celulares (http:// ou https://).';
        }
        if ($erro == '' && isset($_FILES['logotipo']) && isset($_FILES['logotipo']['error']) && $_FILES['logotipo']['error'] != UPLOAD_ERR_NO_FILE) {
            if ($_FILES['logotipo']['error'] != UPLOAD_ERR_OK) {
                $erro = 'Falha no envio do logotipo.';
            } elseif ($_FILES['logotipo']['size'] > 2097152) {
                $erro = 'O logotipo deve ter no máximo 2 MB.';
            } else {
                $info = @getimagesize($_FILES['logotipo']['tmp_name']);
                $mime = $info && isset($info['mime']) ? $info['mime'] : '';
                $ext = '';
                if ($mime == 'image/png') {
                    $ext = 'png';
                } elseif ($mime == 'image/jpeg') {
                    $ext = 'jpg';
                } elseif ($mime == 'image/gif') {
                    $ext = 'gif';
                } if ($ext == '') {
                    $erro = 'Formato de imagem não permitido. Use PNG, JPG ou GIF.';
                } else {
                    $nome_arquivo = 'float-pub-' . substr(sha1(uniqid(mt_rand(), true)), 0, 12) . '.' . $ext;
                    $destino = dirname(__FILE__) . '/../imagens/logo/' . $nome_arquivo;
                    if (!move_uploaded_file($_FILES['logotipo']['tmp_name'], $destino)) {
                        $erro = 'Não foi possível salvar o logotipo.';
                    } else {
                        $logo = 'imagens/logo/' . $nome_arquivo;
                    }
                }
            }
        }
        if ($erro == '') {
            $up = mysqli_prepare($conexao, 'UPDATE configuracoes SET nome_estabelecimento=?,logotipo=?,telefone=?,horario_funcionamento=?,funcionando=?,url_base=? WHERE id=1');
            mysqli_stmt_bind_param($up, 'ssssis', $nome, $logo, $telefone, $horario, $aberto, $url);
            if (mysqli_stmt_execute($up)) {
                  flash_definir('sucesso', 'Configurações atualizadas.');
                  header('Location: configuracoes.php');
                  exit;
            } else {
                $erro = 'Não foi possível salvar as configurações.';
            } mysqli_stmt_close($up);
        }
    }
}
$st = mysqli_query($conexao, 'SELECT nome_estabelecimento,logotipo,telefone,horario_funcionamento,funcionando,url_base FROM configuracoes WHERE id=1');
if ($st) {
    $cfg = mysqli_fetch_assoc($st);
    if (!$cfg) {
        $cfg = array('nome_estabelecimento' => 'Float Pub','logotipo' => '','telefone' => '','horario_funcionamento' => '','funcionando' => 1,'url_base' => 'http://localhost:8080/qr_float');
    }
}
cabecalho_admin('Configurações do estabelecimento', '../');
flash_mostrar();
if ($erro != '') {
    echo '<div class="mensagem erro">' . h($erro) . '</div>';
}
?>
<div class="bloco"><p>O endereço-base deve ser acessível pelos celulares na mesma rede Wi-Fi ou pelo domínio publicado. Não use localhost para os QR Codes em celulares.</p><form method="post" action="configuracoes.php" enctype="multipart/form-data" class="form-produto"><input type="hidden" name="csrf" value="<?php echo h(csrf_token()); ?>"><label for="nome_estabelecimento">Nome do estabelecimento</label><input type="text" name="nome_estabelecimento" id="nome_estabelecimento" maxlength="150" value="<?php echo h($cfg['nome_estabelecimento']); ?>"><label for="telefone">Telefone</label><input type="text" name="telefone" id="telefone" maxlength="40" value="<?php echo h($cfg['telefone']); ?>"><label for="horario_funcionamento">Horários de funcionamento</label><input type="text" name="horario_funcionamento" id="horario_funcionamento" maxlength="255" value="<?php echo h($cfg['horario_funcionamento']); ?>"><label for="url_base">URL-base pública (sem barra no final)</label><input type="text" name="url_base" id="url_base" maxlength="255" value="<?php echo h($cfg['url_base']); ?>"><label for="logotipo">Logotipo PNG, JPG ou GIF (máximo 2 MB)</label><input type="file" name="logotipo" id="logotipo" accept="image/png,image/jpeg,image/gif"><?php if ($cfg['logotipo'] != '') {
    ?><p>Logotipo atual: <img src="../<?php echo h($cfg['logotipo']); ?>" alt="Logotipo do estabelecimento" class="logo-config"></p><?php
                                                                                                                                                                                                                                                                                                                      } ?><label><input type="checkbox" name="funcionando" value="1" <?php echo $cfg['funcionando'] ? 'checked="checked"' : ''; ?>> Estabelecimento funcionando</label><input type="submit" class="botao botao-verde" value="Salvar configurações"></form></div>
<?php html_fim(); ?>
