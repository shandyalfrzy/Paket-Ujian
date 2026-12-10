<?php

return [
    'python_binary' => env('OMR_PYTHON_BINARY'),
    'pdftoppm_binary' => env('OMR_PDFTOPPM_BINARY'),
    'pdfinfo_binary' => env('OMR_PDFINFO_BINARY'),
    'script_path' => base_path('scripts/omr/baca_lembar.py'),
    'config_path' => base_path('scripts/omr/omr_config.json'),
    'timeout' => (int) env('OMR_TIMEOUT', 120),
    'dpi' => (int) env('OMR_PDF_DPI', 200),
    'max_file_size_kb' => (int) env('OMR_MAX_FILE_SIZE_KB', 20480),
    'max_pages' => (int) env('OMR_MAX_PAGES', 60),
];
