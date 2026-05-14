<?php
/**
 * DashboardController.php - Prepare data for dashboard home
 *
 * Checks TLS status for each sprint subdomain and builds
 * the card data array for the template.
 *
 * @package DBDashboard
 */

// Sprint database cards with live status
$sprint_cards = [
    [
        'db_short' => 'prod1',
        'label'    => 'Sprint 1',
        'icon'     => 'bi-1-circle-fill',
        'title'    => 'catatan_kehadiran_prod1',
        'desc'     => 'Auth, employee management, daily attendance.',
        'host'     => 'rpl1.iamsochronically.online',
        'status'   => checkStatus('rpl1.iamsochronically.online'),
    ],
    [
        'db_short' => 'prod2',
        'label'    => 'Sprint 2',
        'icon'     => 'bi-2-circle-fill',
        'title'    => 'catatan_kehadiran_prod2',
        'desc'     => 'Logbook, leave requests, Kades validation.',
        'host'     => 'rpl2.iamsochronically.online',
        'status'   => checkStatus('rpl2.iamsochronically.online'),
    ],
    [
        'db_short' => 'prod3',
        'label'    => 'Sprint 3',
        'icon'     => 'bi-3-circle-fill',
        'title'    => 'catatan_kehadiran_prod3',
        'desc'     => 'Monthly reports, advanced analytics.',
        'host'     => 'rpl3.iamsochronically.online',
        'status'   => checkStatus('rpl3.iamsochronically.online'),
    ],
];
