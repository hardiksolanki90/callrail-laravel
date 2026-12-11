# CallRail for Laravel

A small Laravel client for [CallRail's v3 API](https://apidocs.callrail.com/): calls, companies, trackers and tags, with every list paged for you.

- PHP 8.3+, Laravel 11, 12 or 13.
- Uses Laravel's own HTTP client, so `Http::fake()` works in your tests.
- Read-only for now.

## Requirements

- PHP 8.3 or newer.
- Laravel 11, 12 or 13.
- Composer 2.
- A CallRail account with an API key (CallRail → Settings → API Keys).

## Install

Composer installs a package by its name, `hardiksolanki/callrail-laravel`. Where it fetches it from depends on where the package lives. Pick one of the three ways below, then follow [Set it up](#set-it-up).

### A. From a folder on your computer (while you build the package)

Use this while the package isn't on GitHub yet. Composer links the folder into your app, so every change you make in the package shows in the app straight away.

1. Put the package folder somewhere near your app, for example:

   ```
   Projects/
   ├── callrail-laravel/   ← this package
   └── my-app/             ← your Laravel app
   ```

2. In your app's `composer.json`, add a `repositories` list (or add to the one that's there) pointing at the folder. The path is relative to the app:

   ```json
   "repositories": [
       {
           "type": "path",
           "url": "../callrail-laravel",
           "options": { "symlink": true }
       }
   ]
   ```

3. From the app's folder, install it. `@dev` is needed because the folder has no version tag yet:

   ```bash
   composer require hardiksolanki/callrail-laravel:@dev
   ```

   Composer should say `Symlinking from ../callrail-laravel`. `vendor/hardiksolanki/callrail-laravel` is now a link to your folder.

> **Docker:** a container only sees the folders mounted or copied into it. If your app runs in Docker, the package folder has to be inside the build context or mounted at the same relative path, or Composer won't find it.

### B. From a private GitHub repository (for your team)

Use this to share the package inside the company without making it public.

1. Push the package to its own GitHub repository, for example `github.com/hardiksolanki/callrail-laravel`, and tag a release:

   ```bash
   git tag v1.0.0
   git push origin v1.0.0
   ```

2. In the app's `composer.json`, point at the repository:

   ```json
   "repositories": [
       {
           "type": "vcs",
           "url": "https://github.com/hardiksolanki/callrail-laravel"
       }
   ]
   ```

3. Give Composer a GitHub token so it can read the private repository. Create a fine-grained token with read access to that repository only, then run this once on each machine (it is saved in Composer's own settings, never in your project):

   ```bash
   composer config --global github-oauth.github.com <your-token>
   ```

   On a server or in CI, set the `COMPOSER_AUTH` environment variable instead of saving the token to disk.

4. Install a released version:

   ```bash
   composer require hardiksolanki/callrail-laravel:^1.0
   ```

### C. From Packagist (public)

Only if the package should be public.

1. Make the GitHub repository public and tag a release (as in B.1).
2. Sign in at [packagist.org](https://packagist.org), choose **Submit**, and paste the repository's address.
3. Turn on the GitHub hook Packagist offers, so every new tag appears there without you doing anything.
4. In any app, no `repositories` entry is needed:

   ```bash
   composer require hardiksolanki/callrail-laravel
   ```

## Set it up

1. **Nothing to register.** Laravel finds the service provider and the `CallRail` facade by itself (package auto-discovery).

2. **Add your CallRail details to the app's `.env`:**

   ```dotenv
   CALLRAIL_API_KEY=your-api-key
   CALLRAIL_ACCOUNT_ID=ACC0123456789
   ```

   The account id is the part after `/a/` in CallRail's web address when you're signed in. Never commit `.env`.

3. **Clear the cached config** if the app caches it:

   ```bash
   php artisan config:clear
   ```

4. **Check it works:**

   ```bash
   php artisan tinker
   ```

   then type `CallRail::companies()->pluck('name')`. You should see your CallRail companies. A `RequestException` with 401 means the key is wrong; 404 means the account id is wrong.

5. **Optional: publish the config** to change any setting below:

   ```bash
   php artisan vendor:publish --tag=callrail-config
   ```

   This copies it to `config/callrail.php` in your app.

### Settings

| Setting | `.env` | Default | What it does |
|---|---|---|---|
| `api_key` | `CALLRAIL_API_KEY` | none | Your CallRail API key. Required. |
| `account_id` | `CALLRAIL_ACCOUNT_ID` | none | Your CallRail account id. Required. |
| `base_url` | `CALLRAIL_BASE_URL` | `https://api.callrail.com/v3` | CallRail's API address. |
| `timeout` | | `30` | Seconds to wait for each request. |
| `per_page` | | `250` | Records per page when listing (CallRail's maximum). |
| `page.enabled` | `CALLRAIL_PAGE` | `false` | Turns the calls page on. |
| `page.prefix` | | `callrail` | The page's address, `/callrail`. |
| `page.middleware` | | `['web', 'auth']` | Who can open the page. |
| `page.cache_minutes` | | `15` | How long the page keeps CallRail's answers. |
| `page.chart_js` | | Chart.js 4.4.1 on jsDelivr | Where the page loads Chart.js from. |

## Update or remove

- **Update** to the newest version your app allows: `composer update hardiksolanki/callrail-laravel`. With install A the link always shows the folder's current code, so there's nothing to update.
- **Remove:** `composer remove hardiksolanki/callrail-laravel`, then delete the `repositories` entry and the `CALLRAIL_*` lines from `.env`.

## Troubleshooting

| What you see | Why | Fix |
|---|---|---|
| `Could not find a matching version of package hardiksolanki/callrail-laravel` | Composer doesn't know where the package is, or there's no released version | Add the `repositories` entry (A or B). With A, add `:@dev`. With B, push a tag. |
| `minimum-stability` error | A folder or branch has no version, and your app accepts only stable releases | Use `:@dev` as in A, or tag a release. |
| GitHub asks for a username and password | Composer has no token for the private repository | Do B.3. |
| `Class "CallRail" not found` | Auto-discovery didn't run | Run `composer dump-autoload` and `php artisan package:discover`. |
| `Set CALLRAIL_API_KEY` | The key isn't in `.env`, or the config is cached | Add it, then run `php artisan config:clear`. |
| `/callrail` gives 404 | The page is off | Set `CALLRAIL_PAGE=true` and clear the config cache. |
| `/callrail` sends you to the login page | You aren't signed in to the app | Sign in, or change `page.middleware`. |
| The page shows numbers but no charts | The browser couldn't load Chart.js (offline, or blocked by a Content-Security-Policy) | Allow `cdn.jsdelivr.net`, or set `page.chart_js` to a copy your app serves. |

## Releasing a new version

1. Make the change, run the tests (`composer test`), and commit.
2. Pick the next number by [semantic versioning](https://semver.org): `1.0.1` for a fix, `1.1.0` for something new, `2.0.0` when apps must change their code.
3. Tag and push it: `git tag v1.1.0 && git push origin v1.1.0`.
4. Apps get it with `composer update hardiksolanki/callrail-laravel`.

## Use

```php
use HardikSolanki\CallRail\Facades\CallRail;

// One record
$call = CallRail::call('CAL123');
$company = CallRail::company('COM123');
$tracker = CallRail::tracker('TRK123');

// Lists are lazy: pages are fetched only as you go through them.
$calls = CallRail::calls([
    'company_id' => 'COM123',
    'start_date' => '2026-01-01',
    'end_date' => '2026-01-31',
    'fields' => 'source,landing_page_url,milestones',
]);

foreach ($calls as $call) {
    // ...
}

CallRail::companies(['status' => 'active'])->pluck('name');
CallRail::trackers()->take(10)->all();   // one request
CallRail::tags()->count();               // every page

// Any other GET endpoint under the account
CallRail::get('users');
CallRail::list('integrations');
```

Every query option from CallRail's docs is passed through as it is. You can also inject `HardikSolanki\CallRail\CallRail` instead of using the facade.

## The calls page

The package has one page of charts at `/callrail`:
- the number of calls, how many were answered, how many were missed, and the average answered call;
- calls per day, answered and missed (a stacked bar chart);
- calls by source, top 10.

A From and To date (the last 30 days by default) and, when the account has more than one, a company pick what it shows.

It is off until you turn it on, and only signed-in users can open it:

```dotenv
CALLRAIL_PAGE=true
```

Publish the config to change the address (`page.prefix`), who may open it (`page.middleware`, by default `web` and `auth`), or how long CallRail's answers are kept (`page.cache_minutes`, 15). The charts use Chart.js 4.4.1 from jsDelivr. If your Content-Security-Policy blocks it, set `page.chart_js` to your own copy. To restyle the page, publish the view:

```bash
php artisan vendor:publish --tag=callrail-views
```

## Errors

A refused request (wrong key, missing record, CallRail's limit of 1,000 requests an hour) throws Laravel's `Illuminate\Http\Client\RequestException`. A missing key or account id throws an `InvalidArgumentException` naming the setting.

## Testing

```bash
composer install
composer test
```

## Licence

MIT. See [LICENSE](LICENSE).
