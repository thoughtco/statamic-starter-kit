# Working on this site

A Thought Collective site: Statamic 6 on Laravel, built from `thoughtco/statamic-starter-kit`. Templates are Antlers, the front end is Tailwind 4, Alpine and Vite, and some listings use Livewire. `README.md` covers each package and partial in detail; read the relevant section before changing one.

Add what is particular to this site at the bottom of this file, and correct anything here that no longer matches the site.

## Commands
- `npm run dev`, `npm run build`
- `php artisan test` (few sites have meaningful tests, so also look at the pages you changed)
- `vendor/bin/pint --dirty` to format the PHP you changed
- `php please stache:clear` when content or blueprint changes don't show up

## What is in Git
Staging or production owns the data; Git keeps the structure. Check `.gitignore` before relying on this.
- Tracked: collection, taxonomy, navigation and global yaml, blueprints, fieldsets, forms, roles and groups.
- Not tracked: entries, terms, global values, trees, users, uploaded assets, form submissions, and addon settings in `resources/addons`.
- When a change needs something untracked, say so in the PR, with what to copy or set on each environment.

## Building pages
- Pages are a `panels` replicator. Each panel is a fieldset added to the replicator, with a matching partial in `resources/views/_panels/{type}`. Don't define panel fields inline in the blueprint.
- Use the existing partials for output: `_partials/snippets/images`, `video` and `links`, and `_partials/forms/fields` for form fields.
- Videos need a compressed H.264 MP4 and a WebM.

## SEO (SEO Pro)
- Site defaults are saved in `resources/addons/seo-pro.yaml`, which is not tracked, so set them in the control panel on each environment.
- Section defaults live under `inject: seo:` in the collection or taxonomy yaml, which is tracked.
- Redirects go in SEO Pro.
- JSON-LD goes in SEO Pro's JSON-LD fields, not in templates. Statamic blocks `to_json` in control panel content by default and only logs it, so allow it with `allowedContentModifiers` (`'@default', 'to_json'`) in `config/statamic/antlers.php`.

## Queues and caching
- Queues run on Redis through Vigilance, not Horizon. Servers need a `vigilance:supervise` daemon and the scheduler, with `migrate --force` and `vigilance:terminate` in the deploy script.
- Static caching is off on local and staging and `half` on production, so test caching changes with `STATAMIC_STATIC_CACHING_STRATEGY=half`.
- If a panel lists entries, work out what must be re-cached when one changes. The listeners in `app/Listeners` have commented examples using `InvalidateTags`.

## This site
