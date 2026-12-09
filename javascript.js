/* QR Float: JavaScript tradicional, com XMLHttpRequest e respostas HTML. */

function confirmarAcao(mensagem) {
    return window.confirm(mensagem);
}

function formatarReais(valor) {
    var numero = parseFloat(valor);
    if (isNaN(numero)) {
        numero = 0;
    }
    return 'R$ ' + numero.toFixed(2).replace('.', ',');
}

function buscarClasse(elemento, classe) {
    while (elemento && elemento !== document) {
        if ((' ' + elemento.className + ' ').indexOf(' ' + classe + ' ') >= 0) {
            return elemento;
        }
        elemento = elemento.parentNode;
    }
    return null;
}

function textoElemento(elemento) {
    if (!elemento) {
        return '';
    }
    if (typeof elemento.textContent != 'undefined') {
        return elemento.textContent;
    }
    return elemento.innerText || '';
}

function marcarRequisicaoAjax(xhr) {
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
}

function adicionarAoCarrinho(carrinho, id, botao) {
    var cartao = buscarClasse(botao, 'produto-card');
    var nome;
    var precoTexto;
    var preco;

    if (!cartao) {
        return;
    }

    nome = textoElemento(cartao.getElementsByTagName('h3')[0]);
    precoTexto = textoElemento(cartao.getElementsByTagName('strong')[0]);
    precoTexto = precoTexto.replace('R$', '').replace(/\./g, '').replace(',', '.').replace(/\s/g, '');
    preco = parseFloat(precoTexto);

    if (isNaN(preco)) {
        preco = 0;
    }
    if (!carrinho[id]) {
        carrinho[id] = {
            id: parseInt(id, 10),
            nome: nome,
            preco: preco,
            quantidade: 0
        };
    }
    if (carrinho[id].quantidade < 50) {
        carrinho[id].quantidade++;
    }
}

function iniciarCarrinho() {
    var caixa = document.getElementById('carrinho');
    var carrinho = {};
    var itensBox;
    var totalBox;
    var contagemBox;
    var botaoEnvio;
    var estabelecimentoAberto;

    if (!caixa) {
        return;
    }

    itensBox = document.getElementById('carrinho-itens');
    totalBox = document.getElementById('carrinho-total');
    contagemBox = document.getElementById('carrinho-contagem');
    botaoEnvio = document.getElementById('enviar-pedido');
    estabelecimentoAberto = document.getElementById('estabelecimento-aberto');

    function desenharCarrinho() {
        var total = 0;
        var quantidadeTotal = 0;
        var temItens = false;
        var id;

        while (itensBox.firstChild) {
            itensBox.removeChild(itensBox.firstChild);
        }

        for (id in carrinho) {
            if (carrinho.hasOwnProperty(id)) {
                var item = carrinho[id];
                var subtotal = item.preco * item.quantidade;
                var linha = document.createElement('div');
                var nome = document.createElement('span');
                var controles = document.createElement('span');
                var menos = document.createElement('button');
                var quantidade = document.createElement('span');
                var mais = document.createElement('button');
                var subtotalTexto = document.createElement('span');
                var remover = document.createElement('button');

                temItens = true;
                total += subtotal;
                quantidadeTotal += item.quantidade;

                linha.className = 'linha-carrinho';
                nome.className = 'nome-carrinho';
                nome.appendChild(document.createTextNode(item.nome));
                linha.appendChild(nome);

                controles.className = 'controles-carrinho';
                menos.type = 'button';
                menos.className = 'carrinho-menos';
                menos.id = 'menos-' + id;
                menos.appendChild(document.createTextNode('-'));
                controles.appendChild(menos);

                quantidade.appendChild(document.createTextNode(' ' + item.quantidade + ' '));
                controles.appendChild(quantidade);

                mais.type = 'button';
                mais.className = 'carrinho-mais';
                mais.id = 'mais-' + id;
                mais.appendChild(document.createTextNode('+'));
                controles.appendChild(mais);

                subtotalTexto.className = 'subtotal-carrinho';
                subtotalTexto.appendChild(document.createTextNode(formatarReais(subtotal)));
                controles.appendChild(subtotalTexto);

                remover.type = 'button';
                remover.className = 'carrinho-remover';
                remover.id = 'remover-' + id;
                remover.appendChild(document.createTextNode('Remover'));
                controles.appendChild(remover);
                linha.appendChild(controles);
                itensBox.appendChild(linha);
            }
        }

        if (!temItens) {
            var vazio = document.createElement('p');
            vazio.className = 'texto-secundario';
            vazio.appendChild(document.createTextNode('Seu carrinho está vazio.'));
            itensBox.appendChild(vazio);
        }

        totalBox.innerHTML = formatarReais(total);
        contagemBox.innerHTML = '(' + quantidadeTotal + ')';
        botaoEnvio.disabled = !temItens || !estabelecimentoAberto || estabelecimentoAberto.value != '1';
    }

    function restaurarCarrinho() {
        var campos = caixa.getElementsByTagName('input');
        var i;

        for (i = 0; i < campos.length; i++) {
            if (campos[i].className == 'item-pendente') {
                var partes = campos[i].value.split('|');
                var id = parseInt(partes[0], 10);
                var quantidade = parseInt(partes[1], 10);
                var botao = document.getElementById('adicionar-' + id);
                var j;

                if (botao && quantidade > 0) {
                    for (j = 0; j < quantidade && j < 50; j++) {
                        adicionarAoCarrinho(carrinho, String(id), botao);
                    }
                }
            }
        }

        var observacoesPendentes = document.getElementById('observacoes-pendente');
        var observacoesPedido = document.getElementById('observacoes-pedido');
        if (observacoesPendentes && observacoesPedido && observacoesPendentes.value != '') {
            observacoesPedido.value = observacoesPendentes.value;
        }
        desenharCarrinho();
    }

    function enviarPedido() {
        var token = document.getElementById('token-mesa').value;
        var csrf = document.getElementById('csrf-pedido').value;
        var observacoes = document.getElementById('observacoes-pedido').value;
        var retorno = document.getElementById('retorno-pedido');
        var dados = 'token=' + encodeURIComponent(token);
        var id;
        var xhr;

        for (id in carrinho) {
            if (carrinho.hasOwnProperty(id)) {
                dados += '&produto_id[]=' + encodeURIComponent(carrinho[id].id);
                dados += '&quantidade[]=' + encodeURIComponent(carrinho[id].quantidade);
            }
        }
        dados += '&csrf=' + encodeURIComponent(csrf);
        dados += '&observacoes=' + encodeURIComponent(observacoes);

        retorno.innerHTML = 'Enviando pedido...';
        botaoEnvio.disabled = true;
        xhr = new XMLHttpRequest();
        xhr.open('POST', 'enviar_pedido.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
        marcarRequisicaoAjax(xhr);

        xhr.onreadystatechange = function() {
            if (xhr.readyState == 4) {
                botaoEnvio.disabled = false;
                retorno.innerHTML = xhr.responseText;

                if (xhr.status == 200) {
                    carrinho = {};
                    desenharCarrinho();
                    document.getElementById('observacoes-pedido').value = '';
                } else if (xhr.status == 401) {
                    window.location.href = '../clientes/login.php?token=' + encodeURIComponent(token);
                } else if (xhr.responseText == '') {
                    retorno.innerHTML = '<div class="cliente-mensagem cliente-erro">Não foi possível enviar o pedido. Tente novamente.</div>';
                }
            }
        };
        xhr.send(dados);
    }

    function resumoCarrinho() {
        var resumo = 'Enviar pedido da mesa?\n';
        var id;

        for (id in carrinho) {
            if (carrinho.hasOwnProperty(id)) {
                resumo += carrinho[id].quantidade + ' x ' + carrinho[id].nome + '\n';
            }
        }
        resumo += 'Total: ' + totalBox.innerHTML;
        return resumo;
    }

    document.onclick = function(evento) {
        evento = evento || window.event;
        var alvo = evento.target || evento.srcElement;
        var botao = buscarClasse(alvo, 'adicionar');
        var id;

        if (botao) {
            if (!estabelecimentoAberto || estabelecimentoAberto.value != '1') {
                return;
            }
            id = botao.id.replace('adicionar-', '');
            adicionarAoCarrinho(carrinho, id, botao);
            desenharCarrinho();
            return;
        }

        botao = buscarClasse(alvo, 'carrinho-mais');
        if (botao) {
            id = botao.id.replace('mais-', '');
            if (carrinho[id] && carrinho[id].quantidade < 50) {
                carrinho[id].quantidade++;
            }
            desenharCarrinho();
            return;
        }

        botao = buscarClasse(alvo, 'carrinho-menos');
        if (botao) {
            id = botao.id.replace('menos-', '');
            if (carrinho[id]) {
                carrinho[id].quantidade--;
                if (carrinho[id].quantidade <= 0) {
                    delete carrinho[id];
                }
            }
            desenharCarrinho();
            return;
        }

        botao = buscarClasse(alvo, 'carrinho-remover');
        if (botao) {
            delete carrinho[botao.id.replace('remover-', '')];
            desenharCarrinho();
            return;
        }

        if (alvo && alvo.id == 'enviar-pedido') {
            if (window.confirm(resumoCarrinho())) {
                enviarPedido();
            }
        }
    };

    desenharCarrinho();
    restaurarCarrinho();
}

function iniciarBuscaProdutos() {
    var campo = document.getElementById('busca-produtos');
    if (!campo) {
        return;
    }

    campo.onkeyup = function() {
        var termo = campo.value.toLowerCase();
        var elementos = document.getElementsByTagName('div');
        var i;

        for (i = 0; i < elementos.length; i++) {
            if ((' ' + elementos[i].className + ' ').indexOf(' cliente-produto ') >= 0) {
                var texto = textoElemento(elementos[i]).toLowerCase();
                elementos[i].style.display = texto.indexOf(termo) >= 0 ? 'inline-block' : 'none';
            }
        }

        for (i = 0; i < elementos.length; i++) {
            if ((' ' + elementos[i].className + ' ').indexOf(' cliente-secao ') >= 0) {
                var produtos = elementos[i].getElementsByTagName('div');
                var encontrou = false;
                var j;

                for (j = 0; j < produtos.length; j++) {
                    if ((' ' + produtos[j].className + ' ').indexOf(' cliente-produto ') >= 0 && produtos[j].style.display != 'none') {
                        encontrou = true;
                    }
                }
                elementos[i].style.display = encontrou ? 'block' : 'none';
            }
        }
    };
}

function iniciarKds() {
    var painel = document.getElementById('kds');
    var ocupado = false;

    if (!painel) {
        return;
    }

    function consultarPedidos() {
        if (ocupado) {
            return;
        }
        ocupado = true;

        var xhr = new XMLHttpRequest();
        xhr.open('GET', 'consultar_pedidos.php?hora=' + new Date().getTime(), true);
        marcarRequisicaoAjax(xhr);
        xhr.onreadystatechange = function() {
            if (xhr.readyState == 4) {
                ocupado = false;
                if (xhr.status == 200) {
                    document.getElementById('kds-colunas').innerHTML = xhr.responseText;
                    document.getElementById('kds-horario').innerHTML = (new Date()).toLocaleTimeString();
                    document.getElementById('kds-mensagem').innerHTML = '';
                } else {
                    document.getElementById('kds-mensagem').innerHTML = xhr.responseText;
                }
            }
        };
        xhr.send(null);
    }

    document.onclick = function(evento) {
        evento = evento || window.event;
        var alvo = evento.target || evento.srcElement;
        var botao = buscarClasse(alvo, 'kds-avancar');
        var partes;

        if (!botao) {
            return;
        }

        partes = botao.id.split('-');
        if (partes.length != 3) {
            return;
        }

        botao.disabled = true;
        var xhr = new XMLHttpRequest();
        xhr.open('POST', 'atualizar_status.php', true);
        xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded; charset=UTF-8');
        marcarRequisicaoAjax(xhr);
        xhr.onreadystatechange = function() {
            if (xhr.readyState == 4) {
                document.getElementById('kds-mensagem').innerHTML = xhr.responseText;
                if (xhr.status == 200) {
                    consultarPedidos();
                }
            }
        };
        xhr.send('csrf=' + encodeURIComponent(document.getElementById('kds-csrf').value) +
            '&id=' + encodeURIComponent(partes[2]) +
            '&status=' + encodeURIComponent(partes[1]));
    };

    consultarPedidos();
    window.setInterval(consultarPedidos, 5000);
}

function iniciarHistoricoCliente() {
    var historico = document.getElementById('historico-cliente');
    var ocupado = false;

    if (!historico) {
        return;
    }

    function atualizarStatus() {
        if (ocupado) {
            return;
        }
        ocupado = true;

        var xhr = new XMLHttpRequest();
        xhr.open('GET', 'consultar_pedidos.php?hora=' + new Date().getTime(), true);
        marcarRequisicaoAjax(xhr);
        xhr.onreadystatechange = function() {
            if (xhr.readyState == 4) {
                ocupado = false;
                if (xhr.status == 200) {
                    var temporario = document.createElement('div');
                    var estados;
                    var i;
                    temporario.innerHTML = xhr.responseText;
                    estados = temporario.getElementsByTagName('span');

                    for (i = 0; i < estados.length; i++) {
                        var estadoAtual = document.getElementById(estados[i].id);
                        if (estadoAtual) {
                            estadoAtual.innerHTML = estados[i].innerHTML;
                        }
                    }
                }
            }
        };
        xhr.send(null);
    }

    atualizarStatus();
    window.setInterval(atualizarStatus, 15000);
}

function iniciarQrFloat() {
    iniciarCarrinho();
    iniciarBuscaProdutos();
    iniciarKds();
    iniciarHistoricoCliente();
}

if (window.addEventListener) {
    window.addEventListener('load', iniciarQrFloat, false);
} else if (window.attachEvent) {
    window.attachEvent('onload', iniciarQrFloat);
}