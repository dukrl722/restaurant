# Restaurante

Créditos e reservas de almoço e janta. Laravel 13, PHP 8.6, Inertia 3, Vue 3, Tailwind 4 e MySQL 8.4.

## Rodar localmente

O ambiente usa Laravel Sail; só o Docker é necessário. Na primeira vez, instale as dependências do PHP com um container temporário:

```bash
docker run --rm -u "$(id -u):$(id -g)" -v "$(pwd):/app" -w /app composer:latest composer install --ignore-platform-reqs --no-scripts
cp .env.example .env
```

Depois:

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail pnpm install --frozen-lockfile
./vendor/bin/sail pnpm run build
./vendor/bin/sail pnpm run prepare
```

O último comando ativa as verificações automáticas do Git. O primeiro `up` monta a imagem do PHP: leva alguns minutos e ocupa cerca de 2 GB. Antes de montar, o Docker pode mostrar `authorization failed` para `sail-8.6/app`; é só um aviso, porque essa imagem existe apenas na sua máquina.

Se alguma porta já estiver em uso, troque `APP_PORT` (e a porta em `APP_URL`), `VITE_PORT` ou `FORWARD_DB_PORT` no `.env`. Para a caixa de e-mails, acrescente `FORWARD_MAILPIT_DASHBOARD_PORT`.

O sistema abre em http://localhost. Ao editar as telas, use `./vendor/bin/sail pnpm run dev` no lugar do `build`. Para parar, `./vendor/bin/sail stop`.

O MySQL fica acessível na porta 3307 da máquina. As contas de teste estão em `database/seeders/DatabaseSeeder.php`. Para testar com o sistema já em uso (clientes, reservas, créditos e avaliações das últimas semanas), rode `./vendor/bin/sail artisan db:seed --class=DemoDataSeeder`. No desenvolvimento, os e-mails caem em uma caixa local: http://localhost:8025.

## Idiomas

Os textos ficam em inglês no código e são traduzidos em `lang/pt_BR.json` e `lang/es.json`, com a frase em inglês como chave. Mensagens de validação e formatos de data ficam em `lang/{en,pt_BR,es}/`. O sistema segue o idioma do navegador e usa inglês quando ele não é português nem espanhol. Os e-mails vão no último idioma que a pessoa usou.

Ao criar um texto novo, use `__('Text')` no PHP ou `t('Text')` nas telas e inclua a tradução nos dois arquivos.

## Tema claro e escuro

O sistema segue o tema do aparelho, e o botão no topo permite trocar. A escolha fica em um cookie do navegador. Cada cor tem a versão clara e a escura em `resources/css/app.css`; nas telas, use esses nomes (`bg-surface`, `text-ink`, `text-link`) em vez de cores fixas como `bg-white`.

## Regras e verificações

As regras de código estão em [CONSTITUTION.md](CONSTITUTION.md). O commit confere a formatação dos arquivos alterados; o push roda tudo:

| O que confere | Comando (depois de `./vendor/bin/sail`) |
|---|---|
| Formatação do PHP | `pint` |
| Erros de tipo no PHP | `php vendor/bin/phpstan analyse --memory-limit=1G` |
| Sintaxe antiga e código morto | `php vendor/bin/rector --dry-run` |
| Formatação das telas | `pnpm run format` |
| Erros comuns nas telas | `pnpm run lint` |
| Tipos nas telas | `pnpm run types:check` |
| Testes | `artisan test` |

Os testes usam o `.env.testing` e um banco separado, chamado `testing`. Sem esse arquivo, não rode os testes: eles apagariam os dados do banco de desenvolvimento.

## Envio real de e-mails

Funciona com qualquer serviço que ofereça SMTP.

1. No serviço escolhido, verifique o domínio do remetente (registros SPF e DKIM).
2. No `.env`, preencha `MAIL_HOST`, `MAIL_PORT`, `MAIL_SCHEME`, `MAIL_USERNAME`, `MAIL_PASSWORD` e `MAIL_FROM_ADDRESS`. Nunca coloque a senha no `.env.example`.
3. Confira que `APP_URL` é o endereço público do sistema, pois os links dos e-mails usam esse valor.
4. Rode `./vendor/bin/sail up -d --force-recreate queue` e teste:

```bash
./vendor/bin/sail artisan mail:test voce@seudominio.com
```

Os e-mails saem em segundo plano, com até 4 tentativas. Em produção, mantenha `php artisan queue:work` sempre rodando e agende `php artisan schedule:run` a cada minuto, para os lembretes de prazo. Para ver e reenviar o que falhou: `php artisan queue:failed` e `php artisan queue:retry all`.

## Pendência

`composer.json` ignora o alerta `PKSA-pfdn-kcbw-n4m7`. Remova a exceção de `config.audit.ignore` ao atualizar `league/commonmark` para 2.11.1 ou superior.
