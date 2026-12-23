# Changelog

All notable changes to this starter kit will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [Unreleased]

### Added

- Forms Pro (`statamic/forms-pro`) as a dependency, with `config/statamic/forms-pro.php` exported. Automagic Forms stay enabled at the default `/forms` route (each form still has to opt in from the CP).
- Forms Pro address autocomplete variables (`FORMS_PRO_ADDRESS_AUTOCOMPLETE_PROVIDER`, `FORMS_PRO_ADDRESS_AUTOCOMPLETE_KEY`) in `.env.thoughtco`.
- `/forms/*` excluded from static caching so Automagic Forms (and their multi-page progress) aren't cached.
- Form field partials for every core form fieldtype and the Forms Pro Address field (`integer`, `float`, `date`, `time`, `toggle`, `yes_no`, `form_upload`, `dictionary`, `image_choice`, `opinion_scale`, `star_rating`, `ranking`, `group`, `form_heading`, `form_paragraph`, `info`, `spacer`, `hidden`, `address`), plus shared `_wrapper` and `_attributes` partials.
- Conditional field logic in the field partials (`x-if` on `show_field`) when the form uses a JS driver.
- Statamic's frontend helpers and Forms Pro's frontend JS imported in `resources/js/site.js`.
- Vigilance (`anousss007/vigilance`) as the queue worker supervisor and monitoring dashboard, replacing Laravel Horizon. `config/vigilance.php` is exported with a single `supervisor-1` working the `default` and `recache` queues (10 processes on production, 3 on staging/local, 1 try, 60 second timeout, same as the old Horizon setup).
- `app/Providers/VigilanceServiceProvider.php` with the `viewVigilance` gate (open on local, otherwise `@thoughtcollective.com` emails only), registered in `bootstrap/providers.php`.
- Sites now use SQLite: the install sets `DB_CONNECTION=sqlite`, creates `database/database.sqlite` (git-ignored) and runs `migrate --force` for Vigilance's tables.
- `VigilanceServiceProvider` puts the SQLite connection in WAL mode with a 5 second busy timeout.
- Vigilance variables in `.env.thoughtco` (`VIGILANCE_ENABLED`, `VIGILANCE_PATH`, `VIGILANCE_SUPERVISOR_CONNECTION`, `VIGILANCE_SAMPLE_RATE`, `VIGILANCE_RETENTION_DAYS`, `VIGILANCE_RETENTION_FAILED_DAYS`, `VIGILANCE_APM_ENABLED`, `VIGILANCE_CONTROL_ENABLED`), so they end up in every site's `.env`. `VIGILANCE_SUPERVISOR_CONNECTION` is set from the queue connection prompt.
- Vigilance maintenance commands (`vigilance:prune`, `vigilance:snapshot`, `vigilance:schedule-sync`) scheduled in `bootstrap/app.php`.
- GitHub Actions CI workflow that runs `composer validate` and Laravel Pint (style check) on every push/PR.
- `description` and `license` fields to `composer.json` so `composer validate` passes cleanly.
- Site `.gitignore`, kept in the kit as `site.gitignore` and installed over Statamic's default `.gitignore` by `StarterKitPostInstall.php`. It ignores staging-owned data (entries, terms, global values, trees, users, uploaded assets, form submissions) and Statamic-generated data in `storage/statamic` (revisions, search indexes), while keeping the structure (collection/taxonomy/nav/global YAML, blueprints, fieldsets) tracked, plus build output, Statamic caches and editor files.
- SEO Pro broken link detection on by default: `SEO_PRO_TRACK_BROKEN_LINKS=true` in `.env.thoughtco`. Checks run through the scheduler (SEO Pro registers them itself); run `php please seo-pro:scan-broken-links` to index links in existing content.
- Site `CLAUDE.md`, kept in the kit as `site.CLAUDE.md` and renamed to `CLAUDE.md` by `StarterKitPostInstall.php`. It gives Claude Code our Statamic conventions: what is and isn't in Git, how panels are built, where SEO Pro settings and JSON-LD live, and how queues and static caching are set up. Site-specific notes go at the bottom.

### Changed

- Form field partials rewritten for Statamic 6.44 / Forms Pro: they use the generated field `id` and `name` (nested Group fields now work), respect default and old values, output server errors for every driver, show Forms Pro page errors, support the `forms_pro_alpine` / precognition JS drivers, use fieldsets and legends for radios and checkboxes, and keep labels for screen readers when `show_label` is off. `divClass` and `inputClass` are now applied.
- `resources/views/forms.antlers.html` is now a Forms Pro multi-page example.
- `formHandler` supports Forms Pro multi-page forms (`pages` param, `currentPage`, `isFinalPage`, `goToPreviousPage()`), and the form panel renders every page with back/next buttons and the button labels from the CP. The panel's fields now use `driver="precognition"`, so `formHandler`'s errors and bindings reach them, and Turnstile only shows on the last page.
- Precognition fields no longer overwrite what's been typed when a page is shown again (`x-init` uses `??=`).
- Forms Pro Address partial has its own markup so it binds correctly in scoped Alpine forms.
- The CP **Tools** nav link now points to Vigilance (`/vigilance`) instead of Horizon.
- `StarterKitPostInstall.php` no longer installs Horizon. It runs `php artisan migrate --force` instead, warning rather than failing if migrations fail.
- `resources/blueprints/collections/news/news.yaml`: bumped `earliest_date` to a more current date.
- `resources/blueprints/globals/social_media.yaml`: renamed the `Pinterest` replicator set key to `pinterest` for consistency with the other lowercase set keys.
- `app/Console/Commands/PanelUsage.php`: fixed a check that skipped pages with zero panels (`< 1` didn't correctly handle non-numeric/empty values); now uses `empty()`.
- `resources/js/components/maps.js`: fixed a marker `infoWindow` scoping bug where the info window instance wasn't available inside the click listener; fixed marker scale precedence.
- `app/Console/Commands/ScrapeGoogleUrls.php`: explicitly passed the `$escape` parameter to `fputcsv()` to avoid a PHP 8.4 deprecation warning.
- `README.md`: reworded the Slider Settings section to point to swiper.js's own API docs instead of an outdated description.
- `.gitignore`: trimmed down to just `.idea` and `.DS_Store`.

### Removed

- Laravel Horizon (`laravel/horizon`, `config/horizon.php` and `app/Providers/HorizonServiceProvider.php`). New sites only, existing sites stay on Horizon.

### Fixed

- `app/Listeners/GlobalListener.php`: geocoding lookups that fail (bad address, API key issue, etc.) no longer throw uncaught exceptions — they're now logged and surfaced to the editor as a Statamic CP toast notification instead.
- `app/Console/Commands/TestNotification.php`: added a `class_exists()` guard so passing a non-existent `--class` fails with a clear error instead of a fatal error.
- `npm run build` failing on new sites with `Cannot find package 'vite-plus'`. Statamic's skeleton now ships a `vite.config.ts` that imports from `vite-plus`, but the kit's `package.json` replaces the skeleton's and doesn't include it. The kit now exports its own `vite.config.ts` using plain `vite`, so the build no longer depends on the skeleton's config.

### Removed

- The `statamic:scheduled-cache-invalidator:run` schedule (it relied on the Mity scheduled-cache-invalidator addon, which we no longer use), the unused `app/Console/Kernel.php` that was silently failing to schedule it, and the orphaned `config/statamic-scheduled-cache-invalidator.php`.
- `app/Console/Commands/ImportRedirects.php` and its references (superseded / unused).
- `app/Listeners/RecacheUrl.php` and its `UrlInvalidated` event mapping in `EventServiceProvider.php` (unused).
- Static Cache Manager references (`duncanmcclean/static-cache-manager`) from the README and the `access static-cache-manager utility` permission in `resources/users/roles.yaml` (package not used by this kit).
- Stale `image:` front-matter reference on `content/collections/pages/home.md` pointing at an asset that no longer applies.

[Unreleased]: https://github.com/thoughtco/statamic-starter-kit/compare/main...HEAD
