<?php

// Set title (used for <title>, og:title and twitter:title)
if($page->isHomePage()) {
	// Set in the Panel: Site > Site options > Default SEO title
	$title = $site->seoTitle()->or($site->title())->value();
} else {
	// CV pages can override their page title with a meta title
	$title = $page->meta_title()->or($page->title())->value() . ' — Sincere Studio';
}
$title = esc($title);

// Set description
$descr = $site->description()->html();
if($page->meta_description()->isNotEmpty()) {
	$descr = $page->meta_description()->html();
} else if($page->description()->isNotEmpty()) {
	$descr = $page->description()->excerpt(120);
} else if($page->text()->isNotEmpty()) {
	$descr = $page->text()->excerpt(120);
} else if($page->intro()->isNotEmpty()) {
	$descr = $page->intro()->excerpt(120);
}

// Set image
$image_url = r($site->meta_image()->isNotEmpty(), $site->meta_image()->toFile()->url());
if($page->featuredimage()->isNotEmpty()) {
	$image_url = $page->featuredimage()->toFile()->url();
} else if($page->cover_image()->isNotEmpty()) {
	$image_url = $page->cover_image()->toFile()->url();
}
?>

<title><?= $title ?></title>

<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">

<meta name="description" content="<?= $descr ?>">
<meta name="keywords" content="<?= $site->keywords()->html() ?>">
<meta name="author" content="<?= $site->author()->html() ?>" />

<!-- Performance/SEO -->
<link rel="canonical" href="<?= $page->url() ?>">
<?php if (param('tag')): ?>
<meta name="robots" content="noindex, follow">
<?php elseif ($page->noindex()->toBool()): ?>
<meta name="robots" content="noindex">
<?php endif ?>
<meta name="referrer" content="no-referrer-when-downgrade">

<!-- Social share parameters -->
<meta property="og:image" content="<?= $image_url ?>" />
<meta property="og:image:alt" content="<?= $descr ?>">
<meta property="og:title" content="<?= $title ?>" />
<meta property="og:site_name" content="<?= $site->title() ?>" />
<meta property="og:description" content="<?= $descr ?>" />
<meta property="og:url" content="<?= $page->url() ?>">
<meta property="og:type" content="website">


<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:site" content="@ldanielswakman">
<meta name="twitter:title" content="<?= $title ?>">
<meta name="twitter:description" content="<?= $descr ?>">
<meta name="twitter:image" content="<?= $image_url ?>">

<!-- Pinterest Verify Meta Tag -->
<meta name="p:domain_verify" content="95b773d9940de5e8c8768dbbfaf2ac7f"/>
