-- Optional local demo seed. Import manually only after 001_cms_setup.sql.
-- Existing media paths and article slugs are preserved on repeat imports.
USE `ymr_marine`;
SET NAMES utf8mb4;
START TRANSACTION;

INSERT INTO cms_media (original_filename, stored_filename, file_path, mime_type, file_size, alt_text)
SELECT demo.original_filename, demo.stored_filename, demo.file_path, demo.mime_type, demo.file_size, demo.alt_text
FROM (
    SELECT 'ennore-steel-loading.jpg' AS original_filename, 'ennore-steel-loading.jpg' AS stored_filename, 'assets/images/operations/ennore-steel-loading.jpg' AS file_path, 'image/jpeg' AS mime_type, 167929 AS file_size, 'Illustrative container terminal and cargo operations' AS alt_text
    UNION ALL SELECT 'bunker-operations.jpg', 'bunker-operations.jpg', 'assets/images/operations/bunker-operations.jpg', 'image/jpeg', 124081, 'Illustrative marine vessel'
    UNION ALL SELECT 'vessel-inspection.jpg', 'vessel-inspection.jpg', 'assets/images/operations/vessel-inspection.jpg', 'image/jpeg', 183754, 'Illustrative vessel inspection equipment and personnel, not YMR staff'
    UNION ALL SELECT 'harbour.jpg', 'harbour.jpg', 'assets/newsroom/images/harbour.jpg', 'image/jpeg', 626334, 'Illustrative port and cargo handling scene'
    UNION ALL SELECT 'wake.jpg', 'wake.jpg', 'assets/newsroom/images/wake.jpg', 'image/jpeg', 391321, 'Illustrative maritime voyage'
    UNION ALL SELECT 'machinery.jpg', 'machinery.jpg', 'assets/newsroom/images/machinery.jpg', 'image/jpeg', 135711, 'Illustrative maritime machinery'
) AS demo
WHERE NOT EXISTS (
    SELECT 1 FROM cms_media AS existing WHERE existing.file_path = demo.file_path
);

-- Each illustrative story remains a draft and inherits disabled homepage visibility.
INSERT INTO cms_articles (category_id, title, slug, summary, content, featured_image_id, status)
SELECT category.id, demo.title, demo.slug, demo.summary, demo.content, media.id, 'draft'
FROM (
    SELECT 'Supporting Steel Cargo Operations at Ennore Port' AS title, 'behind-the-survey' AS slug, 'An illustrative look at how port captaincy can bring together cargo planning, loading coordination and on-site supervision.' AS summary, '[{"heading":"Before attendance","text":"In this illustrative Ennore scenario, the port captain reviews the planned loading sequence for steel coils with the vessel and terminal teams. The focus is on who coordinates each stage and how changes are recorded."},{"heading":"During attendance","text":"Depending on the instruction, the surveyor may observe cargo handling, document visible condition and reconcile available quantity information. The specific methods depend on the cargo, location and agreed scope."},{"heading":"After attendance","text":"Documented observations and supporting records form the basis of a report. This illustrative feature is a starting point for an approved YMR operational story, not a record of a completed assignment."}]' AS content, 'in-action' AS category_slug, 'assets/images/operations/ennore-steel-loading.jpg' AS image_path
    UNION ALL SELECT 'The Expertise Behind Every Bunker Survey', 'bunker-quantity-explained', 'How independent measurement and careful documentation support marine fuel quantity verification.', '[{"heading":"What the survey looks at","text":"The agreed scope may cover delivered fuel or fuel remaining on board. Applicable measurements and supporting records are reviewed in context."},{"heading":"Why the record matters","text":"A discrepancy is not automatically evidence of a confirmed loss. The findings, measurement basis and applicable limitations should be documented before commercial conclusions are drawn."}]', 'in-action', 'assets/images/operations/bunker-operations.jpg'
    UNION ALL SELECT 'Understanding Vessel Condition Before Acquisition', 'vessel-inspection-brief', 'A closer look at the role of technical inspections in assessing vessel condition before purchase.', '[{"heading":"Understanding the instruction","text":"A vessel inspection begins by agreeing the inspection scope and access arrangements. Depending on the instruction, observations may include accessible structure, machinery and supporting documents."},{"heading":"Recording findings","text":"An inspection report can distinguish observed condition from areas that could not be accessed or verified. Confirm the actual inspection scope and limitations before commissioning."}]', 'in-action', 'assets/images/operations/vessel-inspection.jpg'
    UNION ALL SELECT 'When a cargo tally does not add up', 'cargo-count-example', 'An illustrative quantity and condition scenario: 500 units loaded, 496 discharged. What can the survey help establish?', '[{"heading":"The scenario","text":"In this hypothetical example, a record lists 500 loaded units and 496 discharged units. Twelve of the discharged units have visible packaging damage."},{"heading":"The survey question","text":"The available tally records, identification details and observed condition must be reconciled. A four-unit difference requires investigation; it does not by itself prove cargo loss."},{"heading":"What the report can capture","text":"The report can record count discrepancies, observations and evidential limitations under the agreed instruction. This is an educational example, not an actual YMR claim or result."}]', 'case-studies', 'assets/newsroom/images/harbour.jpg'
    UNION ALL SELECT 'Connecting across the maritime industry', 'industry-connections', 'A sample format for showcasing conferences, industry meetings and professional partnerships.', '[{"heading":"Event story","text":"An approved event article could include the event name, date, venue, participants and relevant discussion themes. Add authorised photographs and any confirmed partnership details before publication."}]', 'events-partnerships', 'assets/newsroom/images/harbour.jpg'
    UNION ALL SELECT 'A new chapter in global coverage', 'coverage-milestone', 'A template for announcing confirmed additions to the YMR survey network and the locations they serve.', '[{"heading":"Milestone story","text":"When a network expansion is confirmed, an announcement can explain the new location, the surveys available and the applicable attendance arrangements. No expansion is claimed in this sample."}]', 'milestones', 'assets/newsroom/images/wake.jpg'
    UNION ALL SELECT 'A clearer way to explore survey fees', 'commercial-offerings-introduction', 'A preview of the new Commercial Offerings page, where fee and travel components are displayed separately.', '[{"heading":"Planning an attendance","text":"The proposed Commercial Offerings page allows visitors to choose a location and survey scope and review the listed survey fee and travel expense. Actual-cost travel remains subject to confirmation."},{"heading":"Next steps","text":"This sample announcement can be published only after the relevant page and commercial terms are approved."}]', 'whats-new', 'assets/newsroom/images/machinery.jpg'
) AS demo
JOIN cms_categories AS category ON category.slug = demo.category_slug
JOIN cms_media AS media ON media.file_path = demo.image_path
WHERE NOT EXISTS (
    SELECT 1 FROM cms_articles AS existing WHERE existing.slug = demo.slug
);

COMMIT;
