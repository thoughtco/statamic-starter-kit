# Starter Kit
The starter kit is an attempt give you the additional extras TC run on top of a Statamic install. If you feel something else which is used on a regular basis should be installed, let us know and we can have a look.

### Install

On the blank Statamic install, SSH in and run  

```php please starter-kit:install thoughtco/statamic-starter-kit```  


- **Clear Site:** Yes in most cases as it will generally be a blank slate you’re running from
- **Super Admin:** No, users are already setup for TC Staff.

Once installed, enter values in the prompts to update the `APP_NAME`, `APP_KEY` and `APP_URL` in the .env file.

You'll also be asked which environment the site is (`local`, `staging` or `production`). This sets the environment-specific values for you:

| | `local` / `staging` | `production` |
| --- | --- | --- |
| `APP_ENV` | `local` / `staging` | `production` |
| `APP_DEBUG` | `true` | `false` |
| `STATAMIC_STATIC_CACHING_STRATEGY` | `null` | `half` |
| `REDIS_DB` | `2` | `1` |

When a site moves environment later (eg. staging to live), update these values in the server's .env by hand.

A `CLAUDE.md` with our conventions is installed too, so Claude Code knows how our sites are put together. Add anything particular to the site at the bottom of it.

By default the following packages are added:

**Cookie Panel:**
- Outputs a cookie panel
- Requires setup in the global config where specification of various cookies used on sites need to be added.
- Not needed on every site, so isn’t brought into the layout via Antlers.
- Full output information is available [here](https://packagist.org/packages/thoughtco/statamic-cookiepanel)

**Forms Pro:**
- Statamic's first-party forms add-on (`statamic/forms-pro`): multi-page forms with conditional page logic, Automagic Forms (a hosted, branded URL per form), form summaries/charts in the CP, connections (Google Sheets, HubSpot, Kit, Mailchimp, Mailcoach, Slack, Twilio), unique instances per entry, and extra fieldtypes including Address.
- **Commercial add-on:** free to use on local/staging, but a Forms Pro license must be bought on the Statamic Marketplace and added to the site's statamic.com license before it goes live.
- Requires Statamic `^6.44`.
- Config lives in `config/statamic/forms-pro.php`. Automagic Forms are switched on globally but each form has to opt in from its settings in the CP, so nothing is exposed until someone turns it on. URLs are `/forms/{handle}` and are excluded from static caching.
- Address autocomplete needs `FORMS_PRO_ADDRESS_AUTOCOMPLETE_PROVIDER` (`google` or `geoapify`) and `FORMS_PRO_ADDRESS_AUTOCOMPLETE_KEY` in the `.env`. Use a browser key restricted to the site's domain, not the server-side `GOOGLE_MAPS_GEOCODING_API_KEY`.
- Connection credentials (`FORMS_PRO_HUBSPOT_ACCESS_TOKEN`, `FORMS_PRO_MAILCHIMP_API_KEY` etc.) are added to the `.env` per site as needed; see the config file for the full list.
- To customise the Antlers field templates, run `php artisan vendor:publish --tag=forms-pro-fields`. They're published to `resources/views/vendor/forms-pro/forms`.
- Forms Pro's frontend JS (the `formsPro` Alpine component for multi-page forms, plus address autocomplete) and Statamic's frontend helpers (`Statamic.$conditions`, needed for conditional fields) are imported from `vendor/` in `resources/js/site.js`, so nothing needs publishing.
- **Field partials** (`resources/views/_partials/forms/fields/{type}`) cover every core form fieldtype and the Forms Pro Address field. The new form fieldtypes are stored as their underlying type, so Short Answer/Name/Email/Phone/Website use `text`, Long Answer `textarea`, Dropdown `select`, Multiple Choice `radio`, Number `integer`, Currency `float`, Date/Time Picker `date`/`time`, Upload `form_upload`, Heading `form_heading`, Paragraph `form_paragraph` and Banner `info`.
  - Conditional fields work whenever the form tag has a JS driver (`js="alpine:form"`, `js="forms_pro_alpine"` etc.): each field is wrapped in an `x-if` built from its conditions.
  - Binding: `driver="livewire"` and `driver="precognition"` keep working as before. Otherwise, with a JS driver, Statamic's own attributes are used (`x-model.fill` with the right scope). For `js="forms_pro_alpine_precognition:myscope"`/`js="alpine_precognition:myscope"` pass `alpine_scope="myscope"` to the partial if the scope isn't `form`.
  - Errors: server errors are output for every driver, and errors from Forms Pro pages submitted in the background (`formsPro.errors`) are shown too.
  - Optional partial params: `show_label`, `divClass`, `inputClass`.
- The form panel (`_panels/form`) and `formHandler` (`resources/js/components/forms.js`) handle multi-page forms: pass `pages` (the page ids) to `formHandler` and render each page in `<template x-if="currentPage === 'page_id'">`. Pages before the last are posted in the background (the server picks the next page from the page logic), the last page goes through precognition, and `_page` is sent with every precognition request so validation runs against the current page.
- `resources/views/forms.antlers.html` is a working multi-page example using `js="forms_pro_alpine"` (pages, back/next buttons, button labels, page logic and restrictions all come from the CP).
- Documentation is available [here](https://statamic.dev/frontend/forms-pro)

**Livewire**
- A Laravel Livewire integration for Statamics Antlers engine.
- Full information for this integration is available [here](https://packagist.org/packages/marcorieser/statamic-livewire)
- Full documentation on Livewire is available [here](https://livewire.laravel.com)
- Used by the News Listing component (see [News Listing](#news-listing-livewire) below).

**Redirects:**
- The thoughtco/statamic-redirects package has been retired in favour of the SEO Pro Redirects released in V7.70

**Postmark Spam Check**
- Checks form submission content against Postmarks spam check API
- Full documentation is available [here](https://packagist.org/packages/thoughtco/statamic-postmark-spamcheck)

**SEOPro:**
- Allows the Search Engine Management of each entry and can be configured using the `statamic/seo-pro.php` config file
- Allows the production of sitemap.xml
- Read the documentation at [here](https://statamic.com/addons/statamic/seo-pro/docs)
- Make sure any collections that don't need SEO have that disabled on a sitewide basis.
- Look at adding a default image.
- If we're not using the assets container and are using a different container, this will need changed in the config file.
- Any redirects should be added to the redirects area here.

**Social Links:**
- Some sites have articles (news / events .etc) which have sharing icons on them. This add-on generates the links for you so all you need to do is drop in the antlers tag. Documentation is available [here](https://statamic.com/addons/aerni/social-links).

**Vigilance:**
- [Vigilance](https://github.com/anousss007/laravel-vigilance) runs the queue workers and gives a dashboard for monitoring jobs, artisan commands and the scheduler (it replaces Laravel Horizon). See [Queues & Vigilance](#queues--vigilance) below.

**Statamic CP Resources:**
- Allows the inclusion of any videos generated on for clients. If you generate a video on from a screen record on your own computer, it should be added here and the client pointed to this page.

### Google Maps
The following ENV Variables will need added.

- `GOOGLE_MAPS_GEOCODING_API_KEY`: the api key to be used across the site to display the map. 
- `GOOGLE_MAP_ID`: the id of the map from the Google Cloud Console.

Please make sure you set up a new billing project in the client name.

A video of how to obtain both the key and the id can be found [here](https://tc-cms-training.nbg1.your-objectstorage.com/thought_collective/google_cloud_credentials.mp4).

### Postmark
We don’t use our own servers to send emails from, we rely on Postmark for delivery with the added bonus of we get visibility on deliverability .etc.

- Create Postmark server at www.postmarkapp.com - if you need an account setup, let me know. 
    - This is a two step process
        - Create the server within Postmark
        - Create the sender signature.
        - [Setup Video](https://tc-cms-training.nbg1.your-objectstorage.com/thought_collective/setup_of_postmark_server.mp4)
        - Add the API Key to `POSTMARK_TOKEN` env variable
        
### Queues & Vigilance
Queued jobs (including static cache warming) run on Redis and are worked and monitored by [Vigilance](https://anousss007.github.io/laravel-vigilance/), which replaced Laravel Horizon. The `.env.thoughtco` defaults are:

- `QUEUE_CONNECTION=redis`
- `REDIS_DB`: `2` on local/staging and `1` on production (set by the install prompt), so the two environments don't share queue data if they're on the same Redis server.
- `STATAMIC_STATIC_WARM_QUEUE=recache`: static cache warming jobs are pushed onto their own `recache` queue so they don't hold up everything else.

`config/vigilance.php` is exported with the starter kit. A single supervisor (`supervisor-1`) works both the `default` and `recache` queues on the `QUEUE_CONNECTION` connection (override with `VIGILANCE_SUPERVISOR_CONNECTION`) with auto balancing:

| Environment | Max processes |
| --- | --- |
| `production` | 10 |
| `staging` | 3 |
| `local` | 3 |

Jobs get 1 try and a 60 second timeout.

**Database:** Vigilance stores what it records (job/command/schedule runs, failures, metrics and APM data) in SQLite. The install sets `DB_CONNECTION=sqlite` and comments out the MySQL `DB_` values, so Laravel uses `database/database.sqlite`. It creates that file, adds `*.sqlite*` to `database/.gitignore` so it's never committed, and runs `php artisan migrate --force`. `app/Providers/VigilanceServiceProvider.php` puts SQLite in WAL mode with a 5 second busy timeout, so the dashboard can read while Vigilance writes and busy moments wait instead of erroring with "database is locked". On a very busy site, lower `VIGILANCE_SAMPLE_RATE` or set `VIGILANCE_APM_ENABLED=false`.

**Vigilance `.env` values** (in `.env.thoughtco`, so they end up in every site's `.env`):

| Variable | Default | |
| --- | --- | --- |
| `VIGILANCE_ENABLED` | `true` | Turns all capture off when `false` |
| `VIGILANCE_PATH` | `vigilance` | Dashboard URL (the CP link follows it) |
| `VIGILANCE_SUPERVISOR_CONNECTION` | `redis` | Set to the queue connection you choose at install |
| `VIGILANCE_SAMPLE_RATE` | `1` | Share of successful runs kept (e.g. `0.1` on busy sites); failures are always kept |
| `VIGILANCE_RETENTION_DAYS` | `14` | Days successful runs are kept |
| `VIGILANCE_RETENTION_FAILED_DAYS` | `30` | Days failures are kept |
| `VIGILANCE_APM_ENABLED` | `true` | Request/query/performance tracking. Set to `false` to monitor queues only |
| `VIGILANCE_CONTROL_ENABLED` | `false` | Dispatching jobs and running artisan commands from the dashboard |

Add `VIGILANCE_DB_CONNECTION` to point Vigilance at a separate database connection.

The maintenance commands (`vigilance:prune` daily, `vigilance:snapshot` every five minutes, `vigilance:schedule-sync` hourly) are registered in `bootstrap/app.php`, so the Laravel scheduler (`php artisan schedule:run` every minute) must be running.

**On the server:**
- Make sure Redis is installed and running, and PHP has the `pdo_sqlite` extension.
- `database/database.sqlite` lives in the site folder and isn't in git. If the site uses zero-downtime deployments, add it to the shared files so it isn't lost on each release.
- Add a daemon for `php artisan vigilance:supervise` (in Ploi, add it under the site's Queue/Daemons, not as a standard queue worker).
- Make sure the scheduler cron is enabled for the site.
- Add `php artisan migrate --force` and `php artisan vigilance:terminate` to the deploy script, so new migrations run and the supervisor restarts on the new code after each deploy.
- Optional: add `php artisan vigilance:deploy` to the deploy script to record deploy markers for release health, and a second daemon for `php artisan vigilance:check` for server stats and the APM heartbeat.

**Dashboard access:**
Vigilance is linked from the CP under **Tools → Vigilance** (`/vigilance`, change with `VIGILANCE_PATH`). Access is controlled by the `viewVigilance` gate in `app/Providers/VigilanceServiceProvider.php`: it's open in the `local` environment, and everywhere else restricted to logged in users with an `@thoughtcollective.com` email address (case-insensitive). Anyone else, including guests, is denied. Manually dispatching jobs and running artisan commands from the dashboard is off by default (`VIGILANCE_CONTROL_ENABLED=false`).

### Static Caching
`config/statamic/static_caching.php` has been slimmed down to the settings we actually change, with Statamic's own defaults used for everything else.

- `STATAMIC_STATIC_CACHING_STRATEGY` is `null` on local/staging and `half` on production (set by the install prompt).
- Background re-caching is now on by default (`STATAMIC_BACKGROUND_RECACHE=true`), so URLs are re-cached in the background and overwrite the existing cache instead of being cleared first. Visitors keep getting a cached page while it rebuilds.
- Warming runs on the `recache` queue via Vigilance (see [Queues & Vigilance](#queues--vigilance)). The queue connection and the `--insecure` flag can be set with `STATAMIC_STATIC_WARM_QUEUE_CONNECTION` and `STATAMIC_STATIC_WARM_INSECURE`.
- The `CsrfTokenReplacer` and `NoCacheReplacer` replacers are enabled.
- No invalidation rules ship by default (the old `seo_pro_site_defaults` rule has been removed). Add rules per site as needed.

### Blueprints

#### Panels in fieldsets
- We generally setup sites to run off a replicator field type. 
- Individual panels should be added as fieldsets and then add to the replicator field type
- Please try and get into the habit of this.
    - It allows you the ability to edit the panel once.
    - It allows the panel to be re-used in different areas of the website if necessary.

### Fieldsets
There are three fieldsets setup in the default build:
- **Button:** a link fieldset that will output a elements based on the information passed from each button. If more links are needed in a row, then the button fieldtype should be added to a replicator.

```
{{ if link_type }}
  {{ partial:_partials/snippets/links class="your classes" }}
{{/if }}
```

will output something similar to:

```
<a href="https://www.thoughtcollective.com" rel="noopener" target="_blank" title="Title Attribute Text=" aria-label="Aria Label Text" class="your classes"></a>
```

If you don't need any classes, simply leave the attribute out. Any classes should be specified directly in the html and not left to the client to input.

- **Video:** A series of fields that will allow the output of a 3rd party or local video using the code below. This should be used for all video output.

    Any videos **MUST** be compressed with MP4 (Encoded as H.264) and Webm types created.

```
  {{ partial:_partials/snippets/video video_type="{video_type}" }}
```


- **Slider Settings:** Contains Slider Effect, Time Delay and pagination and should be used on sliders with the relevant data attribute for the slider. The data-attributes are available via the API information at https://swiperjs.com.

- **Form Settings:** Contains two text inputs to allow specification of button wording pre and post submission. Also contains a textarea to allow input of a success message to display on successful form submission.

### Globals
There are 4 globals setup
- **Analytics:**
  - By default, one field to contain the Google Tag Manager ID. Adding an ID here will output the relevant data layer code for Consent Mode 2.
  - If anymore settings are needed in relation to any analytics functions, they should be added here through the blueprint.
- **Contact:**
  - Basic fields for main points of contact
- **Social Media:**
  - The social media handles associated with the website.
- **Cookie Panel:**
  - Contains settings relevant to the Cookie panel. This may not be relevant to the site you’re on, so if it’s not, please remove so as not to confuse the client.

### Collections
May need mounted to relevant page entry if a new one is added. The news collection needs to mounted to the relevant news page.

### News Listing (Livewire)
The news collection comes with a Livewire-powered listing that handles category filtering, sorting and pagination without full page reloads.

**Files:**
- `app/Livewire/NewsListing.php`: the component class.
- `resources/views/livewire/news_listing.antlers.html`: the listing markup (category buttons, sort select, entry cards and pagination links).
- `resources/views/livewire/pagination.blade.php`: the pagination template used by the component.
- `resources/views/_panels/news_listing.antlers.html`: a basic panel that drops the component onto a page.
- `content/taxonomies/news_categories.yaml` and `resources/blueprints/taxonomies/news_categories/news_category.yaml`: the News Categories taxonomy used for filtering.

**Usage:**
Add the component anywhere in Antlers with:

```
{{ livewire:news-listing }}
```

or use the `_panels/news_listing` partial. There's no `news_listing` fieldset yet, so if you want it available in the page replicator, add one as per [Panels in fieldsets](#panels-in-fieldsets).

**What it does:**
- Pulls published entries from the `news` collection for the current site only.
- Shows 9 entries per page (`$pageLimit`), with pagination handled by `MarcoRieser\Livewire\WithPagination`.
- Filters by News Category: clicking a category button calls `setCategory('{slug}')`, and `setCategory('')` shows all entries. Filtering uses the `news_categories` taxonomy, so the news blueprint needs a `news_categories` taxonomy field for entries to be filterable.
- Sorts by `recent` (date, newest first — the default) or `alphabetical` (title A–Z) via `wire:model.live="sort"`.
- Changing the category or the sort order resets back to page 1.
- The chosen category and sort are kept in the query string (`?category=...&sort=...`), so filtered views can be linked to and survive a refresh. Default values are left out of the URL.
- Each card expects a `listing_image` field on the news entry and uses the [Image Partial](#image-partial) for output.

**Customising:**
- The markup is deliberately bare. Style `news_listing.antlers.html` and `pagination.blade.php` for the site you're working on.
- To change the number of entries per page, update `$pageLimit` in `NewsListing.php`.
- To add another sort option, add a case to the `match ($this->sort)` block in `entries()` and a matching `<option>` in the view.
- If the site uses a different collection or taxonomy handle, update `whereCollection('news')` and `news_categories::` in `entries()`.

**Static caching:**
The listing updates via Livewire requests, but the initial page render is still statically cached. `config/statamic/static_caching.php` only caches the query strings listed in `allowed_query_strings` (`page`, `category` and `sort`), so each `?category=` / `?sort=` combination is cached as its own page. If you add another URL-bound property to the component, add it to `allowed_query_strings` too, or linked filtered views will all serve the unfiltered page.

### Users
Admin role, need to add permissions to it if collections etc are added.

### Image Partial
The generation of the picture element has now been moved into a partial.
```
  {{ partial
          src="_partials/snippets/images"
          :image="url"
          imageAlt="{ alt ?? heading ?? page.title }"
          srcset_from="_partials/snippets/srcset"
          width="574"
          height="250"
          loading_eager="true"
          sizes="(min-width:1024px) 1024px, (min-width:768px) 768px, (min-width:468px) 468px, 20vw"
          class="absolute top-0 left-0 w-full h-full object-cover"
      }}
```

The following parameters can be passed:

> **@param image:** 
An image URL. (required)  
**@param sizes:** 
The sizes attribute. Something like `(min-width: 768px) 55vw, 90vw` for example.  
**@param aspect_ratio:** 
Pass in an aspect ratio to crop the image in a certain way. `16/9` for example or specify a second ratio for larger screens: `1/1 large:1/2`.  
**@param skip_ratio_steps:** 
Integer. Skip 1, 2 or 3 ratio steps to force small screens rendering big images to use mobile cropping instead of `large` cropping.  
**@param srcset_from:** 
The path to a partial with an alternative srcset definition array. Something like `snippets/srcset_full_width` for example.  
**@param class:** 
Add optional CSS classes.  
**@param cover:** 
Boolean. Whether the image should cover the parent. Uses the focus position.
**@param bg:** 
String. Sets a background color for transparent images.  
**@param blur:** 
Integer. Adds a blur effect to the image. Use values between 0 and 100.  
**@param brightness:** 
String. Adjusts the image brightness. Use values between -100 and +100, where 0 represents no change.  
**@param contrast:** 
String. Adjusts the image contrast. Use values between -100 and +100, where 0 represents no change.  
**@param filter:** 
String. Applies a filter effect to the image. Accepts `greyscale` or `sepia`.  
**@param flip:** 
String. Flips the image. Accepts `v`, `h` and `both`.  
**@param gamma:** 
Float. Adjusts the image gamma. Use values between 0.1 and 9.99.  
**@param orient:** 
String. Rotates the image. Accepts `auto`, `0`, `90`, `180` or `270`.  
**@param sharpen:** Integer. Sharpen the image. Use values between 0 and 100.  
**@param pixelate:** 
Integer. Applies a pixelation effect to the image. Use values between 0 and 1000.  
**@param lazy:** 
Boolean. Whether the image should be natively lazy loaded.  
**@param quality:** 
Integer. Set image quality. Defaults to 85.  
**@param imageAlt:** 
String. Set the alt text you want to use on the image.

### Map Partial
A snippet which outputs a Google Map with the 3rd Party Consent for cookies included. 
An API key and a Map ID are required which you can do [here](https://github.com/thoughtco/statamic-starter-kit?tab=readme-ov-file#env-variables)

*Note: this is only a starting point and the snippet should be amended for your particular use case.*
```
  {{ 
    partial:_partials/snippets/map
    :locations="locations"
  }}
```

> **@param locations:**
Array. Send locations through to the map partial.

### Additional Image Information
We use the BlurHash addon to create a blurred version of the image and then when the image has loaded the main image is brought in.
See https://packagist.org/packages/thoughtco/statamic-blurhash for more information on image blurring. Front End should deal with the 
transformation from the blurred image to the live image.

### Outputting Forms
Forms use the concept of a 'driver' (either `precognition`, `livewire` or blank) so the appropriate code is loaded depending on the context the are used.

The fields loop should now become the below for precognition:

```
{{ fields }}
    {{ partial:if_exists src="_partials/forms/fields/{{ type }}" driver="precognition" }}
{{ /fields }}
```
The below for LiveWire (model_prefix is the path to the model we're updating, eg data.):

```
{{ fields }}
    {{ partial:if_exists src="_partials/forms/fields/{{ type }}" driver="livewire" model_prefix="data." }}
{{ /fields }}
```

If you want to show the labels:

```
{{ fields }}
    {{ partial:if_exists src="_partials/forms/fields/{{ type }}" show_label="true" }}
{{ /fields }}
```

### Clearing cache

Clearing the cache using `php artisan cache:clear` will no longer clear the stache or asset cache. Most of the time this is what you want as rebuilding the stache can be slow.

If you want to manually clear and re-warm the stache use  

`php please stache:clear && php please stache:warm`.

If you want to clear the assets meta cache use:  

`php artisan cache:clear asset_meta`.  

If you want to clear the assets folder cache use:  
`php artisan cache:clear asset_container_contents`.  

Most of the time you'll want to do both:  
`php artisan cache:clear asset_meta && php artisan cache:clear asset_container_contents`

