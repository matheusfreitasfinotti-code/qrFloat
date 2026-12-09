<?php

/* Protege as áreas administrativas e da equipe. */
require_once dirname(__FILE__) . '/funcoes.php';
require_once dirname(__FILE__) . '/conexao.php';
iniciar_sessao_qr();

function raiz_url_aplicacao()
{
    $script = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '';
    $diretorio = dirname($script);
    $pastas_sistema = array('admin', 'cliente', 'clientes', 'cozinha', 'equipe');

    if (in_array(basename($diretorio), $pastas_sistema, true)) {
        $diretorio = dirname($diretorio);
    }
    if ($diretorio == '.' || $diretorio == DIRECTORY_SEPARATOR) {
        $diretorio = '';
    }

    return rtrim($diretorio, '/');
}

function exigir_acesso($perfis_permitidos)
{
    global $conexao;

    if (!is_array($perfis_permitidos)) {
        $perfis_permitidos = array();
    }

    if (!empty($_SESSION['usuario_id'])) {
        $perfil_atual = 'admin';
    } elseif (!empty($_SESSION['funcionario_id'])) {
        $funcionario_id = (int)$_SESSION['funcionario_id'];
        $stmt = mysqli_prepare($conexao, 'SELECT perfil, ativo, nome FROM funcionarios WHERE id = ? LIMIT 1');

        if (!$stmt) {
            header('HTTP/1.1 500 Internal Server Error');
            exit('Não foi possível validar a sessão da equipe.');
        }

        mysqli_stmt_bind_param($stmt, 'i', $funcionario_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_bind_result($stmt, $perfil_db, $ativo_db, $nome_db);
        $valido = mysqli_stmt_fetch($stmt);
        mysqli_stmt_close($stmt);

        if (!$valido || !(int)$ativo_db) {
            unset($_SESSION['funcionario_id']);
            unset($_SESSION['funcionario_nome']);
            unset($_SESSION['funcionario_perfil']);
            $destino = raiz_url_aplicacao() . '/equipe/login.php';
            tratar_sessao_expirada($destino, 'Sua sessão da equipe expirou.');
        }

        $perfil_atual = $perfil_db;
        $_SESSION['funcionario_perfil'] = $perfil_db;
        $_SESSION['funcionario_nome'] = $nome_db;
    } else {
        $destino = raiz_url_aplicacao() . '/equipe/login.php';
        tratar_sessao_expirada($destino, 'Entre para acessar esta área.');
    }

    if (!in_array($perfil_atual, $perfis_permitidos, true)) {
        header('HTTP/1.1 403 Forbidden');
        exit('Você não tem permissão para acessar este recurso.');
    }

    return $perfil_atual;
}
