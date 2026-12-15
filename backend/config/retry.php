<?php

return [
    'attempts' => env('RETRY_ATTEMPTS', 4),
    'delays' => explode(',', env('RETRY_DELAYS', '10,60,300')),
];
