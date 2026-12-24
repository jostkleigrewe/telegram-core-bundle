<?php

declare(strict_types=1);

use Symfony\Component\ErrorHandler\DebugClassLoader;
use Symfony\Component\ErrorHandler\ErrorHandler;

require \dirname(__DIR__).'/vendor/autoload.php';

// DE: Meldet auch veraltete Basisklassen und fehlende Rückgabetypen beim Laden der Bundle-Klassen.
// EN: Also reports deprecated base classes and missing return types when bundle classes are loaded.
DebugClassLoader::enable();

// DE: Vorab gesetzt, damit FrameworkBundle keinen eigenen Handler hinterlässt (PHPUnit meldet das als "risky").
// EN: Set up front so FrameworkBundle leaves no handler of its own behind (PHPUnit reports that as "risky").
set_exception_handler([new ErrorHandler(), 'handleException']);
