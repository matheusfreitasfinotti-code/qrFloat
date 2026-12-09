<?php
require_once '../verifica_acesso.php';
$perfil = exigir_acesso(array('admin', 'cozinha'));
require_once '../funcoes.php';

if ($perfil == 'admin') {
    cabecalho_admin('Painel da cozinha', '../');
} else {
    html_inicio('Painel da cozinha', '../');
    echo '<div class="equipe-topo">';
    echo '<strong>FLOAT PUB — COZINHA</strong>';
    echo '<span>' . h($_SESSION['funcionario_nome']) . '</span>';
    echo '<a href="../equipe/painel.php">Voltar</a>';
    echo '<a href="../equipe/logout.php">Sair</a>';
    echo '</div>';
    echo '<h1>Painel da cozinha</h1>';
}
?>
<div class="kds" id="kds">
    <input type="hidden" id="kds-csrf" value="<?php echo h(csrf_token()); ?>">
    <p class="texto-secundario">Atualização automática a cada 5 segundos. Última consulta: <span id="kds-horario">aguardando</span></p>
    <div id="kds-mensagem"></div>
    <div id="kds-colunas">
        <div class="coluna-kds">
            <h2 class="cabecalho-pendente">Novos / aceitos</h2>
            <div id="kds-novos" class="lista-kds"></div>
        </div>
        <div class="coluna-kds">
            <h2 class="cabecalho-preparando">Em preparação</h2>
            <div id="kds-preparando" class="lista-kds"></div>
        </div>
        <div class="coluna-kds">
            <h2 class="cabecalho-entregue">Prontos para entrega</h2>
            <div id="kds-prontos" class="lista-kds"></div>
        </div>
    </div>
</div>
<?php html_fim(); ?>
