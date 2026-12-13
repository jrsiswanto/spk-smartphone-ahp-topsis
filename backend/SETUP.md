# Backend local setup

The API connects with PDO. XAMPP defaults are `localhost:3306`, database `db_spk_smartphone`, user `root`, and an empty password. Override them with `SPK_DB_HOST`, `SPK_DB_PORT`, `SPK_DB_NAME`, `SPK_DB_USER`, and `SPK_DB_PASS` when needed.

Apply additive schema changes to an existing database by running the files under `backend/migrations/` in numeric order. Do not re-import `database.sql` into a database with data: that initial-install script drops and recreates the project tables.

To reproduce the manual AHP–TOPSIS workbook while retaining the full smartphone inventory, apply migration `006_sps_reference_topsis.sql` and run `php scripts/sync_sps_reference.php`. TOPSIS then ranks the 50 workbook reference models; catalog and Admin continue to use the complete active inventory. The reference CSV is `data/sps_reference_50.csv`.

For an existing user account to use the workbook's pairwise matrix and weights, run `php scripts/align_sps_ahp_weights.php --email=user@example.com --apply` with that account's email. This replaces only that user's active C1–C6 AHP inputs and leaves archived criteria and calculation history intact.

Password recovery stores only a SHA-256 token hash, expires after 30 minutes, and accepts the token once. Registration verification uses a separate token table and token namespace, expires after 24 hours, and holds new accounts inactive until activated. Configure these environment variables for Apache and restart it:

- `SPK_MAIL_ENABLED=1`
- `SPK_MAIL_FROM=no-reply@your-domain`
- `SPK_FRONTEND_URL=http://localhost:5173`
- `SPK_SMTP_HOST=smtp.your-provider.example`
- `SPK_SMTP_PORT=587` (465 is also supported with implicit SSL)
- `SPK_SMTP_SECURE=tls` (`tls`, `ssl`, or `none`)
- `SPK_SMTP_USER=your-smtp-user`
- `SPK_SMTP_PASS=your-smtp-password`

If `SPK_SMTP_HOST` is omitted, the backend falls back to PHP `mail()` and the SMTP/sendmail settings in `C:\xampp\php\php.ini`. Both registration and password recovery require working mail delivery. Verify actual mailbox delivery in the SMTP provider before treating it as operational.

When mail delivery is not configured, the recovery endpoint returns HTTP 503 before looking up the address. This avoids revealing whether an email is registered.
