<?php
$public_page_title = sprintf(lang('page_title_meet_person'), 'Alexandre Batistella');
$preview_description = lang('booking_preview_description');
$preview_image = booking_preview_image();
$preview_url = preview_https_url(current_url());
?>
<meta name="description" content="<?= e($preview_description) ?>"/>
<meta property="og:title" content="<?= e($public_page_title) ?>"/>
<meta property="og:description" content="<?= e($preview_description) ?>"/>
<meta property="og:url" content="<?= e($preview_url) ?>"/>
<meta property="og:type" content="website"/>
<meta property="og:image" content="<?= e($preview_image['url']) ?>"/>
<meta property="og:image:alt" content="<?= e($preview_image['alt']) ?>"/>
<meta name="twitter:card" content="summary"/>
<meta name="twitter:title" content="<?= e($public_page_title) ?>"/>
<meta name="twitter:description" content="<?= e($preview_description) ?>"/>
<meta name="twitter:image" content="<?= e($preview_image['url']) ?>"/>
<meta name="twitter:image:alt" content="<?= e($preview_image['alt']) ?>"/>
