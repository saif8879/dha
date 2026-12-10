# DHANODE — Rules for everyone working on this repo (developers and AI tools)

This repo holds the Dhanode web application (Laravel, this folder) and the
mobile app (Flutter, in `dhanode_app/`). Follow these rules every time.

## 1. Branches
- `main` = the code that is live. It is locked. Nobody pushes to `main` directly.
- Every task gets its own branch made from the latest `main`:
  `feature/<short-name>`, `fix/<short-name>` or `security/<short-name>`.
- When the task is finished: open a Pull Request into `main`. Prince approves it.
- Only code that is merged into `main` may go to the live server.

## 2. Every handover message must say
- Branch name
- What changed (one line per change)
- Tests run and their result (say "not run" if not run — never claim it)

## 3. Never put these in Git
- `.env` and any copy of it, passwords, API keys, tokens
- Mobile signing files: `key.properties`, `.jks`, `.keystore`
- Firebase files: `google-services.json`, `GoogleService-Info.plist`
- Database dumps, backups, zip/tar files, build output, `vendor/`, `node_modules/`
If a secret gets committed by mistake: tell Prince the same day. The key must be changed — deleting the commit is not enough.

## 4. Code safety
- Do not add code that runs hidden commands, sends data to unknown sites,
  or is scrambled (encoded/obfuscated). This repo was rebuilt because the old
  repo had malicious code.
- Do not add a new package/library without saying its name and why in the Pull Request.
- Do not change the stack or versions (Laravel, PHP, React, Flutter) without Prince's OK.
- Run the tests before opening a Pull Request:
  `php artisan test` (backend) and `flutter test` (inside `dhanode_app/`).
