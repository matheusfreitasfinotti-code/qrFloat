<?php

require_once 'funcoes.php';
iniciar_sessao_qr();
if (!empty($_SESSION['usuario_id'])) {
    header('Location: admin/painel.php');
} else {
    header('Location: login.php');
}
exit;
