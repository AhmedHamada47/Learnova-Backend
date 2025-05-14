<?php

return [
    'enabled' => true,
    'binary'  => env('SNAPPY_PDF_BINARY', '/usr/local/bin/wkhtmltopdf'),
    'timeout' => false,
    'options' => [
        'enable-local-file-access' => true,
        'encoding' => 'UTF-8',
        'margin-top'    => 0,
        'margin-right'  => 0,
        'margin-bottom' => 0,
        'margin-left'   => 0,
    ],
    'env'     => [],
];
