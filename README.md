# Transporta

Plataforma web para solicitar serviços de transporte e encaminhar cada pedido para motoristas e viaturas compatíveis. A interface e os fluxos principais estão em português.

## Funcionalidades

- Registo público e autenticação de clientes.
- Início de sessão único para clientes, motoristas e administradores; o perfil é identificado no servidor.
- Pedidos de reboque, aluguer de autocarro e transporte de materiais.
- Gestão administrativa de clientes, motoristas, viaturas e pedidos.
- Ofertas sequenciais a motoristas elegíveis, com prazo de resposta de 60 segundos processado no servidor.
- Acompanhamento das etapas da viagem na área do motorista.
- Cálculo do percurso no formulário do cliente e apresentação da rota guardada na área do motorista.

As contas de motorista são criadas pela administração; não existe registo público para esse perfil. A recuperação automática de palavra-passe, pagamentos online e notificações push ainda não estão configurados.

## Tecnologias e requisitos

- PHP 8.0 ou superior.
- MySQL ou MariaDB, com suporte para InnoDB.
- Extensões PHP `pdo_mysql` e `mbstring`.
- Composer 2.
- Apache com PHP, ou outro servidor web compatível. Para desenvolvimento local no Windows, pode usar o XAMPP.
- Ligação à Internet para instalar dependências e utilizar os serviços externos de mapas e rotas.

## Instalação local com XAMPP

### 1. Obter o projeto

Coloque o projeto em `C:\xampp\htdocs\transporta`. Pode clonar o repositório:

```powershell
cd C:\xampp\htdocs
git clone https://github.com/Nsimba-Ndombaxi/transporta.git
cd C:\xampp\htdocs\transporta
```

Também pode descarregar o projeto e extrair os ficheiros nessa pasta.

### 2. Iniciar os serviços

Abra o painel do XAMPP e inicie **Apache** e **MySQL**. Confirme que as extensões `pdo_mysql` e `mbstring` estão ativadas na configuração PHP do XAMPP.

### 3. Instalar as dependências

Na pasta do projeto, execute:

```powershell
composer install
```

Não é necessário Node.js nem um passo de compilação de CSS ou JavaScript.

### 4. Criar a base de dados

Em `http://localhost/phpmyadmin`, crie uma base de dados chamada `transporta` com a collation `utf8mb4_unicode_ci`. Em alternativa, execute:

```sql
CREATE DATABASE transporta
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;
```

A aplicação cria as tabelas e aplica as alterações de estrutura necessárias quando acede às páginas que utilizam a base de dados. Não é necessário importar um ficheiro SQL.

### 5. Configurar o ambiente

Crie o ficheiro local `.env` a partir do exemplo:

```powershell
Copy-Item .env.example .env
```

Se já existir um `.env`, não o substitua. Abra-o e configure, no mínimo, a ligação à base de dados e as credenciais do primeiro administrador:

```dotenv
DB_HOST=localhost
DB_PORT=3306
DB_NAME=transporta
DB_USER=root
DB_PASSWORD=

ADMIN_BOOTSTRAP_NAME=Administrador
ADMIN_BOOTSTRAP_EMAIL=admin@exemplo.com
ADMIN_BOOTSTRAP_PASSWORD=uma-senha-forte-com-pelo-menos-12-caracteres
```

No XAMPP local, `root` sem palavra-passe é frequentemente a configuração inicial; use-a apenas num ambiente de desenvolvimento local. Em qualquer servidor partilhado ou de produção, crie um utilizador MySQL próprio com permissões limitadas e uma palavra-passe forte.

O administrador inicial é criado quando a aplicação inicializa a base de dados, se ainda não existir um administrador. Defina o e-mail e a palavra-passe antes desse primeiro acesso. A palavra-passe de provisionamento deve ter entre 12 e 72 bytes. Alterar estas variáveis depois de a conta ter sido criada não altera as credenciais dessa conta.

O `.env` contém segredos e não deve ser publicado nem enviado para o repositório. O ficheiro está excluído pelo `.gitignore`.

### 6. Abrir a aplicação

No navegador, aceda a:

```text
http://localhost/transporta/
```

Para entrar diretamente, use `http://localhost/transporta/login.php`. Inicie sessão com o e-mail e a palavra-passe configurados para o administrador. Após autenticar, a aplicação encaminha cada perfil para a respetiva área.

## Primeiros passos na plataforma

1. **Administrador:** inicie sessão e abra a gestão de motoristas e viaturas em `administrador.php`.
2. **Motorista:** crie a conta pela administração, associe uma viatura ativa compatível e defina a disponibilidade. O motorista entra através de `login.php`; não existe formulário de registo público para motoristas.
3. **Cliente:** crie uma conta em `cadastrar-se.php`, entre pela página de login e submeta um pedido em `home.php`.
4. **Pedidos:** a atribuição depende do tipo de serviço, do estado do motorista e da viatura ativa associada. Para aluguer de autocarro, indique a capacidade em lugares, por exemplo `30 passageiros`.

## Processamento de ofertas expiradas

As ofertas têm um prazo de 60 segundos calculado com base na hora do MySQL. A aplicação tenta processar ofertas durante alguns acessos ao painel, mas, para que a fila avance mesmo quando ninguém está ligado, agende o script seguinte para ser executado a cada minuto.

No XAMPP para Windows, teste-o manualmente no PowerShell:

```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\transporta\bin\processar-pedidos.php
```

Para produção no Windows, crie uma tarefa no **Agendador de Tarefas** que execute esse comando periodicamente. Em Linux, configure uma tarefa cron equivalente, usando o caminho correto para o PHP e para o projeto. O script só pode ser executado pela linha de comandos.

Sem o agendamento, uma oferta expirada pode só ser processada no próximo pedido ao servidor, atrasando a atribuição ao motorista seguinte.

## Mapas, rotas e localização

- A interface de mapas usa Leaflet carregado a partir de uma CDN.
- A pesquisa de endereços usa Nominatim e o cálculo de rotas usa OSRM.
- Os mapas usam tiles do OpenStreetMap por omissão.
- O percurso calculado pelo cliente é enviado com o pedido e apresentado ao motorista. A aplicação não inventa coordenadas quando elas não estão disponíveis.

Estes serviços são externos e necessitam de acesso à Internet. Os endereços e dados de localização enviados para pesquisa ou cálculo de rota podem ser processados pelos respetivos fornecedores. Antes de utilizar a plataforma em produção, reveja as políticas, os limites de utilização e os requisitos de privacidade dos fornecedores.

Para alterar apenas o fornecedor dos tiles, configure no `.env` um URL HTTPS aprovado pelo fornecedor e a respetiva atribuição:

```dotenv
MAP_TILE_URL=https://servidor-do-fornecedor/{z}/{x}/{y}.png
MAP_ATTRIBUTION=© Nome do fornecedor
```

`MAP_TILE_URL` não altera os serviços de pesquisa de endereços nem de cálculo de rotas.

## E-mail

O envio da mensagem de confirmação do registo de cliente depende de um servidor SMTP. Para ativá-lo, preencha no `.env`:

```dotenv
SMTP_HOST=smtp.exemplo.com
SMTP_PORT=587
SMTP_ENCRYPTION=tls
SMTP_USERNAME=utilizador-smtp
SMTP_PASSWORD=palavra-passe-smtp
MAIL_FROM_ADDRESS=no-reply@exemplo.com
MAIL_FROM_NAME=Transporta
```

Use `tls` para STARTTLS ou `ssl` se o fornecedor exigir uma ligação SSL. Sem credenciais SMTP válidas, a mensagem de confirmação pode não ser enviada. A página de recuperação de palavra-passe informa que essa funcionalidade ainda não está disponível.

## Estrutura principal

| Caminho | Responsabilidade |
| --- | --- |
| `index.php` | Página inicial e apresentação dos serviços |
| `login.php` | Formulário de início de sessão para todos os perfis |
| `cadastrar-se.php` | Registo público de clientes |
| `home.php` | Pedidos e área do cliente |
| `motorista.php` | Área autenticada do motorista |
| `administrador.php` | Área de gestão administrativa |
| `model/` | Regras da aplicação, sessões e ligação PDO à base de dados |
| `service/EmailSender.php` | Envio de e-mail através de SMTP |
| `public/css/` e `public/js/` | Estilos, scripts e recursos do navegador |
| `bin/processar-pedidos.php` | Processamento de ofertas pela linha de comandos |
| `.env.example` | Exemplo de configuração local, sem credenciais reais |

## Resolução de problemas

- **Erro de ligação à base de dados:** confirme que o MySQL está iniciado, que a base de dados existe e que `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` e `DB_PASSWORD` estão corretos.
- **`vendor/autoload.php` não encontrado:** execute `composer install` na pasta do projeto.
- **Não consegue iniciar sessão como administrador:** verifique se as variáveis `ADMIN_BOOTSTRAP_*` foram definidas antes de a aplicação inicializar a base de dados e confirme que está a usar o mesmo banco configurado no `.env`.
- **E-mail de confirmação não recebido:** confirme os dados SMTP e consulte o log de erros PHP.
- **Mapa ou rota não aparece:** confirme o acesso à Internet, a disponibilidade da CDN e dos serviços externos e as coordenadas do pedido.
- **Ofertas não avançam após 60 segundos:** execute o script manualmente e confirme que a tarefa agendada usa o `php.exe` e o caminho do projeto corretos.

## Recomendações para produção

- Ative HTTPS e use um utilizador de base de dados dedicado, com permissões mínimas.
- Mantenha `.env` fora do controlo de versões e impeça o acesso público a ficheiros de configuração e dependências.
- Configure o agendamento do processamento de ofertas e monitorize os logs do PHP e do servidor de base de dados.
- Faça cópias de segurança da base de dados e defina políticas de retenção para dados pessoais e localizações.
- Configure fornecedores aprovados para e-mail e mapas antes de depender desses serviços em operação real.
