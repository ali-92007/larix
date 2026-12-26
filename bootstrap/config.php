<?php

// Backward-compatible access to the configuration repository managed by Application.
$app = $GLOBALS['larix'] ?? null;

if (!$app instanceof \\Larix\\Foundation\\Application) {
    throw new RuntimeException('The Larix application has not been bootstrapped.');
}

return $app->make('config');
