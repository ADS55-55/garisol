<?php

return [

    'company' => [
        'name' => env('GARRISOL_COMPANY_NAME', 'Garrisol'),
        'legal_name' => env('GARRISOL_LEGAL_NAME', 'Garrisol Specialty Chemicals'),
        'state_code' => env('GARRISOL_STATE_CODE', '33'),
        'state_name' => env('GARRISOL_STATE_NAME', 'Tamil Nadu'),
        'gstin' => env('GARRISOL_GSTIN', ''),
        'address' => env('GARRISOL_ADDRESS', 'Coimbatore, Tamil Nadu'),
    ],

    'fy_label' => env('GARRISOL_FY_LABEL', '26-27'),

    'approval' => [
        'mode' => env('GARRISOL_APPROVAL_MODE', '2STEP'),
        'escalation_hours' => (int) env('GARRISOL_APPROVAL_ESCALATION_HOURS', 24),
        'auto_approve_clean' => (bool) env('GARRISOL_AUTO_APPROVE_CLEAN', true),
    ],

    /*
    | Hazard class pairs that must not share a storage location.
    | Key = product hazard; value = forbidden location hazards.
    */
    'hazard_incompatibilities' => [
        'OXIDIZER' => ['FLAMMABLE', 'TOXIC'],
        'FLAMMABLE' => ['OXIDIZER'],
        'TOXIC' => ['OXIDIZER', 'FOOD'], // FOOD unused but reserved
        'CORROSIVE' => [],
        'NONE' => [],
    ],

    'adjustment' => [
        'variance_pct_threshold' => 5,
        'variance_value_threshold' => 10000,
    ],

];
