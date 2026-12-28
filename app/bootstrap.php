<?php

declare(strict_types=1);

// Loaded first by public/index.php, every script in bin/ and the tests.

use App\Core\Clock;
use App\Core\Env;

require_once dirname(__DIR__) . '/vendor/autoload.php';

// XAMPP sets PHP to Berlin time, which would make every deadline wrong.
date_default_timezone_set(Clock::TIME_ZONE);

// Every error goes to one file. Without the second line, the log could show parts of passwords.
ini_set('log_errors', '1');
ini_set('zend.exception_ignore_args', '1');
ini_set('error_log', dirname(__DIR__) . '/storage/logs/app.log');

Env::load(dirname(__DIR__) . '/config/.env');
Clock::fix(Env::get('APP_FIXED_NOW') ?: null);
