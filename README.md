<div align="center">

# QR Float

### Do QR Code à cozinha: pedidos inteligentes para mesas presenciais

[![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![JavaScript](https://img.shields.io/badge/JavaScript-F7DF1E?style=for-the-badge&logo=javascript&logoColor=1f2328)](https://developer.mozilla.org/docs/Web/JavaScript)
[![QR Code](https://img.shields.io/badge/QR_Code-000000?style=for-the-badge&logo=qrcode&logoColor=white)](https://pt.wikipedia.org/wiki/QR_Code)

**QR Float** é um sistema completo para bares e restaurantes: cada mesa possui seu próprio QR Code, que leva o cliente direto ao cardápio digital e permite enviar pedidos sem esperar por um atendente.

</div>

---

## 🎯 Proposta do projeto

O projeto foi criado para modernizar o atendimento presencial do **Float Pub**, conectando clientes, garçons, cozinha e administração em uma única experiência.

Ao escanear o QR Code da mesa, o cliente acessa um cardápio organizado por categorias, pesquisa produtos, monta seu carrinho e envia o pedido. Em seguida, o pedido aparece no painel da cozinha, atravessa um fluxo de preparação em tempo real e pode ser acompanhado pela equipe.

## ✨ Como funciona

```mermaid
flowchart LR
    A[Cliente escaneia o QR da mesa] --> B[Cardápio digital]
    B --> C[Carrinho e observações]
    C --> D[Pedido enviado]
    D --> E[Cozinha recebe o pedido]
    E --> F[Aceitar]
    F --> G[Preparar]
    G --> H[Marcar como pronto]
    H --> I[Equipe entrega na mesa]
    I --> J[Pagamento e fechamento]
```

## 🍽️ Principais recursos

### Cardápio para o cliente
- QR exclusivo associado a cada mesa.
- Produtos separados por categorias.
- Destaques e área promocional.
- Pesquisa rápida no cardápio.
- Fotos, descrição e preço dos itens.
- Carrinho de compras com observações.
- Cadastro e login opcional para acompanhar pedidos.
- Validação automática de mesa ativa e estabelecimento aberto.

### Pedidos em tempo real
- Envio do pedido diretamente para o banco de dados.
- Identificação da mesa e do cliente.
- Registro de quantidade e valor unitário.
- Histórico de pedidos do cliente.
- Atualização dos status: `Pendente`, `Aceito`, `Preparando`, `Pronto` e `Entregue`.

### Sistema da cozinha — KDS
- Painel inspirado em sistemas de gestão de cozinha.
- Separação visual entre pedidos novos, em preparação e prontos.
- Atualização automática a cada alguns segundos.
- Informações da mesa, horário, cliente e observações.
- Ações para aceitar, preparar e finalizar cada pedido.

### Gestão de mesas e QR Codes
- Cadastro, edição, ativação e desativação de mesas.
- Token exclusivo gerado para cada mesa.
- Visualização do cardápio relacionado à mesa.
- QR Code para download, impressão e acesso pela rede local.
- Controle do atendimento ativo em cada mesa.

### Área da equipe
- Login com perfil específico.
- Controle de mesas e atendimentos.
- Registro de pedidos entregues.
- Pagamentos em dinheiro, cartão ou Pix.
- Controle de saldo por pedido.

### Painel administrativo
- Resumo de mesas, produtos e pedidos.
- Gestão de categorias e produtos.
- Cadastro e controle de funcionários.
- Configuração do estabelecimento.
- Relatórios de vendas e movimentações.

## 🧑‍💻 Perfis de acesso

| Perfil | Responsabilidades |
|---|---|
| **Cliente** | Consultar cardápio, montar carrinho e acompanhar pedidos |
| **Garçom** | Gerenciar mesas, entregas e pagamentos |
| **Cozinha** | Receber pedidos e atualizar o fluxo de preparo |
| **Administrador** | Gerenciar todo o sistema, produtos, usuários e relatórios |

## 🗂️ Estrutura do projeto

```text
qrFloat/
├── admin/           # Painel administrativo
├── cliente/         # Cardápio e envio de pedidos
├── clientes/        # Conta e histórico do cliente
├── cozinha/         # KDS e atualização dos pedidos
├── equipe/          # Mesas, atendimento e pagamentos
├── imagens/         # Logotipo e imagens dos produtos
├── qrcodes/         # Materiais relacionados aos códigos QR
├── conexao.php      # Conexão com MySQL
├── config.php       # URL pública do sistema
├── funcoes.php      # Sessões, segurança e funções compartilhadas
├── javascript.js    # Carrinho, busca e atualizações em tempo real
└── estilo.css       # Interface responsiva
```

## 🛠️ Tecnologias

- **PHP** para backend e regras de negócio.
- **MySQL / MariaDB** para persistência de dados.
- **JavaScript** para interações e atualização automática da interface.
- **HTML5 e CSS3** para uma interface responsiva.
- **MySQLi com prepared statements** para consultas parametrizadas.
- **Sessões e tokens CSRF** para proteção das operações sensíveis.
- **API externa qrserver** para geração visual dos QR Codes.

## ⚙️ Requisitos

- PHP 7.4 ou superior.
- Extensão PHP `mysqli` habilitada.
- MySQL ou MariaDB.
- Apache/Nginx ou servidor PHP local.
- Conexão com internet para mostrar QR Codes gerados pela API externa.

## 🚀 Executando o projeto

1. Clone o repositório:

```bash
git clone https://github.com/matheusfreitasfinotti-code/qrFloat.git
cd qrFloat
```

2. Coloque a pasta dentro do diretório público do servidor web, como `htdocs` no XAMPP.

3. Crie o banco de dados MySQL com o nome esperado:

```sql
CREATE DATABASE qr_float CHARACTER SET utf8mb4;
```

4. Importe o banco/modelo de dados já preparado para o ambiente do projeto.

> Este repositório não inclui atualmente um arquivo `banco.sql`. Antes da primeira execução, é necessário criar as tabelas usadas pelo sistema, como `clientes`, `categorias`, `produtos`, `mesas`, `atendimentos`, `pedidos`, `itens_pedido`, `pagamentos`, `funcionarios` e `configuracoes`.

5. Ajuste a conexão em `conexao.php`:

```php
$host_bd = 'localhost';
$usuario_bd = 'root';
$senha_bd = '';
$nome_bd = 'qr_float';
```

6. Ajuste o endereço público em `config.php`:

```php
$url_base_publica = 'http://SEU-IP-ou-HOST:8080/qr_float';
```

Para usar pelo celular na mesma rede, substitua `SEU-IP-ou-HOST` pelo endereço alcançável do computador que executa o projeto.

7. Inicie o servidor e acesse:

```text
http://localhost:8080/qr_float
```

## 🔐 Segurança antes de publicar

Antes de disponibilizar o sistema na internet:

- Troque as credenciais padrão do banco de dados.
- Não use usuário `root` sem senha em produção.
- Adicione o projeto e os arquivos de configuração a um ambiente seguro.
- Configure HTTPS.
- Restrinja permissões das pastas de upload e configuração.
- Use um QR gerado localmente ou autorize uma API própria, caso o funcionamento dependa de internet.

## 📱 Fluxo do QR Code

Cada mesa recebe um link no seguinte formato:

```text
http://SEU-SERVIDOR/qr_float/cliente/cardapio.php?token=TOKEN_DA_MESA
```

O token permite validar a mesa antes de liberar o cardápio. Assim, um QR inválido ou uma mesa desativada não pode iniciar pedidos.

## 🧪 Funcionalidades futuras

- Exportação de pedidos em impressora térmica.
- Geração local dos QR Codes.
- Notificações sonoras e visuais na cozinha.
- Aplicativo ou PWA para uso offline.
- Integração com meios de pagamento digitais.
- Dashboard avançado de vendas e ocupação.
- Histórico completo de logs e ações administrativas.

## 📄 Licença

Projeto acadêmico/desenvolvido para demonstração e uso em ambiente local. Defina uma licença antes de abrir a utilização comercial ou a contribuição pública.

---

<div align="center">

**QR Float — menos filas, mais agilidade e uma experiência mais moderna na mesa.**

</div>
