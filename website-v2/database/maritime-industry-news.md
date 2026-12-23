# Maritime Industry News

Open [Maritime Industry News](http://localhost/ymrmarine/website-v2/maritime-industry-news.php) from **News & Insights → Maritime Industry News**. Until migration 006 is applied, the loopback URL displays a dated preview of real publisher coverage. Public requests use the CMS database. They never fetch an external feed during a page load.

## Enable local collection

1. Back up the local `ymr_marine` database. In phpMyAdmin, select that database and import [migration 006](migrations/006_maritime_industry_news.sql). The migration does not select a database or change any existing tables.
2. From the repository root, load [the starter registry](../config/industry-news-sources.json) and run the worker.

   ```powershell
   & 'C:\xampp\php\php.exe' website-v2/database/industry_news_worker.php registry
   & 'C:\xampp\php\php.exe' website-v2/database/industry_news_worker.php run 8
   ```

   The import skips existing registry slugs. A worker run checks up to eight due feeds by default and at most one configured feed per host. Run again to reach other due feeds on the same host.
3. In Windows Task Scheduler, configure a task to repeat every 10 minutes. Set the program to `C:\xampp\php\php.exe`, arguments to `website-v2/database/industry_news_worker.php run 8` and **Start in** to `C:\xampp\htdocs\ymrmarine`. Select **Do not start a new instance** if one is running. The worker also uses a database lock. Exit code 2 indicates at least one feed check failed or was rate limited. Individual results are in **Sources & health**. No task is installed by the repository.
4. Sign in to the [CMS](http://localhost/ymrmarine/website-v2/admin/industry-news.php). Admins and Super Admins can review stories, enter original summaries, change category or region, adjust importance, feature or hide articles, and queue updates. Super Admins manage transport settings and reuse permissions. A queued request gets priority on the next worker tick after its polling or retry window. Pausing a source removes its articles from the public display.

## Sources and permissions

The registry includes active sources and candidates across maritime trade press, freight and business, port operators, fuel coverage, government, classification, P&I, decarbonisation, carriers and trade associations. Candidates stay offline until access and reuse rights are confirmed. Source records include publisher documentation, terms and an editorial permission note.

- Choose **Headlines and links** unless the publisher permits additional reuse. The engine never requests article pages or imports full article bodies. Licensed text excerpts are limited to 300 characters. Published images require separate permission under the media policy and must come from the publisher’s domain, including its subdomains. The dashboard labels local fallback photography as illustrative.
- XML accepts RSS or Atom. JSON Feed uses the standard item fields. Mapped JSON APIs accept simple dot paths. For example, `{"items":"results","title":"title","url":"link","date":"public_timestamp","summary":"description"}`. Optional keys are `id`, `publisher`, `image` and `image_alt`. Relative article links are resolved against the official endpoint. Items need a dated publisher record, publisher-domain link and headline. Sources that provide an update timestamp display it as **Updated**. Required topic terms and excluded headline terms can narrow a broad feed.
- The worker fetches public HTTPS endpoints over IPv4, validates redirects and response size, sends conditional requests when available and backs off on errors or rate limits. It does not bypass access controls. Some commercial publications need a licensed adapter or subscription before activation. Keep credentials out of feed URLs and the registry.
- **Health** includes last checked, last successful fetch, newest item, pending refresh, HTTP errors and backoff. Successful checks become outdated when their newest publisher date exceeds the configured threshold. A missing or repeatedly failing feed is marked broken. All times in the fetch log are UTC.

## Ranking and grouping

The public page shows published coverage from active sources over a rolling 90-day window. Importance combines headline impact signals, publisher priority, manual adjustment and a bounded freshness penalty. The **Latest** sort is available for readers who want date order. Editorial features take priority and automatic features favour different publishers.

Canonical URL and per-source item IDs prevent exact duplicates. Headlines with enough shared distinctive terms and overlapping publication windows can share a story group, including across publishers. The public query selects one representative per group. The CMS retains the underlying articles and shows them as overlapping coverage. Category and geographic assignments use headline and permitted excerpt signals, with CMS overrides for exceptions.

The existing CMS connector and this worker are local XAMPP only. Connecting a cloud CMS and scheduling production collection are separate deployment work.
