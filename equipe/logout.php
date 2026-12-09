<?php

require_once '../funcoes.php';
iniciar_sessao_qr();
unset($_SESSION['funcionario_id'], $_SESSION['funcionario_nome'], $_SESSION['funcionario_perfil']);
header('Location: login.php');
exit;
