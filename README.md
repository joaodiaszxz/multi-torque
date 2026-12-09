# TORQACESS — site institucional do MULTI TORQUE

Site da TORQACESS em PHP com CSS e JavaScript, formulário de interesse e persistência em MySQL/MariaDB. O MULTI TORQUE é um protótipo em desenvolvimento; o site não declara testes, certificações ou capacidades ainda não verificadas.

## Executar com XAMPP

1. Copie os arquivos para uma pasta, por exemplo `C:\xampp\htdocs\multi-torque`.
2. No XAMPP Control Panel, inicie Apache e MySQL.
3. Abra `http://localhost/phpmyadmin`, selecione **Importar** e importe `database.sql`. O script cria o banco `multi_torque` e a tabela `requests`.
4. Acesse `http://localhost/multi-torque/`.

O PHP usa PDO MySQL e, por padrão, tenta conectar em `127.0.0.1:3306` com o banco `multi_torque`, usuário `root` e senha vazia (padrão comum em uma instalação local do XAMPP). Altere a configuração no ambiente quando necessário: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` e `DB_PASSWORD`. Não use credenciais padrão em produção.

## Requisitos

- PHP 8.0 ou superior, com as extensões `pdo_mysql` e `mbstring` habilitadas.
- MySQL ou MariaDB.
- XAMPP com Apache, PHP e MySQL/MariaDB habilitados (ou outro servidor PHP configurado).

Os registros do formulário ficam na tabela `requests`. Erros de conexão ou gravação são enviados ao log do PHP; o formulário apresenta uma mensagem sem expor detalhes internos do banco.
