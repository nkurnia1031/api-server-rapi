<?php
/**
 * ============================================================================
 * Application Routes Configuration
 * ============================================================================
 * 
 * This file defines all application routes and their access permissions.
 * Each route maps a URL endpoint to a controller method with access control.
 * 
 * Route Structure:
 * - 'class'  : Controller class namespace
 * - '@'      : Method to execute
 * - 'akses'  : Array of roles/IDs allowed, or null for public access
 * 
 * Access Levels:
 * - null        : Public access (no authentication required)
 * - [1]         : Admin only (role ID 1)
 * - ['Admin', 'Atasan', ...] : Multiple roles allowed
 * 
 * @package    KinerjaKNN
 * @version    2.0.0
 */

$route = [

    /*
    |--------------------------------------------------------------------------
    | Public Routes
    |--------------------------------------------------------------------------
    */
    
    'Login' => [
        'class' => "app\Master",
        '@' => 'Login',
        'akses' => null,
    ],
    'ProsesLogin' => [
        'class' => "app\Master",
        '@' => 'ProsesLogin',
        'akses' => null,
    ],
    'register' => [
        'class' => "app\Controller\RegistrationController",
        '@' => 'index',
        'akses' => null,
    ],
    'Register' => [
        'class' => "app\Controller\RegistrationController",
        '@' => 'index',
        'akses' => null,
    ],
    'register-CRUD' => [
        'class' => "app\Controller\RegistrationController",
        '@' => 'CRUD',
        'akses' => null,
    ],
    'register/check-email' => [
        'class' => "app\Controller\RegistrationController",
        '@' => 'checkEmail',
        'akses' => null,
    ],
    'register/check-username' => [
        'class' => "app\Controller\RegistrationController",
        '@' => 'checkUsername',
        'akses' => null,
    ],
    'Logout' => [
        'class' => "app\Master",
        '@' => 'Logout',
        'akses' => null,
    ],
    'Daftar' => [
        'class' => "app\Master",
        '@' => 'Daftar',
        'akses' => null,
    ],
    'ResetPass' => [
        'class' => "app\Master",
        '@' => 'ResetPass',
        'akses' => null,
    ],
    'TokenReset' => [
        'class' => "app\Master",
        '@' => 'TokenReset',
        'akses' => null,
    ],
    'BerhasilDaftar' => [
        'class' => "app\Master",
        '@' => 'BerhasilDaftar',
        'akses' => null
    ],
    'Layout' => [
        'class' => "app\Master",
        '@' => 'Layout',
        'akses' => null,
    ],
    'Dashboard' => [
        'class' => "app\Master",
        '@' => 'Dashboard',
        'akses' => [],
    ],
    'SearchBank' => [
        'class' => "app\Master",
        '@' => 'SearchBank',
        'akses' => null,
    ],
    'Scan' => [
        'class' => "app\Master",
        '@' => 'Scan',
        'akses' => null,
    ],

  
   

  
    /*
    |--------------------------------------------------------------------------
    | Upload & Import
    |--------------------------------------------------------------------------
    */
    
    'Upload-data' => [
        'class' => "app\Upload",
        '@' => 'Index',
        'akses' => ['Admin', 'Sekretaris']
    ],
    'Proses-Upload' => [
        'class' => "app\Upload",
        '@' => 'ProsesUpload',
        'akses' => ['Admin', 'Sekretaris']
    ],
    'Cetak-QR' => [
        'class' => "app\ElmotionController",
        '@' => 'CetakQR',
        'akses' => null
    ],
    'Import-Data' => [
        'class' => "app\ElmotionController",
        '@' => 'ImportData',
        'akses' => null
    ],

   
   
];

$loginRoute = $GLOBALS['loginApiUrl'] ?? 'ApiLogin';
$route[$loginRoute] = [
    'class' => "app\Master",
    '@' => 'ApiLogin',
    'akses' => null,
];

$apiEntityRoutes = [
    'TrackingUnits' => [
        'class' => "app\\Controller\\TrackingUnitsController",
        'akses' => ['admin', 'member'],
    ],
    'TrackingAssignments' => [
        'class' => "app\\Controller\\TrackingAssignmentsController",
        'akses' => ['admin', 'member'],
    ],
    'ActivityLogs' => [
        'class' => "app\Controller\ActivityLogsController",
        'akses' => ['admin', 'member'],
    ],
    'CustomMarkerTypes' => [
        'class' => "app\Controller\CustomMarkerTypesController",
        'akses' => ['admin', 'member'],
    ],
    'CustomMarkers' => [
        'class' => "app\Controller\CustomMarkersController",
        'akses' => ['admin', 'member'],
    ],
    'EvacuationPoints' => [
        'class' => "app\Controller\EvacuationPointsController",
        'akses' => ['admin', 'member'],
    ],
    'Incidents' => [
        'class' => "app\Controller\IncidentsController",
        'akses' => ['admin', 'member'],
    ],
    'Logs' => [
        'class' => "app\Controller\LogController",
        'akses' => ['admin'],
    ],
    'NeedDistributionHistory' => [
        'class' => "app\Controller\NeedDistributionHistoryController",
        'akses' => ['admin', 'member'],
    ],
    'Needs' => [
        'class' => "app\Controller\NeedsController",
        'akses' => ['admin', 'member'],
    ],
    'Photos' => [
        'class' => "app\Controller\PhotosController",
        'akses' => ['admin', 'member'],
    ],
    'Shelters' => [
        'class' => "app\Controller\SheltersController",
        'akses' => ['admin', 'member'],
    ],
    'Users' => [
        'class' => "app\Controller\UsersController",
        'akses' => ['admin'],
    ],
    'Victims' => [
        'class' => "app\Controller\VictimsController",
        'akses' => ['admin', 'member'],
    ],
];

$route['IncidentReports-CRUD'] = [
    'class' => 'app\\Controller\\IncidentReportsController',
    '@' => 'Submit',
    'akses' => ['admin', 'member'],
    'viewerReadOnly' => false,
];

$route['MapMarkersTrash-Api'] = [
    'class' => 'app\\Controller\\MapMarkersTrashController',
    '@' => 'IndexApi',
    'akses' => ['admin'],
    'viewerReadOnly' => true,
];

$route['MapMarkersTrash-CRUD'] = [
    'class' => 'app\\Controller\\MapMarkersTrashController',
    '@' => 'CRUD',
    'akses' => ['admin'],
    'viewerReadOnly' => false,
];

$route['IncidentMedia-Api'] = [
    'class' => 'app\\Controller\\IncidentMediaController',
    '@' => 'Stream',
    'akses' => ['admin', 'member', 'viewer'],
    'viewerReadOnly' => true,
];

$route['IncidentMedia-CRUD'] = [
    'class' => 'app\\Controller\\IncidentMediaController',
    '@' => 'Upload',
    'akses' => ['admin', 'member'],
    'viewerReadOnly' => false,
];

$route['IncidentStatus-Api'] = [
    'class' => 'app\\Controller\\IncidentStatusController',
    '@' => 'Update',
    'akses' => ['admin', 'member'],
    'viewerReadOnly' => false,
];

$route['TrackingPositions-Api'] = [
    'class' => 'app\\Controller\\TrackingPositionController',
    '@' => 'IndexApi',
    'akses' => ['admin', 'member', 'viewer'],
    'viewerReadOnly' => true,
];

$route['TrackingPosition-CRUD'] = [
    'class' => 'app\\Controller\\TrackingPositionController',
    '@' => 'CRUD',
    'akses' => ['admin', 'member'],
    'viewerReadOnly' => false,
];

$route['TrackingSessions-CRUD'] = [
    'class' => 'app\\Controller\\TrackingSessionController',
    '@' => 'CRUD',
    'akses' => ['admin', 'member'],
    'viewerReadOnly' => false,
];

$route['TrackingNearest-Api'] = [
    'class' => 'app\\Controller\\TrackingNearestController',
    '@' => 'IndexApi',
    'akses' => ['admin', 'member', 'viewer'],
    'viewerReadOnly' => true,
];

$route['TrackingLive-Api'] = [
    'class' => 'app\\Controller\\TrackingLiveController',
    '@' => 'IndexApi',
    'akses' => ['admin', 'member', 'viewer'],
    'viewerReadOnly' => true,
];

$route['TrackingUnitStatus-CRUD'] = [
    'class' => 'app\\Controller\\TrackingUnitStatusController',
    '@' => 'CRUD',
    'akses' => ['admin', 'member'],
    'viewerReadOnly' => false,
];

$route['TrackingDispatches-Api'] = [
    'class' => 'app\\Controller\\TrackingDispatchController',
    '@' => 'IndexApi',
    'akses' => ['admin', 'member', 'viewer'],
    'viewerReadOnly' => true,
];

$route['TrackingDispatch-CRUD'] = [
    'class' => 'app\\Controller\\TrackingDispatchController',
    '@' => 'CRUD',
    'akses' => ['admin'],
    'viewerReadOnly' => false,
];

$route['TrackingSos-Api'] = [
    'class' => 'app\\Controller\\TrackingSosController',
    '@' => 'IndexApi',
    'akses' => ['admin', 'member', 'viewer'],
    'viewerReadOnly' => true,
];

$route['TrackingSos-CRUD'] = [
    'class' => 'app\\Controller\\TrackingSosController',
    '@' => 'CRUD',
    'akses' => ['admin', 'member'],
    'viewerReadOnly' => false,
];

$viewerReadableEntities = [
    'TrackingAssignments',
    'TrackingUnits',
    'ActivityLogs',
    'CustomMarkerTypes',
    'CustomMarkers',
    'EvacuationPoints',
    'Incidents',
    'NeedDistributionHistory',
    'Needs',
    'Photos',
    'Shelters',
    'Victims',
];

foreach ($apiEntityRoutes as $name => $config) {
    $apiAccess = $config['akses'];
    $viewerCanRead = in_array($name, $viewerReadableEntities, true);
    if ($viewerCanRead) {
        $apiAccess[] = 'viewer';
    }

    $route["{$name}-Api"] = [
        'class' => $config['class'],
        '@' => 'IndexApi',
        'akses' => array_values(array_unique($apiAccess)),
        'viewerReadOnly' => $viewerCanRead,
    ];

    $route["{$name}-CRUD"] = [
        'class' => $config['class'],
        '@' => 'CRUD',
        'akses' => $config['akses'],
        'viewerReadOnly' => false,
    ];
}

$route['Incidents-XLSX'] = [
    'class' => "app\\Controller\\IncidentsController",
    '@' => 'IndexApi',
    'akses' => ['admin', 'member'],
    'viewerReadOnly' => false,
];
