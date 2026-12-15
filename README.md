# Hardplace — Protótipo (Projeto Integrador 2)

Aplicação web em **PHP 8.2 + MariaDB** para o protótipo do marketplace de hardware **Hardplace**.

## Como executar

### Opção 1: Com Docker (recomendado)

O projeto conta com `docker-compose.yml` e `Dockerfile`, que sobem automaticamente o servidor Apache/PHP e o banco MariaDB 11 já inicializado com as tabelas definidas em `schema.sql`.

1. Na raiz do projeto, execute:
   ```bash
   docker compose up --build
   ```
   *(Para executar em segundo plano, adicione `-d`: `docker compose up --build -d`.)*

2. Acesse a aplicação no navegador:
   - **http://localhost:8080**

3. **Alterando portas (opcional):** caso a porta `8080` ou `3306` já esteja em uso, sobrescreva com variáveis de ambiente:
   ```bash
   WEB_PORT=8081 DB_PORT=3307 docker compose up --build
   ```

4. **Parando os containers:**
   ```bash
   docker compose down
   ```
   *(Para remover também os volumes de banco de dados e uploads e reiniciar do zero, use `docker compose down -v`.)*

---

### Opção 2: Localmente (sem Docker)

#### Pré-requisitos
- PHP 8.2+ com a extensão `mysqli` habilitada
- MariaDB ou MySQL

#### Passos

1. Importe o schema do banco de dados:
   ```bash
   mysql -u root -p < schema.sql
   ```

2. Garanta que o diretório de evidências exista e tenha permissão de escrita:
   ```bash
   mkdir -p uploads/evidencias
   ```

3. Inicie o servidor embutido do PHP (ou aponte seu Apache/XAMPP para a raiz do projeto). Por padrão, `config.php` conecta em `localhost`, usuário `root`, senha vazia e banco `marketplacedehardware`. Se suas credenciais forem diferentes, informe as variáveis de ambiente:
   ```bash
   DB_HOST=127.0.0.1 DB_USER=root DB_PASS=sua_senha DB_NAME=marketplacedehardware php -S localhost:8080
   ```

4. Acesse **http://localhost:8080** no navegador.

---

## Variáveis de ambiente

| Variável   | Padrão                  | Descrição                                      |
| ---------- | ----------------------- | ---------------------------------------------- |
| `WEB_PORT` | `8080`                  | Porta exposta pelo serviço web (Docker)        |
| `DB_PORT`  | `3306`                  | Porta exposta pelo MariaDB (Docker)            |
| `DB_HOST`  | `localhost` (`db` no Docker) | Host do banco de dados                    |
| `DB_USER`  | `root`                  | Usuário do banco de dados                      |
| `DB_PASS`  | `""` (vazio)            | Senha do banco de dados                        |
| `DB_NAME`  | `marketplacedehardware` | Nome do banco de dados                         |

## Primeiros passos na aplicação

O arquivo `schema.sql` cria apenas a estrutura das tabelas (sem dados pré-cadastrados). Ao abrir a aplicação pela primeira vez:

1. Cadastre usuários em **Cadastro** (`addUser.php`).
2. Cadastre categorias, modelos de hardware e anúncios em **+ Anuncie Conosco!** (`addAnuncio.php`).
3. A partir daí, você pode testar os fluxos de compra (`comprar.php`), pedidos (`pedidos.php`) e disputas (`disputas.php`).
