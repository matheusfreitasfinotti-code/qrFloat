<?php
require_once '../conexao.php';
require_once '../funcoes.php';
require_once '../config.php';
iniciar_sessao_qr();

$token = isset($_GET['token']) ? trim($_GET['token']) : '';
$mesa = false;

if ($token != '' && strlen($token) <= 64) {
    $stmt_mesa = mysqli_prepare($conexao, 'SELECT id, numero FROM mesas WHERE token = ? AND status = 1 LIMIT 1');
    mysqli_stmt_bind_param($stmt_mesa, 's', $token);
    mysqli_stmt_execute($stmt_mesa);
    mysqli_stmt_bind_result($stmt_mesa, $mesa_id, $mesa_numero);
    if (mysqli_stmt_fetch($stmt_mesa)) {
        $mesa = array('id' => $mesa_id, 'numero' => $mesa_numero);
    }
    mysqli_stmt_close($stmt_mesa);
}

$config_query = mysqli_query($conexao, 'SELECT nome_estabelecimento, logotipo, telefone, horario_funcionamento, funcionando, url_base FROM configuracoes WHERE id = 1');
$configuracao = $config_query ? mysqli_fetch_assoc($config_query) : false;
if (!$configuracao) {
    $configuracao = array(
        'nome_estabelecimento' => 'Float Pub',
        'logotipo' => '',
        'telefone' => '',
        'horario_funcionamento' => '',
        'funcionando' => 1,
        'url_base' => $url_base_publica
    );
}

$estabelecimento_aberto = (int)$configuracao['funcionando'];
$categorias = array();
$produtos = array();
$destaques = array();

if ($mesa) {
    $resultado_categorias = mysqli_query($conexao, 'SELECT DISTINCT c.id, c.nome, c.ordem
        FROM categorias c
        INNER JOIN produtos p ON p.categoria_id = c.id
        WHERE c.status = 1 AND p.disponivel = 1
        ORDER BY c.ordem, c.nome');
    if ($resultado_categorias) {
        while ($categoria = mysqli_fetch_assoc($resultado_categorias)) {
            $categorias[] = $categoria;
        }
        mysqli_free_result($resultado_categorias);
    }

    $stmt_produtos = mysqli_prepare($conexao, 'SELECT p.id, p.categoria_id, p.nome, p.descricao, p.preco, p.imagem, p.destaque, c.nome AS categoria
        FROM produtos p
        INNER JOIN categorias c ON c.id = p.categoria_id
        WHERE c.status = 1 AND p.disponivel = 1
        ORDER BY c.ordem, c.nome, p.nome');
    mysqli_stmt_execute($stmt_produtos);
    mysqli_stmt_bind_result($stmt_produtos, $produto_id, $categoria_id, $produto_nome, $descricao, $preco, $imagem, $destaque, $categoria_nome);

    while (mysqli_stmt_fetch($stmt_produtos)) {
        $produto = array(
            'id' => $produto_id,
            'categoria_id' => $categoria_id,
            'nome' => $produto_nome,
            'descricao' => $descricao,
            'preco' => $preco,
            'imagem' => $imagem,
            'destaque' => $destaque,
            'categoria' => $categoria_nome
        );
        $produtos[] = $produto;
        if ((int)$destaque === 1) {
            $destaques[] = $produto;
        }
    }
    mysqli_stmt_close($stmt_produtos);
}

$itens_pendentes = array();
$observacoes_pendentes = '';
if (
    !empty($_SESSION['pedido_pendente']) &&
    isset($_SESSION['pedido_pendente']['token']) &&
    $_SESSION['pedido_pendente']['token'] === $token &&
    isset($_SESSION['pedido_pendente']['itens'])
) {
    $itens_pendentes = $_SESSION['pedido_pendente']['itens'];
    if (isset($_SESSION['pedido_pendente']['observacoes'])) {
        $observacoes_pendentes = $_SESSION['pedido_pendente']['observacoes'];
    }
}

html_inicio('Cardápio Float Pub', '../');
?>
<div class="cliente-layout cliente-cardapio" id="topo">
    <div class="cliente-cabecalho">
        <div class="cliente-marca">
            <?php if ($configuracao['logotipo'] != '') { ?>
                <img src="../<?php echo h($configuracao['logotipo']); ?>" alt="Logotipo do Float Pub">
            <?php } else { ?>
                <strong>FLOAT PUB</strong>
            <?php } ?>
            <span><?php echo h($configuracao['nome_estabelecimento']); ?></span>
        </div>
        <div class="cliente-informacoes">
            <?php if ($configuracao['telefone'] != '') {
                ?><span><?php echo h($configuracao['telefone']); ?></span><?php
            } ?>
            <?php if ($configuracao['horario_funcionamento'] != '') {
                ?><span><?php echo h($configuracao['horario_funcionamento']); ?></span><?php
            } ?>
            <?php if ($mesa) {
                ?><strong class="cliente-mesa">Mesa <?php echo (int)$mesa['numero']; ?></strong><?php
            } ?>
        </div>
    </div>

    <div class="cliente-conta-links">
        <?php if (!empty($_SESSION['cliente_id'])) { ?>
            <span>Olá, <?php echo h($_SESSION['cliente_nome']); ?></span>
            <a href="../clientes/pedidos.php">Meus pedidos</a>
            <a href="../clientes/perfil.php">Perfil</a>
            <a href="../clientes/logout.php">Sair</a>
        <?php } else { ?>
            <a href="../clientes/login.php?token=<?php echo rawurlencode($token); ?>">Entrar</a>
            <a href="../clientes/cadastro.php?token=<?php echo rawurlencode($token); ?>">Criar conta</a>
        <?php } ?>
    </div>

    <div class="cliente-hero">
        <p class="cliente-etiqueta">CARDÁPIO DIGITAL</p>
        <h1>Peça à sua mesa</h1>
        <p>Escolha seus favoritos. A equipe prepara seu pedido.</p>
        <?php if (!$estabelecimento_aberto) { ?>
            <p class="cliente-mensagem cliente-aviso">No momento, o estabelecimento está fechado para novos pedidos.</p>
        <?php } else { ?>
            <p class="cliente-mensagem cliente-sucesso">Aberto para novos pedidos.</p>
        <?php } ?>
    </div>

    <?php if (!$mesa) { ?>
        <div class="cliente-mensagem cliente-erro">Este QR Code é inválido ou a mesa está desativada. Peça ajuda à equipe do Float Pub.</div>
    <?php } else { ?>
        <div class="cliente-busca">
            <label for="busca-produtos">Pesquisar no cardápio</label>
            <input type="text" id="busca-produtos" value="">
        </div>

        <?php if (count($destaques) > 0) { ?>
            <div class="cliente-promocoes">
                <h2>Em destaque</h2>
                <div class="cliente-grade">
                    <?php foreach ($destaques as $produto) {
                        $imagem_produto = $produto['imagem'] != '' ? '../' . $produto['imagem'] : '../imagens/produtos/placeholder.jpg';
                        ?>
                        <div class="produto-card cliente-produto">
                            <img class="produto-foto" src="<?php echo h($imagem_produto); ?>" alt="<?php echo h($produto['nome']); ?>">
                            <div class="produto-info">
                                <p class="cliente-selo">Destaque</p>
                                <h3 class="nome-produto"><?php echo h($produto['nome']); ?></h3>
                                <p><?php echo h($produto['descricao']); ?></p>
                                <div class="produto-rodape">
                                    <strong class="valor-produto"><?php echo moeda($produto['preco']); ?></strong>
                                    <button type="button" class="botao botao-verde adicionar" id="adicionar-<?php echo (int)$produto['id']; ?>" <?php echo $estabelecimento_aberto ? '' : 'disabled="disabled"'; ?>>Adicionar</button>
                                </div>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>

        <div class="cliente-categorias" id="categorias">
            <?php foreach ($categorias as $categoria) { ?>
                <a href="#categoria-<?php echo (int)$categoria['id']; ?>"><?php echo h($categoria['nome']); ?></a>
            <?php } ?>
        </div>

        <?php if (count($produtos) == 0) { ?>
            <p class="cliente-mensagem cliente-aviso">O cardápio está sendo atualizado. Volte em instantes.</p>
        <?php } ?>

        <?php foreach ($categorias as $categoria) {
            $tem_produto = false;
            foreach ($produtos as $produto) {
                if ((int)$produto['categoria_id'] == (int)$categoria['id']) {
                    $tem_produto = true;
                }
            }
            if (!$tem_produto) {
                continue;
            }
            ?>
            <div class="cliente-secao" id="categoria-<?php echo (int)$categoria['id']; ?>">
                <h2><?php echo h($categoria['nome']); ?></h2>
                <div class="cliente-grade">
                    <?php foreach ($produtos as $produto) {
                        if ((int)$produto['categoria_id'] != (int)$categoria['id']) {
                            continue;
                        }
                        $imagem_produto = $produto['imagem'] != '' ? '../' . $produto['imagem'] : '../imagens/produtos/placeholder.jpg';
                        ?>
                        <div class="produto-card cliente-produto">
                            <img class="produto-foto" src="<?php echo h($imagem_produto); ?>" alt="<?php echo h($produto['nome']); ?>">
                            <div class="produto-info">
                                <h3 class="nome-produto"><?php echo h($produto['nome']); ?></h3>
                                <p><?php echo h($produto['descricao']); ?></p>
                                <div class="produto-rodape">
                                    <strong class="valor-produto"><?php echo moeda($produto['preco']); ?></strong>
                                    <button type="button" class="botao botao-verde adicionar" id="adicionar-<?php echo (int)$produto['id']; ?>" <?php echo $estabelecimento_aberto ? '' : 'disabled="disabled"'; ?>>Adicionar</button>
                                </div>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>

        <div class="carrinho cliente-carrinho" id="carrinho">
            <input type="hidden" id="token-mesa" value="<?php echo h($token); ?>">
            <input type="hidden" id="csrf-pedido" value="<?php echo h(csrf_token()); ?>">
            <input type="hidden" id="observacoes-pendente" value="<?php echo h($observacoes_pendentes); ?>">
            <input type="hidden" id="estabelecimento-aberto" value="<?php echo $estabelecimento_aberto ? 1 : 0; ?>">
            <div style="display:none;">
                <?php foreach ($itens_pendentes as $id_pendente => $quantidade_pendente) { ?>
                    <input type="hidden" class="item-pendente" value="<?php echo (int)$id_pendente . '|' . (int)$quantidade_pendente; ?>">
                <?php } ?>
            </div>
            <h2>Seu pedido <span id="carrinho-contagem">(0)</span></h2>
            <?php if (count($itens_pendentes) > 0) { ?>
                <p class="cliente-mensagem cliente-aviso">Carrinho recuperado após o login. Confira os itens; disponibilidade e preços serão validados ao enviar.</p>
            <?php } ?>
            <div id="carrinho-itens"><p class="texto-secundario">Seu carrinho está vazio.</p></div>
            <label for="observacoes-pedido">Observações do pedido (opcional)</label>
            <textarea id="observacoes-pedido" rows="3"></textarea>
            <div class="total-carrinho">Total <strong id="carrinho-total">R$ 0,00</strong></div>
            <button type="button" class="botao botao-verde" id="enviar-pedido" disabled="disabled" <?php echo $estabelecimento_aberto ? '' : 'disabled="disabled"'; ?>>Confirmar pedido</button>
            <div id="retorno-pedido"></div>
        </div>
    <?php } ?>

    <div class="cliente-navegacao-fixa">
        <a href="#topo">Início</a>
        <a href="#categorias">Categorias</a>
        <?php if (!empty($_SESSION['cliente_id'])) { ?>
            <a href="../clientes/pedidos.php">Pedidos</a>
            <a href="../clientes/perfil.php">Perfil</a>
        <?php } else { ?>
            <a href="../clientes/login.php?token=<?php echo rawurlencode($token); ?>">Perfil</a>
        <?php } ?>
        <a href="#carrinho">Carrinho</a>
    </div>
</div>
<?php html_fim(); ?>
