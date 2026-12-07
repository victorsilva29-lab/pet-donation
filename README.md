# Pet Donation

Sistema web para divulgar animais, receber solicitações de adoção e acompanhar a análise, a reserva e a retirada dos pets pela ONG.

## Objetivo

O projeto aproxima pessoas interessadas em adotar de uma ONG, centralizando a divulgação dos animais, o envio e a análise das solicitações e o acompanhamento do prazo de retirada. A área administrativa organiza os cadastros e mantém o histórico das decisões.

Este guia explica como preparar uma máquina de desenvolvimento, executar o sistema localmente, criar o primeiro administrador, configurar os e-mails e localizar cada parte do código. Os exemplos de instalação pressupõem um banco novo. Se você recebeu dados existentes, preserve o `.env`, o banco e as mídias antes de começar.

## Sumário

1. [Funcionalidades](#1-funcionalidades)
2. [Tecnologias utilizadas](#2-tecnologias-utilizadas)
3. [Requisitos da máquina](#3-requisitos-da-máquina)
4. [Instalação local](#4-instalação-local)
5. [Primeiro administrador](#5-primeiro-administrador)
6. [Banco de dados](#6-banco-de-dados)
7. [Fotos vídeos e demonstração](#7-fotos-vídeos-e-demonstração)
8. [Recuperação de senha e e-mails](#8-recuperação-de-senha-e-e-mails)
9. [Processos de desenvolvimento](#9-processos-de-desenvolvimento)
10. [Estrutura do projeto](#10-estrutura-do-projeto)
11. [Mapa das telas](#11-mapa-das-telas)
12. [Testes e formatação](#12-testes-e-formatação)
13. [Atualizações e backups](#13-atualizações-e-backups)
14. [Problemas comuns](#14-problemas-comuns)
15. [Docker e publicação](#15-docker-e-publicação)
16. [Imagens do repositório](#16-imagens-do-repositório)
17. [Autoria e informações adicionais](#17-autoria-e-informações-adicionais)
18. [Referências](#18-referências)

## 1. Funcionalidades

### Visitantes e adotantes

- Página inicial com pets em destaque e explicação da adoção.
- Catálogo com busca por nome, espécie, porte e sexo, ordenação e paginação.
- Visualização dos pets em grade ou lista.
- Perfil do animal com localização, características, fotos e vídeo quando cadastrado.
- Galeria ampliada sobre a página, sem abrir outra aba.
- Cadastro de usuário, login, logout e recuperação de senha por e-mail.
- Retorno ao pet escolhido após entrar ou criar uma conta pelo botão de adoção.
- Solicitação de adoção e acompanhamento dos próprios pedidos, com filtros e desistência.
- Filtros nas listagens administrativas de pets, solicitações e histórico, incluindo busca pelo adotante, situação, tipo de animal e intervalo de datas conforme a tela.
- Páginas de contato, perguntas frequentes, adoção responsável e uso dos dados.

### Administração

- Painel com indicadores, pendências, gráfico e atividades recentes.
- Cadastro e edição de pets com local de retirada definido no cadastro institucional da ONG.
- Até dez fotos por animal e vídeo opcional.
- Inativação com motivo, reativação e exclusão definitiva confirmada pelo nome.
- Análise dos pedidos, aprovação da reserva e confirmação da retirada.
- Histórico de adoções com foto e filtros.
- Consulta de usuários e cadastro, desativação e reativação de administradores.
- Configuração dos dados públicos da ONG.
- Registro das ações administrativas, incluindo cadastro e edição de pets e criação de administradores.
- Mensagens de sucesso centralizadas, com botão OK personalizado.
- Filtro por data inicial e final no painel administrativo. Ele altera as contagens de novos cadastros, as solicitações ativas enviadas no período, os pets adotados no período e o gráfico de adoções concluídas. Os totais de pets, disponibilidade e usuários continuam mostrando a situação atual.
- Totalização das listagens de pets, solicitações e histórico com base em todos os registros encontrados pelos filtros, não apenas nos itens da página atual.
- Impressão dos relatórios de pets, solicitações e histórico nas próprias telas. A impressão respeita os filtros e inclui todas as páginas; o navegador permite imprimir em papel A4 ou salvar como PDF.
- Mascaramento dos e-mails na consulta administrativa de usuários. A tela mostra parte do endereço e o domínio, sem alterar o e-mail guardado no banco nem afetar login ou recuperação de senha.

### Relatórios e privacidade na administração

O painel aceita `data_inicio` e `data_fim` no formato `AAAA-MM-DD`. As datas podem ser usadas juntas ou separadamente. Se a data inicial for posterior à final, o sistema informa o erro em português. A data final considera o dia inteiro no fuso `America/Sao_Paulo`. Sem datas preenchidas, o painel conserva o gráfico dos últimos meses e os indicadores no formato atual. Quando há um período, o gráfico, as contagens de novos cadastros, as solicitações ativas enviadas dentro do intervalo e os pets cuja adoção foi concluída nessas datas são filtrados. Os totais de pets, disponíveis e usuários continuam representando a situação atual.

Nas telas `/admin/pets`, `/admin/adocoes` e `/admin/historico`, o botão **Imprimir relatório** abre uma versão de impressão em outra aba usando os filtros que já estavam selecionados. Essa versão consulta todos os resultados correspondentes, sem limitar o relatório à página exibida. A janela de impressão do navegador permite escolher uma impressora ou **Salvar como PDF**. O cabeçalho usa a logo do sistema, o título, os filtros e o horário de emissão. As tabelas repetem os títulos das colunas nas páginas impressas e evitam dividir uma linha entre páginas.

Os totais das três listagens também são calculados sobre o conjunto filtrado completo. Em pets, o resumo separa disponíveis, reservados, adotados e indisponíveis/inativos. Em solicitações e histórico, a contagem é agrupada pelos status já definidos em `Adoption::STATUS_LABELS`. Se não houver resultados, o total apresentado é zero.

Na listagem administrativa de usuários, `User::maskedEmail()` gera uma representação para exibição, por exemplo `mar••••••@gmail.com`. O endereço completo não é renderizado nessa listagem, em atributos ou no texto de ajuda; ele continua inalterado no banco para os fluxos de autenticação e comunicação do sistema. O ícone de cadeado identifica a proteção visual.

### Regras da adoção

1. O interessado entra em uma conta de usuário e envia uma mensagem sobre o animal.
2. O pedido fica em análise. O prazo de retirada ainda não começou.
3. Se aprovado, o pet fica reservado por sete dias. O endereço ou link do mapa vem do cadastro da ONG e é registrado como local de retirada da solicitação.
4. O adotante comparece durante o atendimento da ONG, dentro desse prazo. Não há agendamento de data ou horário no sistema atual.
5. Para concluir, o administrador confirma o termo assinado e a entrega do pet.
6. Sem retirada, a reserva expira e o animal volta a ficar disponível, conforme suas condições atuais.

Administradores não podem adotar nem aprovar uma solicitação feita por uma conta administrativa. Cada usuário consulta apenas seus próprios pedidos. O sistema impede pedidos duplicados em andamento para o mesmo usuário e animal. E-mails de status são enviados quando a solicitação é criada, reservada, recusada, cancelada, expira ou é concluída; observações internas da ONG não fazem parte dessas mensagens.

Inativar preserva mídias e histórico e cancela pedidos em análise; uma reserva aprovada precisa ser resolvida antes da inativação. Excluir definitivamente remove o pet, suas mídias e todos os pedidos vinculados. Não há lixeira.

Os prazos de adoção e os filtros de data das solicitações são apresentados no horário de Brasília (`America/Sao_Paulo`). A idade é texto, como `2 anos`. O escopo desta versão inclui busca por nome, espécie, porte e sexo e controle de desativação de administradores. Filtros públicos por idade e cidade e bloqueio de usuários comuns foram retirados do escopo da apresentação.

## 2. Tecnologias utilizadas

| Tecnologia | Finalidade |
| --- | --- |
| PHP 8.5 | Ambiente utilizado no desenvolvimento e na validação local. |
| Laravel 13 | Rotas, autenticação, validação, sessões, banco, notificações e agendador. A versão fixada no lock é 13.40.0. |
| Blade | Templates HTML em `resources/views`. |
| Eloquent ORM | Modelos e relacionamentos do banco. |
| SQLite | Banco local padrão, em um arquivo. |
| Bootstrap 5.3.3 | Base responsiva e componentes carregados por CDN no layout. |
| CSS e JavaScript próprios | Aparência e interações em `public/css` e `public/js`. |
| Composer 2 | Dependências PHP pelas versões do `composer.lock`. |
| Node.js e npm | Ferramentas de frontend e desenvolvimento integrado. |
| Vite 8 e Tailwind CSS 4 | Pipeline configurado em `vite.config.js` e `resources/css/app.css`. |
| PHPUnit 12 | Testes automatizados. A versão fixada no lock é 12.5.43. |
| Laravel Pint | Formatação do código PHP. |
| Laravel Tinker | Console interativo de manutenção local. |
| Laravel Pail e Pao | Ferramentas auxiliares de desenvolvimento e saída dos comandos. |
| Laravel Boost | Apoio aos agentes de desenvolvimento; não é exigido para usar o site. |
| SMTP do Gmail | Serviço já utilizado para recuperação de senha. |
| Docker Compose e Apache | Estrutura existente para execução no servidor Linux. |

**Frontend atual:** as páginas usam Blade, Bootstrap por CDN e arquivos de `public`. O layout principal não chama `@vite`. Portanto, essas telas podem funcionar sem `npm run dev` aberto. Vite/Tailwind estão configurados, mas não substituem automaticamente os estilos atuais. Não existe uma aplicação React ou Vue separada.

As versões PHP estão em `composer.lock`. O `package.json` contém as faixas JavaScript. Esta cópia não possui `package-lock.json`; `npm install` gera esse arquivo. Use `npm ci` somente quando houver um lock válido e correspondente ao projeto.

## 3. Requisitos da máquina

### PHP e Composer

Use **PHP 8.5** para reproduzir o ambiente validado. Embora o `composer.json` declare `^8.3`, as versões fixadas das dependências também têm requisitos próprios. Confira a compatibilidade do conjunto instalado.

No Windows e macOS, o Laravel Herd é uma opção para instalar PHP. Instale também Composer 2. No Linux, use uma instalação PHP CLI compatível com a versão desejada e suas extensões. Os links oficiais estão ao fim do guia.

Para preparar um Windows novo:

1. Baixe o instalador do Herd no site oficial e conclua a instalação.
2. No Herd, disponibilize/selecione PHP 8.5. Se sua instalação já fornecer Composer, não instale uma segunda cópia sem necessidade; confira `composer --version`.
3. Caso Composer não esteja disponível, use o instalador oficial para Windows e aponte-o para o PHP 8.5 instalado. Evite selecionar por engano um PHP antigo do XAMPP.
4. Instale Node.js compatível com o projeto se for usar npm/Vite ou o comando integrado de desenvolvimento. O instalador inclui npm.
5. Feche e abra o terminal para carregar o `PATH` atualizado. No Visual Studio Code, abra a pasta raiz pelo menu **Arquivo → Abrir Pasta** e abra **Terminal → Novo Terminal**.
6. Execute as verificações abaixo. Só avance quando o terminal encontrar os programas e a versão correta de PHP.

No Linux, os nomes e versões disponíveis nos pacotes variam por distribuição. Por exemplo, o PHP padrão de uma instalação Debian antiga pode ser anterior ao exigido. Instale PHP CLI 8.5 e as extensões SQLite, XML, mbstring, cURL e ZIP por uma fonte compatível com sua distribuição; depois instale Composer e, se necessário, Node. Não copie comandos de inclusão de repositórios de outra versão do sistema operacional. No macOS, configure a versão do PHP no Herd e confira os executáveis no terminal da mesma forma.

Confira no terminal:

```text
php -v
php --ini
php -m
composer --version
```

Extensões relevantes: `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `json`, `mbstring`, `openssl`, `pcre`, `PDO`, `pdo_sqlite`, `session`, `sqlite3`, `tokenizer`, `xml` e `xmlwriter`. A extensão `zip` ou a ferramenta `unzip` auxilia o Composer. `gd` é útil para recursos/testes com imagens; `pdo_mysql` só será necessário ao escolher MySQL.

### Node e outros programas

Para usar o pipeline de frontend, instale Node compatível, por exemplo **22.12 ou superior na linha 22**, ou uma versão LTS mais recente aceita pelas dependências. O Vite 8 exige Node 20.19+ ou 22.12+.

```text
node --version
npm --version
```

Use um editor/IDE e um navegador atualizado com suporte a `dialog`. Git é útil para o versionamento. Docker é opcional e não é exigido na instalação local abaixo.

SQLite não precisa de MySQL, PostgreSQL, phpMyAdmin ou serviço separado de banco. XAMPP também não é obrigatório. Se usar o PHP do XAMPP, confira versão e extensões: instalações antigas podem não executar o projeto.

## 4. Instalação local

Todos os comandos devem ser executados na raiz que contém `artisan`, `composer.json`, `routes` e `resources`, não em pastas de backup.

### 4.1. Obter o projeto

Extraia a versão atual, por exemplo em `C:\Projetos\pet-donation`. O repositório GitHub configurado neste projeto é [victorsilva29-lab/pet-donation](https://github.com/victorsilva29-lab/pet-donation). Para clonar, use:

```text
git clone https://github.com/victorsilva29-lab/pet-donation.git
Set-Location pet-donation
```

Se o repositório estiver privado, é necessário ter acesso concedido à conta GitHub usada no computador.

Windows PowerShell:

```powershell
Set-Location 'C:\Projetos\pet-donation'
```

Linux ou macOS, ajustando o caminho:

```bash
cd ~/projetos/pet-donation
```

### 4.2. Instalar as dependências PHP

```text
composer install
composer check-platform-reqs
```

Instale também as dependências de desenvolvimento para usar testes e Pint. Não troque `install` por `update` na primeira instalação: `update` pode alterar versões.

Se o Composer já criou `.env` a partir do exemplo, use esse arquivo. Caso ainda não exista, copie uma única vez.

PowerShell:

```powershell
if (!(Test-Path '.env')) { Copy-Item '.env.example' '.env' }
```

Bash:

```bash
if [ ! -f .env ]; then cp .env.example .env; fi
```

Não sobrescreva um `.env` existente: ele pode conter a chave e os dados de conexão necessários à cópia recebida.

### 4.3. Configurar o ambiente

Abra `.env` e confira os valores abaixo, preservando as demais configurações:

```dotenv
APP_NAME="Pet Donation"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
APP_LOCALE=pt_BR
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=pt_BR

DB_CONNECTION=sqlite

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_SECURE_COOKIE=false
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local

MAIL_MAILER=log
MAIL_FROM_ADDRESS="contato@example.com"
MAIL_FROM_NAME="Pet Donation"
```

O exemplo presume uma instalação nova, sem chave. Se recebeu uma instalação com `APP_KEY` preenchida e dados existentes, **preserve a chave**.

Para SQLite, deixe `DB_DATABASE` sem definição para usar `database/database.sqlite`, conforme `config/database.php`. Se o `.env` recebido tiver caminho absoluto de outra máquina, remova a definição ou ajuste-a. Remova/corrija também um `DB_URL` antigo.

`MAIL_MAILER=log` grava mensagens em log, sem entregar e-mails. O envio real está na seção 8. `SESSION_SECURE_COOKIE=false` permite HTTP local; produção HTTPS usa outra configuração.

Use o mesmo endereço em `APP_URL` e no navegador. Evite alternar entre `localhost` e `127.0.0.1` durante uma sessão. As mensagens de autenticação possuem tradução personalizada; definir `pt_BR` não instala sozinho traduções completas das dependências.

### 4.4. Criar o arquivo SQLite

O comando abaixo cria apenas se o arquivo ainda não existir:

```text
php -r "file_exists('database/database.sqlite') || touch('database/database.sqlite');"
```

Ele funciona com PHP no Windows, Linux e macOS. Não substitua um banco existente para resolver um erro. O SQLite é binário; não deve ser editado como texto.

### 4.5. Gerar a chave de uma instalação nova

Somente se `APP_KEY` estiver vazia:

```text
php artisan key:generate --no-interaction
```

Não gere outra chave em cada atualização. A chave participa da criptografia do Laravel e deve acompanhar a restauração de uma instalação existente.

### 4.6. Aplicar as migrações

```text
php artisan config:clear --no-interaction
php artisan migrate --no-interaction
php artisan migrate:status --no-interaction
```

`migrate` aplica as alterações pendentes. Confira se `migrate:status` apresenta as migrações como executadas.

**Não use `migrate:fresh`, `db:wipe` ou exclusão do SQLite em uma base que deseja preservar.** Esses procedimentos apagam dados. `migrate:rollback` não é uma recuperação universal: a migração que removeu o antigo agendamento não permite reversão automática e pode exigir restauração de backup.

### 4.7. Criar o link das mídias

```text
php artisan storage:link --no-interaction
```

O link `public/storage` aponta para `storage/app/public`, permitindo ao navegador carregar as mídias. Se já existir e apontar corretamente, não precisa ser recriado.

Se o Windows bloquear a criação, habilite o Modo de Desenvolvedor ou execute essa etapa com as permissões necessárias. Não apague os uploads ao tentar corrigir o link.

### 4.8. Preparar o frontend

```text
npm install --ignore-scripts
npm run build
```

A instalação baixa os pacotes declarados, sem executar scripts de instalação de dependências. O build executa o script do projeto. É necessária conexão para baixar pacotes; o processamento das fontes configuradas no Vite também pode depender de internet.

As telas atuais carregam `public/css`, `public/js` e Bootstrap por CDN. Elas podem ser executadas sem manter o Vite aberto. Ao trabalhar em `resources/css` ou `resources/js`, utilize o pipeline e confira sua integração ao layout.

### 4.9. Iniciar o servidor

No primeiro terminal:

```text
php artisan serve --host=127.0.0.1 --port=8000 --no-interaction
```

Abra `http://127.0.0.1:8000` no navegador. Deixe o terminal aberto; `Ctrl + C` encerra o servidor. Não é necessário iniciar Apache pelo XAMPP. Esse servidor é de desenvolvimento, não de produção.

Em outro terminal na mesma pasta, inicie a rotina de reservas:

```text
php artisan schedule:work --no-interaction
```

### Resumo após configurar o ambiente

Depois de criar o SQLite e preparar a chave de uma instalação nova:

```text
composer install
php artisan config:clear --no-interaction
php artisan migrate --no-interaction
php artisan storage:link --no-interaction
php artisan serve --host=127.0.0.1 --port=8000 --no-interaction
```

Não execute `composer run setup` indiscriminadamente em uma instalação existente. O script atual também chama `key:generate`, migrações e build. As etapas explícitas permitem controlar cada alteração.

## 5. Primeiro administrador

O cadastro público em `/cadastro` cria somente um usuário comum. Não há senha administrativa padrão para compartilhar.

Para preparar o **primeiro administrador de uma instalação local nova**:

1. Cadastre pelo site a conta da pessoa responsável pelo ambiente.
2. Confira qual banco está configurado no `.env`.
3. Abra o console interativo na raiz:

```text
php artisan tinker
```

4. Execute no console PHP, substituindo o e-mail pelo da conta que acabou de cadastrar:

```php
$usuario = App\Models\User::where('email', 'dev@example.com')->firstOrFail();
$usuario->role = 'admin';
$usuario->save();
```

5. Digite `exit`, saia da conta no navegador e entre novamente. Ela terá acesso a `/admin`.

O procedimento promove uma conta existente e não altera sua senha. Faça isso somente no ambiente local controlado e com uma conta confiável. Não execute no banco errado.

Depois, cadastre outros administradores pelo painel em **Usuários → Cadastrar administrador**, que registra o responsável nas atividades. Para testar adoções, mantenha outra conta comum: administrador não pode adotar.

A rota `/admin` mostra uma tela de entrada própria a visitantes e o painel para administradores ativos. Uma conta comum que já esteja autenticada recebe erro 403 nessa rota. A rota geral `/login` continua disponível e o controle de acesso por perfil é aplicado no servidor.

O `DatabaseSeeder` padrão cria uma conta de teste comum, não o administrador. Você não precisa executar `php artisan db:seed` para iniciar o sistema. Entenda o seeder antes de carregar dados.

## 6. Banco de dados

### Armazenamento e tabelas

O banco local padrão é `database/database.sqlite`. Fotos e vídeos ficam fora dele; o banco armazena seus caminhos.

| Tabela | Conteúdo |
| --- | --- |
| `users` | Nome, e-mail, senha protegida por hash, perfil e situação ativa. |
| `pets` | Nome, espécie, idade, porte, sexo, descrição, situação e dados de inativação. A localização mostrada aos adotantes é mantida no cadastro da ONG; há campos antigos de endereço na tabela de pets por compatibilidade com migrações anteriores, mas eles não são a fonte atual do endereço de retirada. |
| `pet_media` | Tipo `photo`/`video`, caminho e indicação de capa por animal. |
| `adoptions` | Usuário, animal, mensagem, situação, observações administrativas, reserva, prazo, cópia do local de retirada, termo, entrega e finalização. |
| `organization_settings` | Cadastro institucional principal da ONG, contatos e horários. |
| `audit_logs` | Ação, responsável, registro envolvido e informações complementares. |
| `password_reset_tokens` | Tokens protegidos de redefinição e data de criação. |
| `sessions` | Sessões quando `SESSION_DRIVER=database`. |
| `cache`, `cache_locks` | Cache e bloqueios quando `CACHE_STORE=database`. |
| `jobs`, `job_batches`, `failed_jobs` | Estrutura de filas. |
| `migrations` | Controle da evolução aplicada ao banco. |

Um usuário tem várias solicitações. Um pet tem várias mídias e solicitações, mas apenas uma reserva ativa pode ser aprovada para ele. Os modelos ficam em `app/Models`; as tabelas são definidas por `database/migrations`.

### Situações internas

| Pet | Significado |
| --- | --- |
| `available` | Disponível. |
| `reserved` | Reservado, aguardando retirada. |
| `adopted` | Adotado. |
| `unavailable` | Indisponível. |

A inativação é controlada separadamente por `archived_at` e `inactivation_reason`. O nome histórico `archived_at` continua no banco; na interface, a ação é **Inativar pet**.

| Solicitação | Significado |
| --- | --- |
| `pending` | Em análise. |
| `reserved` | Aprovada, aguardando retirada. |
| `approved` | Adoção concluída. |
| `rejected` | Recusada. |
| `cancelled` | Desistência/cancelamento registrado. |
| `expired` | Prazo encerrado sem retirada. |

### Alternativa MySQL

O Laravel tem conexão configurável para MySQL, mas SQLite é a base validada no desenvolvimento atual. Trocar o `.env` não transfere dados e exige validação das migrações e testes.

Exemplo para um banco e usuário criados previamente:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=pet_donation
DB_USERNAME=usuario_local
DB_PASSWORD="SENHA_DO_SEU_BANCO"
```

Instale `pdo_mysql`, crie o banco/usuário, ajuste a conexão e execute as migrações na base escolhida. Não use uma base importante para experimentar a mudança.

## 7. Fotos vídeos e demonstração

| Recurso | Pasta padrão | Regras da aplicação |
| --- | --- | --- |
| Fotos enviadas | `storage/app/public/pets/fotos` | Até dez por animal; JPG, PNG ou WEBP; até 20 MB cada. |
| Vídeos enviados | `storage/app/public/pets/videos` | Opcional; MP4, MOV ou WEBM; até 500 MB. Um novo vídeo substitui o anterior. |
| Mídias de exemplo | `storage/app/public/pets/demo` | Arquivos utilizados pelo seeder demonstrativo. |
| Logo/imagens fixas | `public/images` | Recursos da interface, separados dos uploads. |

O cadastro exige ao menos uma foto. O vídeo é opcional; sem vídeo, a página não apresenta o player.

Confira o `php.ini` indicado por `php --ini`. Exemplo de limites para desenvolvimento:

```ini
upload_max_filesize=500M
post_max_size=720M
max_execution_time=180
```

`post_max_size` deve comportar todos os arquivos e campos da mesma requisição. O servidor/proxy também pode limitar uploads. Considere espaço e memória disponíveis. Reinicie o PHP após alterar o arquivo.

### Vinte pets demonstrativos

```text
php artisan db:seed --class=DemoPetsSeeder --no-interaction
```

Esse seeder cria dez gatos e dez cachorros. Antes, `storage/app/public/pets/demo` precisa conter `cat-01.jpg` a `cat-10.jpg` e `dog-01.jpg` a `dog-10.jpg`, além dos vídeos `.mp4` correspondentes. O seeder exige os arquivos de mídia e não os baixa nem os gera.

O seeder valida os arquivos; não baixa fotos nem gera vídeos automaticamente. Uma cópia apenas do código pode não conter essas mídias. Os dados e endereços são fictícios e não representam animais reais disponíveis.

Os critérios do seeder evitam duplicatas dos exemplos originais, mas não são uma rotina de restauração/sincronização de registros já editados. Não o execute em produção sem revisar o efeito.

## 8. Recuperação de senha e e-mails

### Sem envio externo

Com `MAIL_MAILER=log`, solicite a recuperação de uma conta ativa cadastrada. A notificação fica no canal de log, normalmente `storage/logs/laravel.log`, sem entrega externa. Esses logs podem conter links de recuperação: não os publique.

### Envio pelo Gmail

Use conta da equipe e senha de app do Google, não a senha normal. Quando disponível, a criação da senha de app exige verificação em duas etapas. Consulte as regras atuais da conta utilizada.

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.gmail.com
MAIL_PORT=465
MAIL_USERNAME=seu-remetente@gmail.com
MAIL_PASSWORD="SENHA_DE_APP_SEM_ESPACOS"
MAIL_FROM_ADDRESS=seu-remetente@gmail.com
MAIL_FROM_NAME="Pet Donation"
MAIL_TIMEOUT=15
```

Substitua os valores reais **somente no `.env`**. Remova os espaços de separação se o Google apresentar a senha em grupos. Nunca compartilhe essa senha no README, em chats, capturas ou repositórios.

Depois da alteração:

```text
php artisan config:clear --no-interaction
```

Reinicie o servidor e teste pela tela. Confira entrada e spam. Para endereços desconhecidos, o site usa resposta genérica; essa confirmação sozinha não comprova entrega.

O link expira em 60 minutos, conforme `config/auth.php`. Há intervalo de 60 segundos entre gerações de tokens e limitação de requisições. Um novo pedido aceito pode substituir o token anterior.

O link usa `APP_URL`: configure o endereço correto. Um link com `127.0.0.1` acessado em outro aparelho aponta para aquele aparelho, não para sua máquina de desenvolvimento.

A notificação em português fica em `app/Providers/AppServiceProvider.php`. O envio atual é síncrono e não exige worker de fila. A aceitação pelo SMTP não garante chegada à caixa de entrada.

O e-mail público da ONG no painel é independente do remetente técnico. Alterar o contato institucional não reconfigura o SMTP.

## 9. Processos de desenvolvimento

| Processo | Comando | Quando usar |
| --- | --- | --- |
| Site | `php artisan serve --host=127.0.0.1 --port=8000 --no-interaction` | Para acessar o site local. |
| Agendador | `php artisan schedule:work --no-interaction` | Para executar reservas vencidas sem depender de visitas. |
| Fila | `php artisan queue:work --tries=1 --no-interaction` | Ao trabalhar em tarefas que usam fila; reset atual não depende dele. |
| Vite | `npm run dev` | Ao trabalhar nos recursos integrados ao pipeline Vite. |

Abra os terminais na mesma raiz e mantenha-os ativos. Use `Ctrl + C` para parar.

Para executar manualmente o vencimento das reservas:

```text
php artisan adoptions:expire-reservations --no-interaction
```

O comando altera pedidos vencidos e pode liberar animais; confira a base antes de executá-lo. Em `routes/console.php`, ele está agendado a cada minuto com proteção contra sobreposição. O middleware também verifica vencimentos durante as visitas, mas isso não substitui o agendador em operação contínua.

Confira as tarefas:

```text
php artisan schedule:list --no-interaction
```

`composer run dev` chama `php artisan dev` e reúne processos conforme os pacotes instalados. Ele depende das ferramentas Node e não comprova que a rotina de reservas está ativa. Para a primeira execução, prefira os terminais separados e confira o agendador explicitamente.

## 10. Estrutura do projeto

Todos os caminhos desta seção são relativos à raiz.

```text
pet-donation/
├── app/
│   ├── Http/
│   │   ├── Controllers/          # Ações, validações e operações
│   │   └── Middleware/           # Conta ativa e reservas vencidas
│   ├── Models/                   # Modelos e relacionamentos
│   ├── Notifications/            # E-mails de situação das adoções
│   ├── Providers/                # Configurações e notificações do Laravel
│   └── Services/                 # Regras reutilizáveis e envio de e-mails
├── bootstrap/
│   ├── app.php                   # Inicialização, middleware, erros e /up
│   └── cache/                    # Cache gerado pelo framework
├── config/                       # Banco, sessão, e-mail, arquivos e serviços
├── database/
│   ├── database.sqlite           # Banco local criado na instalação
│   ├── factories/                # Dados utilizados nos testes
│   ├── migrations/               # Evolução das tabelas
│   └── seeders/                  # Cargas opcionais de dados
├── public/                       # Raiz publicada pelo servidor web
│   ├── index.php                 # Entrada HTTP
│   ├── css/                      # Estilos atuais
│   ├── js/                       # Interações atuais
│   ├── images/                   # Logo e imagens fixas
│   └── storage -> ../storage/app/public
├── resources/
│   ├── views/                    # Templates e fragmentos Blade
│   ├── css/app.css               # Entrada Vite/Tailwind
│   └── js/app.js                 # Entrada JavaScript do Vite
├── routes/
│   ├── web.php                   # Rotas HTTP e parte da autenticação
│   └── console.php               # Comando/agendamento das reservas
├── storage/
│   ├── app/public/               # Mídias acessíveis pelo site
│   ├── app/private/              # Arquivos privados locais
│   ├── framework/                # Views, sessão e cache gerados
│   └── logs/                     # Logs locais
├── tests/
│   ├── Feature/                  # Testes de fluxos e páginas
│   ├── Unit/                     # Testes unitários
│   └── TestCase.php              # Base dos testes
├── .env.example                  # Modelo local sem credenciais reais
├── .env.cloud.example            # Modelo da configuração de nuvem em contêiner
├── .env.production.example       # Modelo legado da implantação anterior
├── .gitignore                    # Exclusões do controle de versão
├── artisan                       # Comandos Laravel
├── composer.json / composer.lock # Dependências PHP e versões fixadas
├── package.json                  # Pacotes/scripts de frontend
├── vite.config.js                # Pipeline de frontend
├── phpunit.xml                   # Ambiente e configuração de testes
├── Dockerfile                    # Imagem PHP/Apache
├── compose.yaml                  # Execução local/servidor sem proxy público
├── compose.cloud.yaml            # Execução com proxy Caddy
├── Caddyfile                     # Configuração do proxy HTTPS
├── auto-deploy-server.sh         # Rotina de atualização no servidor Linux
├── backup-server.sh              # Backup de volume Docker
├── update-server.sh              # Atualização manual no servidor Docker
├── isolate-server-network.sh     # Isolamento de rede no host Linux
├── .github/workflows/            # Testes e promoção da versão aprovada
└── README.md                     # Este guia
```

O `.env`, o banco SQLite local, as mídias enviadas e outros arquivos gerados são criados ou mantidos localmente, mas não devem ser publicados no Git. Instruções de agentes/skills são mantidas fora do repositório e não fazem parte da aplicação implantada. ZIPs, TAR.GZ, cópias de documentação e pastas auxiliares podem existir numa cópia de trabalho sem integrar o aplicativo publicado. As páginas de erro do Laravel ficam em `resources/views/errors`.

### Controladores

| Arquivo em `app/Http/Controllers` | Responsabilidade |
| --- | --- |
| `AuthController.php` | Cadastro, login, logout e destino após autenticação. |
| `PetController.php` | Catálogo, detalhes, manutenção dos animais e mídias. |
| `AdoptionController.php` | Solicitação, aprovação, retirada, desistência e histórico. |
| `AdminDashboardController.php` | Indicadores e dados do painel. |
| `AdminUserController.php` | Consulta de usuários e criação/controle de administradores. |
| `OrganizationController.php` | Cadastro da ONG e contato público. |
| `AdminActivityController.php` | Consulta e filtros das atividades. |

Parte da recuperação/redefinição de senha está diretamente em `routes/web.php`, não no `AuthController`.

### Modelos e middleware

| Arquivo | Responsabilidade |
| --- | --- |
| `app/Models/User.php` | Conta, perfil, situação, autenticação e notificações. |
| `app/Models/Pet.php` | Animal, mídias, adoções, localização e rótulos de situação. |
| `app/Models/PetMedia.php` | Foto/vídeo vinculado. |
| `app/Models/Adoption.php` | Situações, prazo, expiração e liberação do pet. |
| `app/Models/OrganizationSetting.php` | Cadastro principal da ONG. |
| `app/Models/AuditLog.php` | Registro e nomes das ações administrativas. |
| `app/Http/Middleware/EnsureActiveAccount.php` | Bloqueia acesso de contas desativadas. |
| `app/Http/Middleware/ExpireAdoptionReservations.php` | Verifica reservas vencidas nas requisições. |
| `app/Providers/AppServiceProvider.php` | Notificação de senha em português, paginação e ajustes de URL. |

### Configurações

| Arquivo | Conteúdo |
| --- | --- |
| `config/app.php` | Nome, ambiente, chave e localização. |
| `config/database.php` | Conexões e caminho do SQLite. |
| `config/filesystems.php` | Discos e link público das mídias. |
| `config/auth.php` | Autenticação, tokens e prazos. |
| `config/mail.php` | SMTP, serviço e remetente. |
| `config/session.php` | Persistência e cookies. |
| `config/queue.php` | Processamento das filas. |
| `config/logging.php` | Canais de log. |
| `bootstrap/app.php` | Middleware, erros e inicialização. |

Valores específicos da máquina devem ficar no `.env`, lidos pelas configurações. Não escreva senhas diretamente nos controladores.

## 11. Mapa das telas

### Páginas

| Tela | Caminho HTTP | Arquivo em `resources/views` |
| --- | --- | --- |
| Início | `/` | `home.blade.php` |
| Catálogo | `/pets` | `pets/index.blade.php` |
| Detalhes | `/pets/{id}` | `pets/show.blade.php` |
| Login | `/login` | `auth/login.blade.php` |
| Cadastro público | `/cadastro` | `auth/register.blade.php` |
| Recuperar senha | `/recuperar-senha` | `auth/forgot-password.blade.php` |
| Nova senha | `/redefinir-senha/{token}` | `auth/reset-password.blade.php` |
| Minhas adoções | `/minhas-solicitacoes` | `user/adocoes.blade.php` |
| Entrada administrativa/painel | `/admin` | `auth/admin-login.blade.php` para visitantes; `admin/dashboard.blade.php` para administradores ativos. |
| Gerenciar pets | `/admin/pets` | `admin/pets/index.blade.php` |
| Cadastrar pet | `/admin/pets/novo` | `admin/pets/form.blade.php` |
| Editar pet | `/admin/pets/{id}/editar` | `admin/pets/form.blade.php` |
| Solicitações | `/admin/adocoes` | `admin/adocoes.blade.php` |
| Histórico | `/admin/historico` | `admin/historico.blade.php` |
| Usuários | `/admin/usuarios` | `admin/usuarios.blade.php` |
| Novo administrador | `/admin/usuarios/novo-administrador` | `admin/users-create.blade.php` |
| Cadastro da ONG | `/admin/ong` | `admin/organization.blade.php` |
| Atividades | `/admin/atividades` | `admin/activities.blade.php` |
| Sobre | `/sobre` | `sobre.blade.php` |
| Contato | `/contato` | `contact.blade.php` |
| Perguntas frequentes | `/perguntas-frequentes` | `faq.blade.php` |
| Adoção responsável | `/adocao-responsavel` | `responsible-adoption.blade.php` |
| Uso dos dados | `/privacidade` | `privacy.blade.php` |

`{id}` e `{token}` são parâmetros, não valores para digitar literalmente. A área administrativa exige conta ativa com perfil administrativo; uma conta comum autenticada recebe erro 403 ao tentar entrar em `/admin`.

Os relatórios não criam rotas ou menus adicionais: os botões usam as mesmas páginas de Pets, Solicitações e Histórico, acrescentando `imprimir=1` à consulta GET e preservando os demais filtros. O painel usa os parâmetros GET `data_inicio` e `data_fim`.

### Fragmentos reutilizados

| Arquivo em `resources/views` | Uso |
| --- | --- |
| `layouts/app.blade.php` | Estrutura HTML, cabeçalho público, recursos, mensagens e rodapé. |
| `layouts/success-message.blade.php` | Confirmações centralizadas de sucesso. |
| `layouts/pagination.blade.php` | Controles de paginação. |
| `admin/navigation.blade.php` | Cabeçalho e conta administrativa. |
| `admin/icons.blade.php` | Símbolos SVG reutilizados. |
| `pets/card.blade.php` | Cartão do pet na página inicial/catálogo. |
| `pets/gallery.blade.php` | Foto principal, miniaturas e ampliação. |
| `pets/location.blade.php` | Localização nas telas que incluem esse fragmento. |
| `admin/pet-filters.blade.php` | Filtros da manutenção de animais. |
| `admin/adoption-filters.blade.php` | Filtros de solicitações/histórico administrativo. |
| `admin/print-report-header.blade.php` | Cabeçalho compartilhado dos relatórios impressos. |
| `user/adoption-filters.blade.php` | Filtros dos pedidos do usuário. |

A tela de detalhes possui seu próprio bloco de localização em `pets/show.blade.php`; alterar só `pets/location.blade.php` não muda esse bloco.

`welcome.blade.php` e `admin/pets.blade.php` são arquivos antigos, não as telas atuais dessas rotas. Confira a rota e o controlador antes de editar arquivos de nomes parecidos.

### CSS JavaScript e imagens

| Arquivo | Uso |
| --- | --- |
| `public/css/style.css` | Base visual compartilhada e responsividade geral. |
| `public/css/home.css` | Página inicial. |
| `public/css/pet-catalog.css` | Catálogo, filtros, cartões e grade/lista. |
| `public/css/pet-details.css` | Perfil, características e compartilhamento. |
| `public/css/admin.css` | Painel, cabeçalho e formulários administrativos. |
| `public/css/notifications.css` | Confirmações com botão OK e patinha. |
| `public/js/pet-gallery.js` | Seleção, navegação e ampliação das fotos. |
| `public/js/pet-catalog.js` | Grade/lista e envio da ordenação. |
| `public/js/pet-details.js` | Cópia do link do pet. |
| `public/js/admin-editor.js` | Prévias de formulários e controles auxiliares. |
| `public/js/responsive-tables.js` | Rótulos nas tabelas em celular. |
| `public/js/notifications.js` | Abertura e fechamento da confirmação. |
| `public/images/pet-donation-logo.png` | Logo oficial. |
| `public/images/home-companion.jpg` | Destaque fixo da página inicial. |
| `public/images/admin-banner-reference.png` | Recurso dos banners do painel/catálogo. |

O layout carrega os estilos conforme a rota. Preserve a logo oficial e a paleta azul e laranja. Diferencie um ajuste da página de uma regra compartilhada antes de editar o CSS.

### Caminho de uma interação

A rota em `routes/web.php` passa pelos middleware e chama a ação do controlador. A ação valida os dados e usa os modelos para operar o banco. Depois retorna um Blade ou redireciona com mensagem de sessão; o layout apresenta a confirmação e carrega os recursos.

Exemplo: o formulário de `pets/show.blade.php` chega a `AdoptionController::store`, grava em `adoptions` e redireciona para Minhas adoções. A aprovação passa por `AdoptionController::update`, reserva o pet e registra prazo e atividade.

Confira as rotas reais:

```text
php artisan route:list --except-vendor
php artisan route:list --path=admin --except-vendor
```

## 12. Testes e formatação

`phpunit.xml` configura SQLite em memória (`:memory:`), sessão/cache em memória e e-mail sem entrega externa. A suíte normal não usa os cadastros do arquivo SQLite local. Não aponte a configuração de testes para produção.

Suíte completa:

```text
php artisan test --compact
```

Alternativa direta para problemas com o comando anterior:

```text
php vendor/phpunit/phpunit/phpunit
```

Testes específicos:

```text
php artisan test --compact tests/Feature/AuthFlowTest.php
php artisan test --compact tests/Feature/PetFlowTest.php
php artisan test --compact tests/Feature/ReservationFlowTest.php
```

Os testes cobrem acesso, permissões, pets, mídias, adoções, reserva, retirada, filtros, paginação, ONG e atividades. Entrega real de e-mail e funcionamento contínuo do agendador precisam de validação separada no ambiente de execução.

Em um checkout Git, formate os PHP alterados com:

```text
php vendor/bin/pint --dirty --format agent
```

Sem `.git`, `--dirty` não funciona. Informe os arquivos:

```text
php vendor/bin/pint app/Http/Controllers/PetController.php --format agent
```

Não edite `vendor` para resolver erros. Siga as instruções de desenvolvimento fornecidas pela equipe; elas podem ser mantidas fora do repositório.

## 13. Atualizações e backups

Preserve três conjuntos: código e locks da versão; banco e `storage/app/public`; e `.env` protegido, com a `APP_KEY` correta. Não publique bancos, senhas, tokens, logs ou mídias pessoais junto do código.

Para um backup simples de SQLite local, pare servidor, agendador e workers antes de copiar, ou use ferramenta própria de backup SQLite consistente. Copiar enquanto há escrita pode resultar em dados incompletos. Em modo WAL, copiar apenas o arquivo principal durante o uso também não é suficiente.

Teste a restauração em uma pasta/ambiente separado, ajuste caminhos e confira login, cadastros e mídias antes de substituir uma instalação.

Para aplicar código atualizado, depois de guardar o backup e conferir a versão:

```text
composer install
php artisan migrate --no-interaction
php artisan optimize:clear --no-interaction
```

Se o frontend mudou, instale os pacotes conforme `package.json` e o lock disponível e execute `npm run build`. Reinicie os processos. Não sobrescreva o `.env`, gere outra chave ou apague `storage` numa atualização comum. O retorno a uma versão anterior pode exigir restaurar código e backup correspondentes.

O projeto já possui repositório GitHub. Antes de enviar alterações, confira `git status`, revise o que será versionado e mantenha `.env`, bancos, uploads, credenciais, backups e arquivos temporários fora do commit. O `.gitignore` contém exclusões para esses tipos de dados, mas sempre confira o conteúdo real do commit antes do envio.

## 14. Problemas comuns

| Sintoma | Verificação |
| --- | --- |
| `php` não reconhecido | Instalação e `PATH`; reabra o terminal. |
| PHP incompatível | `php -v`, PHP usado pelo Composer e `composer check-platform-reqs`. |
| `vendor/autoload.php` ausente | Execute `composer install` na raiz correta. |
| Chave ausente | Gere na instalação nova; em dados existentes, recupere o `.env` correto. |
| `could not find driver` | Habilite `pdo_sqlite` no PHP executado. |
| Banco inexistente | Crie o arquivo novo ou corrija o caminho no `.env`. |
| `no such table` | Confira a conexão e execute as migrações. |
| `database is locked` | Processos concorrentes, transações abertas e permissões; evite SQLite em pasta de rede/sincronização durante testes. |
| Foto/vídeo 404 | Arquivo físico, `pet_media`, link `public/storage` e `APP_URL`. |
| Permissão de escrita | PHP precisa escrever em `storage`, `bootstrap/cache` e no arquivo/pasta SQLite. Não libere acesso total a todos como solução permanente. |
| Erro `419` | Atualize o formulário; confira endereço, cookies, sessão e chave. Não force cookie HTTPS no HTTP local. |
| Porta 8000 ocupada | Encerre o processo correto ou use `--port=8001` e ajuste `APP_URL`. |
| CSS antigo | `Ctrl + F5`, arquivo da rota e `php artisan view:clear --no-interaction`. Build só resolve recursos carregados pelo Vite. |
| Bootstrap ausente | Confira conexão com a CDN, bloqueadores e erros de rede. |
| E-mail não chega | Mailer `log`/`smtp`, credenciais, TLS, porta, conta ativa, spam e URL. |
| E-mail já cadastrado | Entre na conta existente ou use recuperação. |
| Reserva não vence sem visitas | Mantenha `schedule:work` e confira `schedule:list`. |
| Seeder sem mídia | Obtenha os arquivos de demonstração esperados. |
| Pint `--dirty` falha | Use caminhos explícitos ou um checkout Git. |
| Banco de outra máquina falha | Caminhos absolutos, `DB_URL` e cache de configuração. |

No PowerShell, localize os programas:

```powershell
Get-Command php
Get-Command composer
Get-Command node
```

Se houver vários PHPs, use o caminho completo ou ajuste o `PATH`. O ambiente original usou Herd Lite; não é necessário reproduzir a mesma pasta de usuário.

Os detalhes ficam normalmente em `storage/logs/laravel.log`. Leia entradas recentes e remova dados sensíveis antes de compartilhar trechos.

## 15. Docker e publicação

A instalação local deste guia usa PHP CLI e SQLite diretamente. Para execução em contêiner, o repositório também contém estas configurações:

- `Dockerfile`: imagem baseada em PHP 8.5 com Apache; o servidor web publica a pasta `public` na porta interna 8080.
- `compose.yaml`: serviços `app` e `scheduler`, volume persistente para `storage` e aplicação acessível no host por `127.0.0.1:8088`.
- `compose.cloud.yaml`: os mesmos serviços da aplicação e um proxy Caddy em rede do host para HTTPS; requer domínio configurado e `.env.production` válido.
- `.env.cloud.example` e `.env.production.example`: exemplos com valores de referência. O segundo é um modelo legado do ambiente anterior; substitua valores de domínio, e-mail e acesso antes de usar qualquer um deles.
- `backup-server.sh`, `update-server.sh` e `isolate-server-network.sh`: scripts operacionais para o servidor Linux. Revise-os e faça backup antes de executá-los; não são comandos de instalação local do Windows.
- `auto-deploy-server.sh`: busca a branch `production`, cria uma versão de release, preserva dados, migra o banco, inicia a aplicação e verifica `/up`. Requer configurações e credenciais instaladas no servidor.

O fluxo em `.github/workflows/publicar.yml` executa PHPUnit no GitHub Actions para atualizações em `main` e, após sucesso, promove o commit testado para a branch `production`. Esse workflow, por si só, não abre conexão com o servidor nem executa `auto-deploy-server.sh`. A execução contínua do script depende de um mecanismo configurado no próprio servidor. A existência dos arquivos no repositório não confirma que o domínio público, os segredos, o agendador de implantação ou a hospedagem estejam ativos.

Não foi possível confirmar pelos arquivos do repositório qual provedor de nuvem está em uso nem qual é a URL pública atual. Antes de publicar, configure armazenamento persistente para banco e mídias, HTTPS, `APP_ENV=production`, `APP_DEBUG=false`, uma `APP_KEY` protegida, SMTP, agendador, backups e procedimento testado de restauração. O servidor web deve apontar para `public`, nunca para a raiz inteira do projeto. Não use a configuração local de SQLite em disco temporário de uma hospedagem.

O servidor Linux anterior usava Tailscale/Funnel; isso é histórico da implantação e não é requisito para a execução local nem prova de que aquele endereço continua ativo.

## 16. Imagens do repositório

O repositório contém recursos visuais, mas não capturas completas das telas do sistema. A logo e a imagem usada como destaque da página inicial estão em `public/images`:

![Logo Pet Donation](public/images/pet-donation-logo.png)

Também existem `home-companion.jpg` e arquivos de banner em `public/images`. Os arquivos com `reference` no nome são recursos de referência visual, não evidência de uma tela atualmente publicada.

## 17. Autoria e informações adicionais

O código não registra uma lista oficial de autores. Confirme os nomes e a forma de crédito com a equipe antes de incluí-los nesta documentação. O repositório GitHub configurado é [victorsilva29-lab/pet-donation](https://github.com/victorsilva29-lab/pet-donation).

## 18. Referências

- [Instalação do Laravel 13](https://laravel.com/php/docs/13.x/installation)
- [Herd para Windows](https://herd.laravel.com/windows)
- [Herd para macOS](https://herd.laravel.com/)
- [Downloads do PHP](https://www.php.net/downloads.php)
- [Instalação do Composer](https://getcomposer.org/download/)
- [Downloads do Node.js](https://nodejs.org/en/download)
- [Requisitos e uso do Vite](https://vite.dev/guide/)
- [Documentação do SQLite](https://www.sqlite.org/docs.html)
- [Senhas de app Google](https://support.google.com/accounts/answer/185833?hl=pt-BR)

Ao alterar uma rota, requisito de instalação, limite de upload ou regra de negócio, atualize este README junto do código.
