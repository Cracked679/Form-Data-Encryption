# Form Data Encryption — local learning lab

A PHP and MySQL CRUD demonstration for learning authenticated encryption at rest. This version is intentionally local-only and uses synthetic data. It is not suitable for real personal data or production deployment.

## Improvements over the legacy version

- AES-256-GCM with a fresh random nonce, authentication tag and field-specific associated data.
- A versioned ciphertext format and a mandatory externally configured 32-byte key.
- Parameterized SQL for CRUD operations, input validation, output escaping and CSRF tokens.
- Database settings from environment variables; generic error responses.
- No third-party browser scripts, public AJAX endpoint or web-accessible debug page.
- New table `tbl_user_v2` so the old `tbl_user` table is not altered.

## Run locally (no paid services required)

Install a supported PHP 8.2+ release with OpenSSL and PDO MySQL extensions, and a local MySQL-compatible database. Use an isolated test database and user with only necessary permissions.

1. Create the local demo database and run `schema.sql` against it.
2. Configure the environment in your local shell. Enter your own local database settings; do not commit secrets.

```sh
export DB_DSN='mysql:host=127.0.0.1;dbname=form_demo;charset=utf8mb4'
export DB_USER='your_local_demo_user'
read -rs DB_PASSWORD
export DB_PASSWORD
export APP_ENCRYPTION_KEY="$(php -r 'echo base64_encode(random_bytes(32));')"
```

Retain the generated key securely outside the repository if you need to read the same test records later. Generating a new key makes existing ciphertext unreadable. Never reuse legacy key material.

3. From this repository, run:

```sh
php -S 127.0.0.1:8000
```

Open http://127.0.0.1:8000 and use fictional records only.

## Local checks

```sh
php -l function.php
php -l database_connection.php
php -l index.php
php -l user_action.php
php -l test.php
php test.php
```

The CLI test checks encryption/decryption, random nonces, tampering, field binding and key rejection. Manually test adding, viewing, editing and deleting fictional records against an isolated database.

## Design limits

- No public deployment, production authentication, authorization, multi-user separation, key rotation service or recovery workflow.
- Randomized ciphertext prevents the legacy ciphertext search and equality-based email duplicate check; this demo lists up to 100 recent records instead.
- Legacy ciphertext is deliberately rejected. No automatic migration, database data deletion or history rewrite is included. If any real legacy records or credentials exist, consult the owner before migration and rotate any exposed secrets.
- Historical versions remain in Git history. This change alone does not revoke old credentials or protect old data.

## License

MIT — see [LICENSE.txt](LICENSE.txt).
