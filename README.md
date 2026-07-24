# 🎟️ Sistema de Rifas Digital — Edição 1.1

Um sistema web moderno e responsivo para gerenciamento, reserva e sorteio de rifas online (numeração de 1 a 1000). O projeto simula a experiência de compra de bilhetes e conta com um painel administrativo integrado para realização de sorteios em tempo real.

---

## 🚀 Funcionalidades

- **Visual Premium Dark & Neon:** Interface moderna construída com Tailwind CSS.
- **Reserva Reativa:** Seleção dinâmica de múltiplos números da sorte com indicação visual de status (Disponível, Selecionado, Ocupado).
- **Painel do Administrador Oculto:** Área restrita para criação de novas premiações e sorteio automatizado.
- **Relatório de Vitória Completo:** O sistema exibe o número sorteado, o nome do ganhador e calcula automaticamente o total de cotas que o usuário possuía através de cruzamento de dados (`INNER JOIN` e `COUNT`).

---

## 🛠️ Tecnologias Utilizadas

- **Front-end:** HTML5, JavaScript (ES6+), Tailwind CSS (via CDN).
- **Back-end:** PHP 8.x (Arquitetura orientada a APIs RESTful).
- **Banco de Dados:** MySQL / PDO (Transações seguras com `beginTransaction` e `commit`).

---

## 🧪 Dados para Teste

Para que a comunidade possa testar as diferentes visões do projeto, utilize as credenciais abaixo na tela de login (`login.html`):

### 🔧 Acesso Administrador (Gerenciar e Sortear)
- **E-mail:** `admin@hotmail.com`
- **Senha:** *(00000)*

### 👤 Acesso Cliente (Comprar Bilhetes)
- **E-mail:** `cliente@teste.com` (ou qualquer outro e-mail cadastrado na tela de registro)
- **Senha:** *(Insira a senha correspondente)*

---

## 📦 Como Rodar o Projeto Localmente

### Pré-requisitos
- Servidor local instalado (XAMPP, WampServer ou PHP + MySQL nativos).

### Passo a Passo
1. Clone este repositório:

   git clone https://github.com/SEU-USUARIO/NOME-DO-REPOSITORIO.git
###  Mova a pasta do projeto para o diretório de arquivos do seu servidor (ex: C:/xampp/htdocs/).

### Importe o banco de dados utilizando o script SQL contido na pasta (se houver um arquivo .sql).

### Renomeie o arquivo conexao.example.php para conexao.php e configure as credenciais do seu banco de dados local.

### Inicie os serviços do Apache e MySQL no seu painel de controle.

### Acesse no navegador: http://localhost/nome-da-pasta/login.html

