# 💸 ms_cobranca

**Microsserviço de cobrança em PHP (Laravel Lumen): sobe um CSV de débitos, processa em fila e dispara e-mail para quem está vencido.**

![PHP](https://img.shields.io/badge/PHP-8.1-777BB4?logo=php&logoColor=white)
![Laravel Lumen](https://img.shields.io/badge/Laravel%20Lumen-8-FF2D20?logo=laravel&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-5.7-4479A1?logo=mysql&logoColor=white)
![Redis](https://img.shields.io/badge/Redis-fila%20%2F%20cache-DC382D?logo=redis&logoColor=white)
![Docker](https://img.shields.io/badge/Docker%20Compose-pronto-2496ED?logo=docker&logoColor=white)
![Licença](https://img.shields.io/badge/licen%C3%A7a-MIT-green)

Feito para o fluxo clássico de cobrança em lote: a planilha chega, o
processamento pesado vai para a fila (nada de travar a requisição), os
débitos vencidos e ainda não avisados recebem e-mail, e cada envio fica
registrado para não cobrar a mesma pessoa duas vezes.

## ✨ O que ele faz

- 📤 **Upload de CSV** de cobranças pela API, com registro da importação
  (nome original, total de linhas) na tabela `importacaos`.
- ⚙️ **Processamento assíncrono** em job (`ProcessarCobrancaJob`) na fila
  Redis, lendo o arquivo em blocos de 1024 linhas e gravando com
  `upsert` por `name` + `email` na tabela `cobrancas` — reimportar a
  mesma planilha atualiza em vez de duplicar.
- 📧 **E-mail de cobrança vencida** (`EmailJob`): busca débitos com
  `debtDueDate` até hoje e sem e-mail enviado, manda a mensagem e grava
  o envio em `mail_cobrancas`. Roda pelo agendador a cada minuto
  (comando `api:sendmail`) ou sob demanda pela API.
- 🔁 **Workers gerenciados pelo Supervisor** dentro do container
  (`queue:work` + `schedule:run`), sem precisar de processo manual.
- 🧪 **Mailhog** como SMTP fake para testar o envio sem mandar e-mail de
  verdade: caixa de entrada em <http://localhost:8025>.
- 📄 **CRUD completo** de importações, cobranças e e-mails enviados,
  com listagem paginada de cobranças.

## 🧱 Stack

| Peça | Uso |
| --- | --- |
| PHP 8.1 + Apache | runtime da API (Dockerfile na raiz) |
| Laravel Lumen 8 | framework da API (`src/api`) |
| MySQL 5.7 | importações, cobranças e e-mails enviados |
| Redis | fila dos jobs (`QUEUE_CONNECTION=redis`) e cache |
| Supervisor | workers da fila e agendador |
| Mailhog | SMTP de testes (portas 1025/8025) |
| Docker Compose | sobe tudo com um comando |

O repositório também traz um frontend boilerplate em
`src/frontend-challenge-boilerplate` (React + Vite) com telas de upload
e listagem de arquivos que consomem esta API.

## 🚀 Como rodar

Pré-requisito: Docker com Docker Compose.

```bash
git clone https://github.com/thyagopacher/ms_cobranca.git
cd ms_cobranca
docker compose up -d --build
```

A API responde pelo host `api.local` (vhost do Apache). Adicione ao seu
arquivo de hosts:

```text
127.0.0.1   api.local
```

No Linux/macOS é `/etc/hosts`; no Windows,
`C:\Windows\System32\drivers\etc\hosts`.

Depois, dentro do container, instale as dependências e rode as
migrations:

```bash
docker exec -it apache_web /bin/bash
cd /var/www/html/api
cp .env.example .env   # ajuste DB_HOST=mysql e as credenciais do compose
composer install
php artisan migrate
```

Portas expostas pelo compose: API `80`, MySQL `3306`, Redis `6379`,
Mailhog SMTP `1025` e interface `8025`.

Confira se subiu:

```bash
curl http://api.local/
# {"php_version":"8.1.x","app_version":"Lumen (8.x)"}
```

## 📋 Formato do CSV

Primeira linha é cabeçalho (descartada no processamento); as colunas são
separadas por vírgula, nesta ordem:

```csv
name,governmentId,email,debtAmount,debtDueDate,debtId
Maria Silva,12345678901,maria@example.com,150.75,2023-11-10,550e8400-e29b-41d4-a716-446655440000
Joao Souza,98765432100,joao@example.com,200.00,2023-12-01,550e8400-e29b-41d4-a716-446655440001
```

| Coluna | Significado |
| --- | --- |
| `name` | nome do sacado |
| `governmentId` | número do documento |
| `email` | e-mail do sacado |
| `debtAmount` | valor do débito |
| `debtDueDate` | data de vencimento (`AAAA-MM-DD`) |
| `debtId` | UUID do débito |

Linhas sem `name` são ignoradas. O par `name` + `email` é único:
reimportar atualiza o registro existente.

## 🔌 Endpoints

Base: `http://api.local` — todas as rotas de negócio ficam sob
`/cobranca`, com CORS liberado.

### Importação (planilhas enviadas)

| Método | Rota | O que faz |
| --- | --- | --- |
| `POST` | `/cobranca/importacao/save-file` | upload do CSV no campo `arquivo`; salva, registra e dispara o job de processamento |
| `GET` | `/cobranca/importacao/find-file/{id}` | busca uma importação pelo id |
| `GET`/`POST` | `/cobranca/importacao/list-file` | lista importações |
| `DELETE` | `/cobranca/importacao/delete-file/{id}` | exclui uma importação |

```bash
curl -X POST http://api.local/cobranca/importacao/save-file \
  -F arquivo=@cobrancas.csv
# {"Status":true,"Msg":"Arquivo salvo arquivo processamento","IdImportacao":1}
```

### Processamento (cobranças importadas)

| Método | Rota | O que faz |
| --- | --- | --- |
| `POST` | `/cobranca/processamento/save-cobranca` | cria/atualiza uma cobrança avulsa |
| `GET` | `/cobranca/processamento/find-cobranca/{id}` | busca uma cobrança pelo id |
| `GET`/`POST` | `/cobranca/processamento/list-cobranca` | lista cobranças (aceita `pagina` e `limite`) |
| `DELETE` | `/cobranca/processamento/delete-cobranca/{id}` | exclui uma cobrança |

### E-mails de cobrança

| Método | Rota | O que faz |
| --- | --- | --- |
| `DELETE` | `/cobranca/mail/send-email-cobranca` | dispara o `EmailJob` de cobrança vencida |
| `POST` | `/cobranca/mail/save-email` | cria/atualiza um registro de e-mail |
| `GET` | `/cobranca/mail/find-email/{id}` | busca um e-mail pelo id |
| `GET`/`POST` | `/cobranca/mail/list-email` | lista e-mails enviados |
| `DELETE` | `/cobranca/mail/delete-email/{id}` | exclui um registro de e-mail |

O e-mail enviado tem o assunto **“Cobrança vencendo em alguns dias”** e
o corpo no formato `Olá {name} seu titulo esta vencido desde o dia
{dd/mm/aaaa} no valor de R$ {debtAmount}`. Em ambiente local ele cai no
Mailhog (<http://localhost:8025>), sem sair para a internet.

## 🔄 Fluxo por dentro

```text
POST save-file ──► importacaos ──► ProcessarCobrancaJob (fila Redis)
                                        │  blocos de 1024 linhas
                                        ▼
                                   cobrancas (upsert name+email)
                                        │
              schedule a cada minuto ──► EmailJob
                                        │  vencidas e sem envio
                                        ▼
                              e-mail (Mailhog/SMTP) + mail_cobrancas
```

A leitura do CSV (`CobrancaCsvParser`) e a montagem da mensagem
(`CobrancaEmailMessage`) são lógica pura, separadas dos services que
falam com banco, fila e SMTP — é o que permite testá-las sem subir a
infraestrutura.

## 🧪 Testes

```bash
cd src/api
composer install
vendor/bin/phpunit --filter CobrancaCsvParserTest
```

Os testes unitários cobrem o parser do CSV (cabeçalho descartado,
mapeamento das colunas, `debtAmount` como float, linhas vazias
ignoradas) e a mensagem do e-mail de cobrança. A suíte completa roda
com `composer teste`; note que `FileTest` espera um
`arquivo_cobranca.csv` no storage local, como o gerado por um upload em
ambiente local.

## 📁 Estrutura

```text
.
├── docker-compose.yml        # web + mysql + redis + mailhog
├── Dockerfile                # PHP 8.1/Apache + Supervisor + extensões
├── supervisord.conf          # workers da fila e agendador
├── vhost/                    # vhost api.local
└── src/
    ├── api/                  # API Laravel Lumen
    │   ├── app/
    │   │   ├── Http/Controllers/   # importação, cobrança, e-mail
    │   │   ├── Jobs/               # ProcessarCobrancaJob, EmailJob
    │   │   ├── Services/           # regras + parser/mensagem puros
    │   │   └── Models/             # Importacao, Cobranca, EmailCobranca
    │   ├── database/migrations/
    │   ├── routes/web.php          # todas as rotas /cobranca/*
    │   └── tests/
    └── frontend-challenge-boilerplate/  # front React + Vite
```

## 📄 Licença

[MIT](LICENSE) © Thyago Henrique Pacher — use, copie e adapte à vontade.
