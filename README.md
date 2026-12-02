# JahanJob Connect

A WordPress plugin built for [JahanJob](https://jahanjob.com), a job-board website designed by the author. It imports job postings from the German Federal Employment Agency (Bundesagentur für Arbeit) into a job board built on **WP Job Board Pro**, keeps them in sync with the source, translates them into Persian, and manages their SEO lifecycle.

> Status: in production on [jahanjob.com](https://jahanjob.com). There is no automated test suite yet, and the SEO policy has not yet been exercised with real indexed traffic because indexing is currently disabled. See [Testing](#testing).

## Why it exists

JahanJob publishes German job listings for a Persian-speaking audience. Doing that by hand does not scale: listings appear and disappear daily, they are written in German, and expired pages need a deliberate SEO policy. This plugin automates the whole lifecycle.

## How it works

```
Bundesagentur API
       |
       v
  Fetch + detail enrichment
       |
       v
  Import as WP Job Board Pro listings (draft, for editorial review)
       |
       +--> Translation queue (German -> Persian, OpenAI-compatible API)
       |
       +--> Sync: detect removed jobs -> mark Expired
                      |
                      v
              Expired-job SEO policy
        (Search Console clicks decide: 301 redirect or noindex)
```

## Features

**Import and sync**

- Fetches listings from the Bundesagentur job search API and enriches them with detail data.
- Maps source fields (location, working time, experience, and others) onto WP Job Board Pro fields and taxonomies.
- New listings are created as drafts so an editor reviews them before publishing.
- Sync detects listings that were removed at the source (the source page returns HTTP 410) and moves them to **Expired** instead of the trash, setting the expiry date to the day removal was detected and preserving the original posted date.
- Readable permalinks: the first meaningful words of the title plus the fetch date, with gender markers such as `(m/w/d)` stripped.

**Translation**

- A queue-based worker translates descriptions from German to Persian through an OpenAI-compatible API.
- Job titles are translated separately and composed into a consistent display format. The pure job title is kept in its own meta field and used for structured data.
- Original texts are preserved in post meta. Re-fetching never overwrites a translation.

**Front end**

- Adds _Country_ and _Languages_ fields to the job overview. Languages and proficiency levels (CEFR levels or descriptive wording) are extracted from the German text with rule-based parsing.
- Renders reusable Elementor templates (calls to action) below the job description for active jobs only.
- Expired jobs stay readable, with a watermark and a link to active jobs.

**SEO**

- Corrects the `JobPosting` JSON-LD produced by WP Job Board Pro: empty salary removed, ISO currency codes, structured location, stable identifier, real employer name, and a title that contains only the job title.
- Expired jobs are removed from the sitemap immediately and keep `JobPosting` markup with `validThrough` set to the expiry date.
- A daily job applies a policy 30 days after expiry. It reads each listing's clicks from Google Search Console (Service Account) for the period from publication to expiry. Listings with at least 10 clicks get a 301 redirect to the job list; the rest get `noindex, nofollow`.

## Requirements

- WordPress with **WP Job Board Pro** (commercial, not included).
- An OpenAI-compatible API key for translation.
- Optional: Elementor (CTA templates), Rank Math (sitemap and robots integration), LiteSpeed Cache (page cache purging).
- Optional: a Google Cloud Service Account with Search Console access, and the PHP `openssl` extension, for the expired-job policy.

## Configuration

Search Console access, in `wp-config.php`:

```php
define( 'JJC_GSC_KEY_PATH', '/path/outside/web-root/service-account.json' );
define( 'JJC_GSC_SITE_URL', 'https://example.com/' ); // optional
```

Translation uses the plugin options `jjc_openai_api_key` and `jjc_openai_model`.

Filters allow customization without editing the plugin, for example `jjc_job_cta_templates`, `jjc_country_names`, `jjc_language_definitions`, `jjc_gsc_page_url`, `jjc_expired_redirect_url`, and `jjc_translated_title`.

## Testing

All verification so far was manual. There are no automated tests.

**Verified on the production site (jahanjob.com):**

- Import of listings, sync that moves removed listings to Expired, and preserved posted dates.
- Translation of descriptions and titles, and a re-fetch that keeps the Persian title.
- The Country and Languages fields, the Elementor call-to-action blocks, and the expired-job page.
- Sitemap exclusion and page cache purging when a job expires.
- `JobPosting` markup validated with Google's Rich Results Test.
- Search Console authentication, the permission check, and a click count that matched the Search Console report.
- The 301 redirect and `X-Robots-Tag` behavior, using simulated click counts.

**Not verified:**

- Behavior with real, indexed traffic. Indexing is currently disabled in production (jobs are `noindex`), so the click-based decision (redirect or `noindex`) has only been exercised with simulated click counts, and Google has not yet indexed the `JobPosting` markup.
- A real daily WP-Cron run and the full 30-day delay.
- Automated tests and static analysis (the code has not been linted on a server).

## License

Copyright (c) 2026 [Moein Tabatabaei]. All rights reserved.

This is proprietary software. The source code is private; no license is granted to use, copy, modify, or distribute it without the author's written permission.
