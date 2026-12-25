# Regulatory Intelligence

Open [Regulatory Intelligence](http://localhost/ymrmarine/website-v2/regulatory-intelligence.php) or use **News & Insights → Regulatory Intelligence**. Requests from loopback can use the reviewed JSON dataset when the database or its new tables are unavailable. Other requests show an unavailable state if the database cannot serve the dashboard.

## Enable MySQL and editing on XAMPP

1. Back up the local `ymr_marine` database.
2. In phpMyAdmin, select `ymr_marine` and import [migration 005](migrations/005_regulatory_intelligence.sql). It creates two tables and leaves the existing article-based `cms_regulatory_events` table in place.
3. Run the optional starter import from the repository root.

   ```powershell
   & 'C:\xampp\php\php.exe' website-v2/database/seed_regulatory_intelligence.php
   ```

   This CLI command imports the same reviewed JSON records used by the preview as published records. It skips existing regulation slugs and their events to preserve CMS edits. Database tables take precedence as soon as both are available, including when empty.
4. Sign in as an Admin or Super Admin. In [Regulatory Management](http://localhost/ymrmarine/website-v2/admin/regulatory.php), add or edit a regulation and set its publication status. Use **Calendar events** within that regulation to manage event dates and publication. A public event requires both records to be published. Use **Archived** to remove an entry from the public dashboard.

The calendar expands annual dates on their original month and day from the first occurrence forward. The dashboard counts reporting and compliance deadlines over the next 90 days and lists the next four in the coming year. The in-force count includes entries with the legal status In Force or Amended. Legal status is set by the editor and carries no automatic date-based transition.

## Future daily source ingestion

Keep source adapters in a CLI job. Start with an allowlist of official publication endpoints and store the external item identifier, retrieval time and revision or content hash with each ingestion result. Match candidates to the stable regulation slug and linked milestone keys. Use a separate staging table for proposed revisions so repeated runs can update the same candidate, record failures and respect rate limits. New material should enter as drafts and changes to published records should wait for editorial review of applicability, dates and citations. The tracker and calendar will show approved data through their shared repository. No scheduler or fetcher is enabled by this implementation.
