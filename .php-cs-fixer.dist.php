<?php

declare(strict_types=1);

// Nextcloud's coding standard, as its README sets it up (rule 13 of «Estándares de código»).
require_once './vendor/autoload.php';

use Nextcloud\CodingStandard\Config;

$config = new Config();
$config
	->getFinder()
	->ignoreVCSIgnored(true)
	->in(__DIR__);
return $config;
