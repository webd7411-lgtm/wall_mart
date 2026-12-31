<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Department KOT Printers
    |--------------------------------------------------------------------------
    | When enabled on Windows, KOT slips are sent directly to the printer
    | assigned to each product department (80mm ESC/POS). On other systems or
    | when no printer is assigned, the existing browser print view is used.
    */

    'enabled' => (bool) env('KOT_PRINTER_ENABLED', true),

    'scripts_path' => base_path('scripts'),

    'timeout' => (int) env('KOT_PRINTER_TIMEOUT', 15),

    // Printable character columns for an 80mm thermal printer (Font A).
    'width' => (int) env('KOT_PRINTER_WIDTH', 42),

    // Send ESC/POS cut command at the end of each ticket.
    'cut' => (bool) env('KOT_PRINTER_CUT', true),

    // SystemSetting key storing the fallback printer for unassigned departments.
    'default_printer_key' => 'kot_default_printer',
];
