<?php
// Temporary content adapter. Replace the published list with the CMS query later.
// Supply approved stories only; image is a public URL or website-relative path,
// and url is the corresponding published article URL. Date is optional (YYYY-MM-DD).
// Do not put confidential records or unapproved announcements here.
$publishedNews = [];
// Example format (not an actual published story):
// ['category' => 'Company news', 'title' => 'Approved headline',
//  'summary' => 'Approved summary', 'image' => 'uploads/news/unique.jpg',
//  'url' => 'news/article.php?slug=approved-headline', 'date' => '2026-12-16'],

$newsPreviews = [
    [ 'category' => 'YMR in action', 'title' => 'A closer look at bunker surveying.',
      'summary' => 'A future field story could take readers behind the measurements that support independent marine fuel quantity verification.',
      'image' => 'assets/images/bunkersurvey.jpg', 'url' => 'service.php?service=bunker-survey', 'date' => '' ],
    [ 'category' => 'From the field', 'title' => 'Inside a pre-purchase inspection.',
      'summary' => 'An opportunity to showcase how surveyors examine vessel condition and help buyers make informed decisions.',
      'image' => 'assets/images/prepurchase.jpg', 'url' => 'service.php?service=pre-purchase-inspection', 'date' => '' ],
    [ 'category' => 'Operations spotlight', 'title' => 'Cargo operations in focus.',
      'summary' => 'A future operational update could highlight independent cargo assessment during loading or discharge.',
      'image' => 'assets/images/cargosurvey.jpg', 'url' => 'service.php?service=cargo-survey', 'date' => '' ],
];
$isNewsPreview = empty($publishedNews);
$heroStories = array_slice($isNewsPreview ? $newsPreviews : $publishedNews, 0, 4);
