<?php

return [
    // Default QR code size (pixels)
    'size' => env('BACON_QR_SIZE', 300),

    // Error correction level: L, M, Q, H
    'error_correction' => env('BACON_QR_EC', 'H'),

    // Output format: 'png' or 'jpeg'
    'format' => env('BACON_QR_FORMAT', 'png'),
];
