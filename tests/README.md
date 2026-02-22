# Testing

Tests use a **separate database** (`task_manager_testing`) so your development data is never modified.

## First-time setup

Create the test database once (same credentials as your main DB):

**PostgreSQL:**
```bash
createdb task_manager_testing
```

**MySQL:**
```bash
mysql -u root -e "CREATE DATABASE task_manager_testing"
```

Then run tests:
```bash
php artisan test
```
