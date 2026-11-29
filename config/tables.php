<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Flat-File JSON Storage Path
    |--------------------------------------------------------------------------
    |
    | Restaurant table records are stored in a JSON file on disk so no
    | SQL/NoSQL database server or SQLite database file is required.
    |
    */
    'storage_path' => env('TABLES_STORAGE_PATH', storage_path('app/tables.json')),
    'bills_storage_path' => env('BILLS_STORAGE_PATH', storage_path('app/bills.json')),
    'currency_symbol' => env('APP_CURRENCY', '₹'),
];
