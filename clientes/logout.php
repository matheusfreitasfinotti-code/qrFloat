<?php

require_once '../funcoes.php';
iniciar_sessao_qr();
unset($_SESSION['cliente_id'], $_SESSION['cliente_nome']);
header('Location: login.php');
exit;
