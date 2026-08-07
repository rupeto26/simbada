<?php

return [
    'signing_key' => env('DOCUMENT_SIGNING_KEY') ?: env('APP_KEY'),
];
