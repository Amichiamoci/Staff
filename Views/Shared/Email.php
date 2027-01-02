<?php

assert(isset($P) && is_string($P), 'var $P not valid');
assert(isset($title) && is_string($title), 'var $title not valid');
assert(isset($site_name) && is_string($site_name), 'var $site_name not valid');
assert(isset($site_url) && is_string($site_url), 'var $site_url not valid');
assert(isset($inlineBanner) && is_bool($inlineBanner));
assert(isset($content) && is_string($content), 'var $content not valid');

?>

<!DOCTYPE html>
<html lang="it">
    <head>
        <meta charset="UTF-8">
        <meta
            name="viewport"
            content="width=device-width, initial-scale=1.0"
        >
        <title>
            <?= htmlspecialchars(string: $title) ?>
        </title>
    </head>
    <body style="margin: 0; padding: 16px; background-color: #f5f6f7; color: #24292f; font: 16px/1.5 Arial, sans-serif;">
        <div style="max-width: 600px; margin: 0 auto; padding: 24px; background-color: #ffffff; border: 1px solid #dce0e4; border-radius: 8px;">
            <div style="margin-bottom: 24px; text-align: center;">
                <?php if ($inlineBanner) { ?>
                    <img
                        src="cid:staff-banner"
                        alt="<?= htmlspecialchars($site_name) ?>"
                        width="240"
                        style="max-width: 100%; height: auto;"
                    >
                <?php } else { ?>
                    <div style="max-width: 240px; margin: 0 auto;">
                        <?php readfile(dirname(__DIR__, 2) . '/Public/images/loghi/banner/amichiamoci-banner.svg'); ?>
                    </div>
                <?php } ?>
            </div>
            <div class="content">
                <?= $content ?>
            </div>
            <div style="margin-top: 24px; border-top: 1px solid #dce0e4; color: #525960; font-size: 13px;">
                <p>
                    Messaggio inviato automaticamente da
                    <a  href="<?= htmlspecialchars($site_url) ?>"
                        style="text-decoration: none;"
                        target="_blank"
                        title="Vai al sito"
                    >
                        <?= htmlspecialchars(string: $site_name) ?>
                    </a>
                </p>
                <p>
                    Si prega cortesemente di non rispondere a questa email
                </p>
                <?php if (isset($email_id)) { ?>
                    <img
                        src="https://<?= htmlspecialchars(DOMAIN) ?><?= $P ?>/email/heartbeat?id=<?= $email_id ?>"
                        alt=""
                        width="1"
                        height="1"
                        style="width: 1px; height: 1px;"
                        loading="eager"
                    >
                <?php } ?>
            </div>
        </div>
    </body>
</html>
