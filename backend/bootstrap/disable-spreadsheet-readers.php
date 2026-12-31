<?php

// Install once per process before application providers are loaded.
spl_autoload_register(static function (string $class): void {
    if (str_starts_with(strtolower($class), 'openspout\\reader\\')) {
        throw new LogicException('Spreadsheet imports are disabled pending a compatible security fix.');
    }
}, true, true);
