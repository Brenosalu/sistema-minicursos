# Sistema de Inscrição em Minicursos

Projeto desenvolvido para a disciplina **SIN 493 – Tópicos Especiais III (Introdução à Programação Web)**, da Universidade Federal de Viçosa (UFV), Campus Rio Paranaíba, sob orientação do Prof. Bernardo Teixeira de Miranda.

## 1. Objetivo

Sistema Web de agendamento de eventos, no qual os eventos são **minicursos**. O sistema permite cadastrar usuários, entrar e sair, cadastrar e consultar minicursos, realizar inscrições (agendamentos) e cancelá-las.

## 2. Integrantes nome e matricula

- Yasmin Souza Lima -  8764
- Nome completo 2
- Nome completo 3
- Nome completo 4
- Nome completo 5

## 3. Tecnologias utilizadas

- HTML5
- CSS3
- JavaScript puro
- PHP puro
- Arquivos JSON para armazenamento dos dados (lidos e gravados pelo PHP)
- Git e GitHub para versionamento
- XAMPP (Apache e PHP) para execução local

Não foram utilizados frameworks, bibliotecas externas nem banco de dados.

## 4. Funcionalidades implementadas

1. Cadastro de usuário (nome, e-mail, senha e confirmação), sem permitir e-mail repetido.
2. Login com e-mail e senha (senhas armazenadas com `password_hash()` e conferidas com `password_verify()`).
3. Sessão PHP para manter o usuário conectado.
4. Opção **Sair**, que encerra a sessão.
5. Cadastro de minicurso (nome, descrição, data, horário e local) por qualquer usuário conectado.
6. Listagem dos minicursos cadastrados.
7. Página de detalhes de cada minicurso.
8. Agendamento (inscrição) em um minicurso.
9. Página **Meus agendamentos**, com apenas as inscrições do usuário conectado.
10. Cancelamento de agendamento, com confirmação em JavaScript.
11. Bloqueio de inscrição repetida do mesmo usuário no mesmo minicurso.
12. Mensagens de sucesso e de erro após as operações.

Outros recursos: página inicial com resumo e próximos minicursos, validações em JavaScript (campos obrigatórios, senhas iguais, botão de mostrar/ocultar senha), revalidação de todos os dados no PHP, bloqueio das páginas internas para quem não fez login e layout adaptado a telas menores.

## 5. Como executar o projeto

**Passo 1:** Instale o XAMPP e o Git.

**Passo 2:** Abra o terminal na pasta `C:\xampp\htdocs` e execute:

`git clone https://github.com/Brenosalu/sistema-minicursos.git`

**Passo 3:** Abra a pasta `sistema-minicursos` no VS Code.

**Passo 4:** Crie os arquivos JSON locais a partir dos modelos. No PowerShell, dentro da pasta do projeto, execute:

`Copy-Item dados/usuarios.json.exemplo dados/usuarios.json`

`Copy-Item dados/eventos.json.exemplo dados/eventos.json`

`Copy-Item dados/agendamentos.json.exemplo dados/agendamentos.json`

**Passo 5:** Abra o XAMPP Control Panel e inicie o Apache.

**Passo 6:** Acesse pelo navegador:

`http://localhost/sistema-minicursos/`

### Usuário de teste

Não há usuário pré-cadastrado. Para testar, clique em **Cadastrar** na tela de login, crie uma conta (a senha deve ter pelo menos 6 caracteres) e entre com ela.

## 6. Organização do projeto

- **Páginas (raiz):** `index.php` (redireciona para o login ou para o início), `login.php`, `cadastro.php`, `logout.php`, `inicio.php`, `eventos.php`, `detalhes.php`, `criar-evento.php`, `agendar.php`, `cancelar.php` e `meus-agendamentos.php`.
- `funcoes.php`: funções compartilhadas de leitura e gravação de JSON e de controle de sessão.
- `includes/`: `cabecalho.php` e `rodape.php` (início e fim do HTML, com o menu, comuns a todas as páginas) e `funcoes-agendamentos.php` (funções dos agendamentos).
- `css/estilo.css`: estilos do sistema.
- `js/`: `scripts.js` (cadastro e login) e `agendamentos.js` (confirmação de cancelamento).
- `img/`: logotipo e imagens das telas.
- `dados/`: arquivos JSON (apenas os modelos `.exemplo` vão para o GitHub) e `.htaccess`.
- `ESTRUTURA_DADOS.md`: documentação dos campos de cada arquivo JSON.

## 7. Segurança dos dados

Os arquivos JSON reais não são enviados ao GitHub: o `.gitignore` impede o versionamento deles, e o `.htaccess` da pasta `dados/` impede o acesso direto pelo navegador.

## 8. Funções compartilhadas

O arquivo `funcoes.php` disponibiliza:

- `lerJson($nomeArquivo)`: lê dados de um arquivo JSON.
- `gravarJson($nomeArquivo, $dados)`: grava dados em um arquivo JSON.
- `iniciarSessao()`: inicia ou recupera uma sessão PHP.
- `estaLogado()`: verifica se existe um usuário autenticado.
- `exigirLogin()`: restringe o acesso às páginas internas.

## 9. Estrutura padrão de uma página

Toda página usa o cabeçalho e o rodapé compartilhados:

```php
<?php
require_once 'funcoes.php';
exigirLogin();                    // somente em páginas internas

$tituloPagina = 'Minicursos';
include 'includes/cabecalho.php';
?>

<h1>Minicursos</h1>
<!-- conteúdo da página -->

<?php include 'includes/rodape.php'; ?>
```

Mensagens de sucesso e erro são gravadas na sessão antes do redirecionamento e exibidas pelo cabeçalho:

```php
$_SESSION['msg'] = ['tipo' => 'sucesso', 'texto' => 'Inscrição realizada!'];
```


