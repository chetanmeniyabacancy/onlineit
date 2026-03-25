# AI Repo Pipeline Manager (Laravel)

This project is a Laravel app that lets users:

- Login with GitHub OAuth
- Select a repository
- Auto-create/update a GitHub Actions workflow
- Send Claude prompts to update a file in the selected repo
- Use Sanctum API tokens (for Chrome extension integration)
- Configure staging and production branches for automatic deployment

## Implemented Flow

1. Visit `/` and login with GitHub.
2. Open `/dashboard` to create an API token.
3. From API (or extension):
   - `GET /api/repos` to list repos
   - `POST /api/repos/select` to choose repo
   - `POST /api/pipeline/sync` to install CI workflow
   - `POST /api/claude/prompt` to apply AI code update and commit
4. In dashboard:
   - Select staging and production branch names
   - Sync workflow to selected repository
   - Pushes to those branches trigger deploy jobs

## Branch-based Deployment Setup

In dashboard set:

- `staging_branch` (for example: `staging`)
- `production_branch` (for example: `main`)

Then click **Sync GitHub Actions Workflow**.

In target GitHub repository, add secrets:

- `STAGING_DEPLOY_CMD`
- `PRODUCTION_DEPLOY_CMD`

Examples:

- `ssh ubuntu@staging-server "cd /var/www/site && git pull origin staging && npm ci && npm run build"`
- `ssh ubuntu@prod-server "cd /var/www/site && git pull origin main && npm ci && npm run build"`

When code is pushed to the configured branch, matching deploy command runs automatically.

## Localhost Branch Testing with Virtual Hosts

Yes, you can test staging/prod locally with Apache virtual hosts.

Example setup:

- `staging.local` -> `/opt/lampp/htdocs/your-repo-staging/public`
- `prod.local` -> `/opt/lampp/htdocs/your-repo-prod/public`

Use two separate local git checkouts on different branches:

```bash
git clone <repo> your-repo-staging
git clone <repo> your-repo-prod
cd your-repo-staging && git checkout staging
cd ../your-repo-prod && git checkout main
```

Update both checkouts when branch changes (manually or with webhook script).

## Jenkins Integration (Optional)

You can integrate Jenkins instead of GitHub deploy commands:

- GitHub webhook -> Jenkins job
- Jenkins pipeline pulls branch, builds, deploys
- Keep this app only for repo/branch/prompt orchestration

This Laravel app already supports GitHub Actions out of the box, which is usually simpler than Jenkins for this use case.

## Environment Variables

Set these in `.env`:

```env
APP_URL=http://localhost:8000

GITHUB_CLIENT_ID=...
GITHUB_CLIENT_SECRET=...
GITHUB_REDIRECT_URI=${APP_URL}/auth/github/callback

ANTHROPIC_API_KEY=...
ANTHROPIC_MODEL=claude-3-7-sonnet-latest
```

## GitHub OAuth App Setup

In GitHub Developer Settings, create an OAuth App:

- Homepage URL: your app URL (for example `http://localhost:8000`)
- Authorization callback URL: `${APP_URL}/auth/github/callback`

## Run Locally

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

## API Usage (Bearer Token)

Create token from dashboard, then:

```bash
curl -H "Authorization: Bearer YOUR_TOKEN" \
-H "Accept: application/json" \
http://localhost:8000/api/repos
```

Select repo:

```bash
curl -X POST -H "Authorization: Bearer YOUR_TOKEN" \
-H "Content-Type: application/json" -H "Accept: application/json" \
-d '{"full_name":"owner/repo"}' \
http://localhost:8000/api/repos/select
```

Sync pipeline:

```bash
curl -X POST -H "Authorization: Bearer YOUR_TOKEN" \
-H "Accept: application/json" \
http://localhost:8000/api/pipeline/sync
```

Claude prompt:

```bash
curl -X POST -H "Authorization: Bearer YOUR_TOKEN" \
-H "Content-Type: application/json" -H "Accept: application/json" \
-d '{
  "file_path": "src/App.jsx",
  "page_url": "https://your-site.com",
  "prompt": "Change the header color to blue",
  "commit_message": "feat: update header style via AI"
}' \
http://localhost:8000/api/claude/prompt
```
