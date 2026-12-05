# Changelog

All notable changes to JahanJob Connect are documented here. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

The project had no version control before 0.4.0, so release dates were not recorded and earlier entries were reconstructed from the author's notes.

## [0.4.0]

### Added

- **Call-to-action blocks.** Two Elementor templates are rendered one after the other directly below the job description, only for active jobs imported by this plugin. The block widens to the full content width when the sidebar is shorter than the job content, so it never overlaps sidebar widgets. Template IDs are configurable through the `jjc_job_cta_templates` filter. (`includes/frontend/class-job-ctas.php`)
- **Expired-job SEO.**
  - Expired jobs are removed from the sitemap immediately.
  - The sitemap cache and the page cache are purged when a job expires.
  - Expired jobs keep their `JobPosting` markup, with `validThrough` set to the expiry date.
  (`includes/seo/class-expired-seo.php`)
- **Google Search Console client.** Service Account authentication (signed JWT), token caching, per-page click counts, and a permission check. (`includes/seo/class-gsc-client.php`)
- **30-day expired-job policy.** A daily job evaluates jobs 30 days after their expiry date using Search Console clicks from publication to expiry: 10 or more clicks gets a 301 redirect to the job list, fewer gets `noindex, nofollow`. The decision is stored in post meta and the page cache is purged when it is applied. Users who can edit the job are not redirected. (`includes/seo/class-expired-policy.php`)
- **Title translation.** Job titles are translated into Persian with a separate request and composed into a display title (`استخدام [job title] در شرکت [employer] در [city]`). The original title and the pure Persian title are kept in post meta. Temporary admin tools translate or recompose titles for jobs imported earlier. (`includes/translation/class-title-translator.php`)

### Changed

- The translation worker translates the title after a description is translated. A title failure never discards the description translation.
- The importer no longer overwrites the title on update, so a re-fetch keeps the Persian title.
- `JobPosting` `title` now contains only the pure job title, without employer or city.
- The loader registers the new classes and the deactivator clears the daily job.

### Fixed

- Date handling no longer depends on `wp_date()`, which a Persian-calendar plugin converts to Jalali dates. Dates are built with `DateTime` and the site time zone.
- Applying a policy decision purges the page cache by URL, because purging by post ID ignores posts with the `expired` status.

### Configuration

- `JJC_GSC_KEY_PATH` (required for the policy) and `JJC_GSC_SITE_URL` (optional) in `wp-config.php`.
- Temporary testing constants: `JJC_EXPIRED_POLICY_DEBUG`, `JJC_EXPIRED_DELAY_DAYS`, `JJC_GSC_TEST_CLICKS`, `JJC_TITLE_BACKFILL`. These must not remain enabled in production.

### Post meta added

`_jjc_seo_state`, `_jjc_gsc_clicks`, `_jjc_seo_decided_at`, `_jjc_title_original`, `_jjc_title_fa`, `_jjc_title_status`.

### Known limitations

- The click-based decision has not been exercised with real indexed traffic, because indexing is disabled in production.
- A real daily run and the full 30-day delay have not been observed.
- The `rank_math/frontend/robots` filter could not be verified separately, because the site-wide `noindex` masks it. The `X-Robots-Tag` header was verified.
- Cities that contain parentheses (for example `Nienburg (Weser)`) may render slightly out of order inside Persian text.
- Jobs imported before 0.3.0 have no employer name, so their composed title omits the employer.

## [0.3.0]

### Added

- **`JobPosting` structured data corrections** for jobs imported by this plugin, applied through a filter on the WP Job Board Pro output. (`includes/seo/class-structured-data.php`)
  - An empty `baseSalary` is removed, and a present one uses the ISO currency code `EUR`.
  - `jobLocation` is a structured `PostalAddress` built from the stored address.
  - `identifier` uses the stable source ID.
  - `description` keeps basic HTML structure.
  - `hiringOrganization.name` uses the real employer name, with `https` for `sameAs` and `url` and the original logo kept.
- **Country and Languages fields** in the job overview, added through a theme hook. Languages and proficiency levels (CEFR or descriptive wording) are extracted from the German text with rule-based parsing and cached in post meta. The country list is extensible through filters. (`includes/frontend/class-job-fields.php`)

### Changed

- The employer name from the source API is now stored in `_jjc_company`.

### Post meta added

`_jjc_company`, `_jjc_languages`, `_jjc_languages_ver`.

### Notes

- Employment type for structured data is configured once on each job type in the admin, not per job.

## [0.2.0]

### Changed

- Jobs removed at the source now move to **Expired** instead of the trash. The expiry date is set to the day removal was detected, and the status is switched directly so the job does not stay active until the next day. (`includes/services/class-sync-service.php`, `includes/services/class-cleanup-service.php`)
- Job permalinks use the first meaningful words of the title plus the fetch date, with gender markers such as `(m/w/d)` stripped. The slug is not changed on update. (`includes/importer/class-post-builder.php`, `includes/importer/class-importer.php`)

### Fixed

- Expiring a draft no longer overwrites its original posted date.

### Added

- Meta `_jjc_removed_at` records the day removal was detected.

### Theme-side change (not part of this repository)

- The single job template of the theme shows the full job for expired listings, with a translucent watermark, a link to active jobs, and disabled Apply and Save buttons, instead of a generic error message.

## [0.1.0]

Initial version, reconstructed from the author's description.

- Fetches job postings from the Bundesagentur für Arbeit API.
- Imports them into WP Job Board Pro and maps source fields such as seniority and experience onto the plugin's fields.
- Sync that detects jobs removed at the source and moved them to the trash.
- A translation worker that translates job descriptions from German to Persian through an AI API.
