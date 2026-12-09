<?php

require_once dirname(__FILE__) . '/funcoes.php';
iniciar_sessao_qr();

if (empty($_SESSION['usuario_id'])) {
    $nome_script = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '';
    $diretorio_script = dirname($nome_script);
    $nome_diretorio = basename($diretorio_script);

    if ($nome_diretorio == 'admin' || $nome_diretorio == 'cozinha') {
        $raiz_projeto = dirname($diretorio_script);
    } else {
        $raiz_projeto = $diretorio_script;
    }

    if ($raiz_projeto == '.' || $raiz_projeto == DIRECTORY_SEPARATOR) {
        $raiz_projeto = '';
    }
    $url_login = rtrim($raiz_projeto, '/') . '/login.php';

    header('Location: ' . $url_login);
    exit;
}
