# Restaurante

Créditos e reservas de almoço e janta. Laravel 13, PHP 8.6, Inertia 3, Vue 3, Tailwind 4 e MySQL 8.4.

## Rodar localmente

O ambiente usa Laravel Sail; só o Docker é necessário. Na primeira vez, instale as dependências do PHP com um container temporário:

```bash
docker run --rm -v "$(pwd):/app" -w /app composer:latest composer install --ignore-platform-reqs --no-scripts
cp .env.example .env
```

Depois:

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail npm ci
./vendor/bin/sail npm run build
```

O sistema abre em http://localhost:8000. Ao editar as telas, use `./vendor/bin/sail npm run dev` no lugar do `build`. Para parar, `./vendor/bin/sail stop`.

O MySQL fica acessível na porta 3307 da máquina. As contas de teste estão em `database/seeders/DatabaseSeeder.php`. No desenvolvimento, os e-mails caem em uma caixa local: http://localhost:8025.

## Testes

Rodam no MySQL, em um banco separado chamado `testing`.

```bash
./vendor/bin/sail artisan test
```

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
