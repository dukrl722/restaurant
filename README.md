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

O MySQL fica acessível na porta 3307 da máquina. As contas de teste estão em `database/seeders/DatabaseSeeder.php`. Os e-mails enviados ficam em `storage/logs/laravel.log`.

## Testes

Rodam no MySQL, em um banco separado chamado `testing`.

```bash
./vendor/bin/sail artisan test
```

## Pendência

`composer.json` ignora o alerta `PKSA-pfdn-kcbw-n4m7`. Remova a exceção de `config.audit.ignore` ao atualizar `league/commonmark` para 2.11.1 ou superior.
