<!doctype html>
<html lang="<?= config('language_code') ?>">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#4F46E5">
    <meta name="google" content="notranslate">

    <?php $public_page_title = sprintf(lang('page_title_meet_person'), 'Alexandre Batistella'); ?>
    <meta property="og:title" content="<?= e($public_page_title) ?>"/>

    <?php slot('meta'); ?>

    <title><?= e($public_page_title) ?></title>

    <link rel="icon" type="image/svg+xml" href="<?= asset_url('assets/img/favicon.svg') ?>">
    <link rel="icon" type="image/x-icon" href="<?= asset_url('assets/img/favicon.ico') ?>">
    <link rel="apple-touch-icon" href="<?= asset_url('assets/img/apple-touch-icon.png') ?>">

    <link rel="stylesheet" type="text/css"
          href="<?= asset_url('assets/css/themes/' . html_escape(setting('theme', 'default')) . '.css') ?>">
    <link rel="stylesheet" type="text/css" href="<?= asset_url('assets/css/general.css') ?>">

    <?php component('company_color_style', ['company_color' => vars('company_color')]); ?>

    <link rel="stylesheet" type="text/css" href="<?= asset_url('assets/css/public.css') ?>">

    <?php slot('styles'); ?>
</head>
<body class="ea-public">
<div id="main" class="ea-public-shell">
    <div class="ea-public-stage">
        <div id="message-frame" class="frame-container">

            <?php slot('content'); ?>

            <?php if (vars('legal_notice_url') || vars('imprint_url')): ?>
            <div class="mt-2">
                <small>
                    <?php if (vars('legal_notice_url')): ?>
                        <a href="<?= e(vars('legal_notice_url')) ?>" target="_blank"><?= lang('legal_notice') ?></a>
                    <?php endif; ?>

                    <?php if (vars('imprint_url')): ?>
                        <?php if (vars('legal_notice_url')): ?>
                            <span class="mx-1">|</span>
                        <?php endif; ?>
                        <a href="<?= e(vars('imprint_url')) ?>" target="_blank"><?= lang('imprint') ?></a>
                    <?php endif; ?>
                </small>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<script src="<?= asset_url('assets/vendor/jquery/jquery.min.js') ?>"></script>
<script src="<?= asset_url('assets/vendor/@popperjs-core/popper.min.js') ?>"></script>
<script src="<?= asset_url('assets/vendor/bootstrap/bootstrap.min.js') ?>"></script>
<script src="<?= asset_url('assets/vendor/moment/moment.min.js') ?>"></script>
<script src="<?= asset_url('assets/vendor/moment-timezone/moment-timezone-with-data.min.js') ?>"></script>
<script src="<?= asset_url('assets/vendor/@fortawesome-fontawesome-free/fontawesome.min.js') ?>"></script>
<script src="<?= asset_url('assets/vendor/@fortawesome-fontawesome-free/solid.min.js') ?>"></script>
<script src="<?= asset_url('assets/vendor/@fortawesome-fontawesome-free/brands.min.js') ?>"></script>
<script src="<?= asset_url('assets/vendor/bootstrap/bootstrap.min.js') ?>"></script>

<script src="<?= asset_url('assets/js/app.js') ?>"></script>
<script src="<?= asset_url('assets/js/utils/date.js') ?>"></script>
<script src="<?= asset_url('assets/js/utils/file.js') ?>"></script>
<script src="<?= asset_url('assets/js/utils/http.js') ?>"></script>
<script src="<?= asset_url('assets/js/utils/lang.js') ?>"></script>
<script src="<?= asset_url('assets/js/utils/message.js') ?>"></script>
<script src="<?= asset_url('assets/js/utils/string.js') ?>"></script>
<script src="<?= asset_url('assets/js/utils/url.js') ?>"></script>
<script src="<?= asset_url('assets/js/utils/validation.js') ?>"></script>
<script src="<?= asset_url('assets/js/layouts/message_layout.js') ?>"></script>
<script src="<?= asset_url('assets/js/http/localization_http_client.js') ?>"></script>

<?php component('js_vars_script'); ?>
<?php component('js_lang_script'); ?>

<?php slot('scripts'); ?>

</body>
</html>
