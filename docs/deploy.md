# Deployment

Decision: `decisions.md` D17. Workflows: `.github/workflows/ci.yml`, `.github/workflows/deploy.yml`.

**Status: CI is usable now; deploys are not.** The host's PHP version is account-wide and stays on 7.4 for Joomla
until the cutover window (D11), so no domain on the account can serve the Symfony app before then. Nothing should be
pushed to `staging` or `production` until that window. The environment and deploy-key setup below happens then.

| Branch | Environment | Domain | Directory on the host |
|---|---|---|---|
| `staging` | `staging` | dev.grovetutors.co.uk | `domains/dev.grovetutors.co.uk` |
| `production` | `production` | grovetutors.co.uk | `domains/grovetutors.co.uk` |

A push to either branch runs the CI gates, builds a release (Composer without dev packages, Vite build), and rsyncs it
to the host. The deploy then clears and warms the cache, installs bundle assets and runs Doctrine migrations.

The deploy stops before copying anything when:

- the target `public_html` still contains Joomla's `configuration.php` (decisions.md D11, D12);
- the target has no `.env.local`.

## What is copied

`bin`, `config`, `public_html`, `src`, `templates`, `vendor` (each synchronised with `--delete`), plus `.env`,
`composer.json`, `composer.lock`, `symfony.lock`.

Never touched: `.env.local`, `var/`, and DirectAdmin's folders in the domain directory (`logs`, `stats`,
`public_ftp`, `private_html`, ...). Anything the application writes at runtime must live under `var/`.

## One-time setup

### GitHub

1. Create the repository and push `master`.
2. Create environments `staging` and `production` (Settings → Environments). On `production`, add yourself as a
   required reviewer and restrict deployments to the `production` branch; restrict `staging` to the `staging` branch.
3. In each environment add:

   | Kind | Name | Value |
   |---|---|---|
   | Secret | `SSH_PRIVATE_KEY` | private deploy key (below) |
   | Variable | `SSH_HOST` | `grovetutors.co.uk` |
   | Variable | `SSH_USER` | `u63719` |
   | Variable | `SSH_PORT` | `22` |
   | Variable | `SSH_KNOWN_HOSTS` | output of `ssh-keyscan -t ed25519,rsa grovetutors.co.uk` |
   | Variable | `DEPLOY_PATH` | `domains/dev.grovetutors.co.uk` or `domains/grovetutors.co.uk` |

4. Protect `master`, `staging` and `production` so that the CI checks must pass before merging.

### Deploy key

A dedicated key pair, used only by GitHub Actions: `~/.ssh/grove_github_deploy` (private) and
`~/.ssh/grove_github_deploy.pub` (public) on the development machine.

- Add the public key in DirectAdmin → SSH Keys → Paste Authorized Key.
- Paste the private key into the `SSH_PRIVATE_KEY` secret of both environments, then delete the local private key file
  if it is not needed elsewhere.

### Host, per domain

1. Remove the old site from the domain (staging: the 2019–2023 Joomla copy; production: at cutover, D11).
2. Create a MariaDB database and user in DirectAdmin.
3. Create `.env.local` in the domain directory (permissions `600`):

   ```dotenv
   APP_ENV=prod
   APP_DEBUG=0
   APP_SECRET=<random 32+ characters>
   DATABASE_URL="mysql://<user>:<password>@localhost:3306/<database>?serverVersion=10.11.18-MariaDB&charset=utf8mb4"
   DEFAULT_URI=https://<domain>
   ```

4. Before cutover only: put the domain's directory on PHP 8.5 with the required extensions (decisions.md D11).

## Running commands on the host

PHP 8.5 needs extra extensions loaded on this host; always go through `bin/php-host`:

```bash
cd ~/domains/<domain> && bin/php-host bin/console <command>
```
