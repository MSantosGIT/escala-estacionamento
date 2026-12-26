# AGENTS.md — Contexto do projeto (manter SEMPRE atualizado)

Sistema **APE — Apoio Externo · Gestão de Escala de Estacionamento** (PHP + MySQL/MariaDB,
PWA). Gerencia escala da equipe de apoio ao estacionamento: colaboradores, veículos,
escalas, disponibilidade, trocas, check-in, checklist, contagem de carros por evento,
alertas e relatório anual.

## Repositório e deploy

- `origin` = `https://github.com/MSantosGIT/escala-estacionamento` — branch `main`.
- **Fluxo de atualização** (obrigatório após cada alteração aprovada):
  1. Alterar e testar local → `php -l` nos arquivos alterados.
  2. Testar no navegador local (`http://localhost/escala_estacionamento`).
  3. `git add` + `git commit` + `git push origin main`.
  4. No servidor de produção: `git pull origin main` (via SSH — dados em `CONTEXTO_LOCAL.md`).
  5. Validar lint + HTTP (resposta 200/302 esperada sem sessão).
- **NUNCA existir 2 máquinas na mesma versão desatualizada**: local ≡ GitHub ≡ servidor.
- Arquivos ignorados (não versionar): `config/db.php`, `uploads/`, `seed.php`, `*.log`,
  `CONTEXTO_LOCAL.md`. Segredos vivem só nesses arquivos — **não checar segredos no repo público**.

## Ambientes

- **Local (dev):** `C:\xampp\htdocs\escala_estacionamento` — XAMPP (Apache + MariaDB 10.4 + PHP).
  Banco `escala_estacionamento` (root sem senha). URL: `http://localhost/escala_estacionamento`.
- **Produção:** VPS `45.164.243.235` — Debian 13, Apache, PHP 8.4, MariaDB 11.8.
  Site: `/var/www/instituto/public_html/escala` → `https://apoioescala.com.br/escala`
  (DNS A `@` → `45.164.243.235` no Registro.br; vhost `instituto.conf` /
  `instituto-le-ssl.conf`; certificado Let's Encrypt em
  `/etc/letsencrypt/live/apoioescala.com.br/`; renovação automática via certbot).
  Banco `escala_estacionamento` (usuário próprio; senha no `config/db.php` do servidor).
- **PHP de produção (limites de upload):** `/etc/php/8.4/apache2/php.ini`.
  Em 11/10/2026 subiram de `upload_max_filesize` 2M→**10M** e `post_max_size` 8M→**20M**
  (fotos do evento/veículo acima de 2 MB não subiam — o app aceita até 6 MB, o PHP descartava).
  Backup: `/etc/php/8.4/apache2/php.ini.bak-20261011`. Após alterar, `systemctl reload apache2`.
  Local (XAMPP) usa 512M e não reproduz o problema.

## Migração de domínio (26/12/2026)

- `apoioexterno.mooo.com` (FreeDNS/afraid.org) passou a retornar `NXDOMAIN` em
  24/12/2026 e **não é mais usado**. Foi substituído por **`apoioescala.com.br`**
  (Registro.br), mantendo o caminho **`/escala`**:
  `https://apoioescala.com.br/escala` (login em `/escala/login.php`).
- DNS: registro **A** da raiz (`@`) → `45.164.243.235` no Modo Básico do
  Registro.br (*Configurar endereçamento → Endereço do site*, somente o IPv4, sem
  `http://`, que criaria redirecionamento 302 e quebraria o HTTPS). `www` **não**
  tem registro DNS nem cobertura no certificado por decisão do usuário — usar
  sempre a raiz.
- Apache (`/etc/apache2/sites-enabled/instituto.conf` e `instituto-le-ssl.conf`):
  `ServerAlias apoioescala.com.br www.apoioescala.com.br`, redirecionamento 301
  HTTP → HTTPS e certificado Let's Encrypt em
  `/etc/letsencrypt/live/apoioescala.com.br/` (renovação automática via certbot).
  **Atenção:** `camfish.com.br` é o vhost padrão nas portas 80/443; qualquer novo
  domínio precisa de `ServerAlias`/vhost explícito para não abrir o site do camfish.
- Validado em 26/12/2026: HTTPS 200 / Versão 2.1.0, cadeia TLS válida, 301 para
  HTTPS e demais domínios da VPS intactos. Histórico detalhado, comandos e backups
  em `CONTEXTO_LOCAL.md` (gitignored).

## Controle de versão

- A versão da aplicação fica no arquivo `VERSION` (raiz do projeto, texto simples,
  ex.: `1.1.0`) e é lida em runtime por `appVersao()` (`includes/functions.php`).
- É exibida no **rodapé da tela de login** (`login.php`) e no rodapé interno
  (`includes/footer.php`) como **“Versão X.Y.Z”**, permitindo conferir qual versão
  está publicada em cada ambiente.
- **Bump obrigatório** de `VERSION` em cada alteração publicada (seguir SemVer:
  MAJOR.MINOR.PATCH), antes do `git commit`. Assim basta olhar o login em produção
  para confirmar se o `git pull` aplicou a versão esperada.
- Se houver commits **após** o último bump, fazer um novo bump antes de publicar:
  a versão exibida deve sempre refletir o código que está no ar (v1.2.2 corrigiu
  esse descolamento deixado por commits posteriores ao bump para 1.2.1).
- Se a versão exibida for `dev`, o arquivo `VERSION` não foi encontrado no deploy.

## Banco de dados

- Schema base em `database.sql` + migrations `migration_*.sql` (todas idempotentes).
- As ~19 tabelas atuais já estão aplicadas tanto no local quanto na produção.
- **Mudanças de schema:** criar `migration_*.sql`, aplicar no local E na produção,
  e rodar novamente apenas o necessário (idempotente).

## Cron de produção (já instalado no crontab do root)

```
0 8 * * *  php /var/www/instituto/public_html/escala/cron_confirmacoes.php      # diário 08:00
```
Log: `/var/log/escala_cron.log`.

Não existe cron semanal de geração de escala: ele foi removido na v1.2.0 junto com as
ferramentas automáticas. A escala do mês seguinte é gerada automaticamente a partir do
dia 22, no 1º acesso do administrador (ou manualmente pela tela de Escalas).

## Convenções

- **Prévia obrigatória antes de codar:** apresentar entendimento, arquivos/escopo afetados,
  efeitos esperados, o que fica de fora e versão pretendida; aguardar confirmação explícita
  antes de editar código. Leitura/diagnóstico não precisam de prévia — a edição, sim.
- PHP, sem comentários desnecessários; fuso `America/Sao_Paulo` (PHP + MySQL `-03:00`).
- UTF-8; senhas com `password_hash`/`password_verify`; CSRF em formulários.
- Credenciais/uso: ver `CONTEXTO_LOCAL.md` (gitignored).

## REGRA OBRIGATÓRIA

Ao final de cada tarefa que altere ambiente, senhas, URLs, commits ou infraestrutura:
**atualizar este `AGENTS.md` e o `CONTEXTO_LOCAL.md` imediatamente** — commit/push se houver
mudança no AGENTS.md. Nunca deixar o contexto desatualizado entre sessões.