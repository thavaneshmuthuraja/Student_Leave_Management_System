# 🔒 Security Policy

## Supported Versions

| Version | Supported |
|---------|-----------|
| Latest (`main`) | ✅ Yes |
| Older branches | ❌ No |

## ⚠️ Reporting a Vulnerability

**Please do NOT open a public GitHub Issue for security vulnerabilities.**

If you discover a security vulnerability, please report it responsibly:

1. Email the maintainer directly (see GitHub profile for contact).
2. Include a clear description of the vulnerability and steps to reproduce.
3. Allow up to **72 hours** for an initial response.

We will acknowledge your report, investigate, and provide a fix. You will be credited in the release notes (unless you prefer to remain anonymous).

## 🔐 Known Sensitive Areas

- **`config.php`** — Contains all credentials. This file is gitignored and must **never** be committed.
- **`uploads/`** — Contains user-uploaded documents (PDFs, images). This directory is gitignored.
- **Session management** — Sessions are started in `config.php` and are used for authentication throughout the app.

## 🛡️ Security Best Practices for Deployment

- Set `display_errors = 0` and `log_errors = 1` in `config.php` for production.
- Use HTTPS in production — update `BASE_URL` accordingly.
- Keep `vendor/` outside of the web root if possible, or restrict access via `.htaccess`.
- Regularly rotate API credentials (Twilio, Pusher, Gmail App Password).
- Set proper directory permissions: `uploads/` should be writable but not executable.
- Consider adding rate limiting to `login.php` and `forgot_password.php`.
