<?php
require_once '../verifica_acesso.php';
$perfil = exigir_acesso(array('admin','cozinha','garcom'));
require_once '../funcoes.php';
html_inicio('Painel da equipe', '../');
?>
<div class="equipe-layout"><div class="equipe-topo"><strong>FLOAT PUB — EQUIPE</strong><span><?php echo h(!empty($_SESSION['usuario_nome']) ? $_SESSION['usuario_nome'] : $_SESSION['funcionario_nome']); ?> (<?php echo h($perfil); ?>)</span><a href="logout.php">Sair</a></div><h1>Painel de atendimento</h1>
<?php if ($perfil == 'admin' || $perfil == 'cozinha') {
    ?><a class="equipe-atalho" href="../cozinha/kds.php">Abrir painel da cozinha</a><?php
} ?>
<?php if ($perfil == 'admin' || $perfil == 'garcom') {
    ?><a class="equipe-atalho" href="mesas.php">Mesas e atendimentos</a><a class="equipe-atalho" href="pedidos.php">Pedidos prontos / entregas</a><a class="equipe-atalho" href="pagamentos.php">Pagamentos presenciais</a><?php
} ?>
<?php if ($perfil == 'admin') {
    ?><a class="equipe-atalho" href="../admin/painel.php">Painel administrativo</a><?php
} ?>
</div>
<?php html_fim(); ?>
