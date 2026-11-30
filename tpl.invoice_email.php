<?php

/**
 * @var string $subject
 * @var string $body
 */

?>
<!doctype html>
<html lang="<?= INVOICER_LOCALE ?>">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1" />
<title><?= html($subject) ?></title>
</head>
<body style="font-family: sans-serif; line-height: 1.5">
<?= $body ?>
</body>
</html>
