
# Opções B3

Sistema acadêmico de negociação de opções (Laravel 13 + PostgreSQL).

## Como rodar

```bash
composer install
cp .env.example .env

# Editar DB_* no .env com os dados do PostgreSQL

php artisan key:generate
php artisan migrate
php -S 127.0.0.1:8010 -t public
```

Acesse: [http://127.0.0.1:8010](http://127.0.0.1:8010)
