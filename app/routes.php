<?php
// =====================================================================
// Route table: which URL + HTTP method runs which controller method.
// GET  = open a page.   POST = submit a form (changes data).
// =====================================================================
declare(strict_types=1);

use App\Controllers\AccessRuleController;
use App\Controllers\ApprovalController;
use App\Controllers\AuthController;
use App\Controllers\CalendarController;
use App\Controllers\DashboardController;
use App\Controllers\EquipmentController;
use App\Controllers\HandoverController;
use App\Controllers\PasswordController;
use App\Controllers\QualificationController;
use App\Controllers\ReportController;
use App\Controllers\ReservationController;
use App\Controllers\TechnicianController;
use App\Controllers\UserController;

/** @var App\Core\Router $router */

// Authentication (FR-01 … FR-06)
$router->get('/',        [AuthController::class, 'home']);
$router->get('/login',   [AuthController::class, 'showLogin']);
$router->post('/login',  [AuthController::class, 'login']);
$router->get('/signup',  [AuthController::class, 'showSignup']);
$router->post('/signup', [AuthController::class, 'signup']);
$router->post('/logout', [AuthController::class, 'logout']);

// Dashboard (every role lands here after login)
$router->get('/dashboard', [DashboardController::class, 'index']);

// CRUD 1 – Equipment (Administrator only; FR-09, FR-10, FR-11, FR-12)
$router->get('/admin/equipment',              [EquipmentController::class, 'index']);   // Read (list)
$router->post('/admin/equipment',             [EquipmentController::class, 'store']);   // Create
$router->get('/admin/equipment/{id}/edit',    [EquipmentController::class, 'edit']);    // open Update form
$router->post('/admin/equipment/{id}',        [EquipmentController::class, 'update']);  // Update
$router->post('/admin/equipment/{id}/retire', [EquipmentController::class, 'retire']);  // Delete (soft)

// CRUD 2 – Reservations (Researchers and Students; FR-20 … FR-24)
$router->get('/reservations',              [ReservationController::class, 'index']);   // Read (my list)
$router->get('/reservations/new',          [ReservationController::class, 'create']);  // booking form
$router->post('/reservations',             [ReservationController::class, 'store']);   // Create
$router->get('/reservations/{id}/edit',    [ReservationController::class, 'edit']);    // open Update form
$router->post('/reservations/{id}',        [ReservationController::class, 'update']);  // Update
$router->post('/reservations/{id}/cancel', [ReservationController::class, 'cancel']);  // Delete (soft)

// Availability calendar (every role) and booking with a 5-minute hold (Lab Users; FR-17 – FR-21, UC-02)
$router->get('/calendar',                   [CalendarController::class, 'index']);
$router->post('/reservations/hold',         [CalendarController::class, 'hold']);
$router->get('/reservations/{id}/confirm',  [CalendarController::class, 'showConfirm']);
$router->post('/reservations/{id}/confirm', [CalendarController::class, 'confirm']);
$router->post('/reservations/{id}/release', [CalendarController::class, 'release']);

// Collection, return, no-shows and corrections (Technician; FR-31, FR-32, FR-50 – FR-54, UC-05, UC-20, UC-21)
$router->get('/tech/handovers',               [HandoverController::class, 'index']);
$router->post('/tech/handovers/{id}/collect', [HandoverController::class, 'collect']);
$router->post('/tech/handovers/{id}/return',  [HandoverController::class, 'returned']);
$router->post('/tech/handovers/{id}/no-show', [HandoverController::class, 'noShow']);
$router->get('/tech/handovers/{id}/correct',  [HandoverController::class, 'showCorrect']);
$router->post('/tech/handovers/{id}/correct', [HandoverController::class, 'correct']);

// Hybrid approval queue (Administrator; FR-27, FR-28, UC-03)
$router->get('/admin/approvals',                [ApprovalController::class, 'index']);
$router->post('/admin/approvals/{id}/approve',  [ApprovalController::class, 'approve']);
$router->post('/admin/approvals/{id}/reject',   [ApprovalController::class, 'reject']);

// My Qualifications and requests for equipment (Researchers and Students; FR-25, FR-44, UC-16)
$router->get('/qualifications',                       [QualificationController::class, 'index']);
$router->post('/qualification-requests',              [QualificationController::class, 'request']);
$router->post('/qualification-requests/{id}/cancel',  [QualificationController::class, 'cancelRequest']);
// … and the owning Technician's decision, from the dashboard (FR-45, FR-46, UC-17)
$router->post('/qualification-requests/{id}/approve', [QualificationController::class, 'approve']);
$router->post('/qualification-requests/{id}/reject',  [QualificationController::class, 'reject']);

// Default access rules (Administrator only; FR-42, UC-18)
$router->get('/admin/default-access',                  [AccessRuleController::class, 'index']);
$router->post('/admin/default-access',                 [AccessRuleController::class, 'store']);
$router->post('/admin/default-access/{id}',            [AccessRuleController::class, 'update']);
$router->post('/admin/default-access/{id}/deactivate', [AccessRuleController::class, 'deactivate']);
$router->post('/admin/default-access/{id}/reactivate', [AccessRuleController::class, 'reactivate']);

// User accounts (Administrator only; FR-07, FR-08, FR-12)
$router->get('/admin/users',                  [UserController::class, 'index']);
$router->post('/admin/users',                 [UserController::class, 'store']);
$router->post('/admin/users/{id}',            [UserController::class, 'update']);
$router->get('/admin/users/{id}/qualifications', [UserController::class, 'qualifications']);   // read only
$router->post('/admin/users/{id}/reset',      [UserController::class, 'resetPassword']);
$router->post('/admin/users/{id}/deactivate', [UserController::class, 'deactivate']);
$router->post('/admin/users/{id}/reactivate', [UserController::class, 'reactivate']);

// Reports (Administrator only; FR-35 – FR-39, FR-56 – FR-58, UC-06): comparison, equipment, users and one user
$router->get('/admin/reports',                [ReportController::class, 'index']);
$router->get('/admin/reports/csv',            [ReportController::class, 'csv']);
$router->get('/admin/reports/equipment',      [ReportController::class, 'equipment']);
$router->get('/admin/reports/equipment/csv',  [ReportController::class, 'equipmentCsv']);
$router->get('/admin/reports/users',          [ReportController::class, 'users']);
$router->get('/admin/reports/users/csv',      [ReportController::class, 'usersCsv']);
$router->get('/admin/reports/users/{id}',     [ReportController::class, 'user']);
$router->get('/admin/reports/users/{id}/csv', [ReportController::class, 'userCsv']);

// Technician: qualifications (FR-13, FR-14, FR-16, UC-04) and equipment status (FR-15)
$router->get('/tech/qualifications',                     [TechnicianController::class, 'qualifications']);
$router->post('/tech/qualifications/grant',              [TechnicianController::class, 'grant']);
$router->post('/tech/qualifications/revoke',             [TechnicianController::class, 'revoke']);
$router->get('/tech/equipment-status',                   [TechnicianController::class, 'equipmentStatus']);
$router->post('/tech/equipment-status/{id}/maintenance', [TechnicianController::class, 'startMaintenance']);
$router->post('/tech/equipment-status/{id}/available',   [TechnicianController::class, 'endMaintenance']);

// Change password (every role; FR-06) and forced reset (FR-03)
$router->get('/password',  [PasswordController::class, 'show']);
$router->post('/password', [PasswordController::class, 'update']);
