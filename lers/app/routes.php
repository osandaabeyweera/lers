<?php
// =====================================================================
// Route table: which URL + HTTP method runs which controller method.
// GET  = open a page.   POST = submit a form (changes data).
// =====================================================================
declare(strict_types=1);

use App\Controllers\ApprovalController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\EquipmentController;
use App\Controllers\PasswordController;
use App\Controllers\PreviewController;
use App\Controllers\QualificationController;
use App\Controllers\ReservationController;
use App\Controllers\UsageController;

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

// Check-in and check-out (Researchers and Students; FR-31, FR-32, UC-05)
$router->post('/reservations/{id}/check-in',  [UsageController::class, 'checkIn']);
$router->post('/reservations/{id}/check-out', [UsageController::class, 'checkOut']);

// Hybrid approval queue (Administrator; FR-27, FR-28, UC-03)
$router->get('/admin/approvals',                [ApprovalController::class, 'index']);
$router->post('/admin/approvals/{id}/approve',  [ApprovalController::class, 'approve']);
$router->post('/admin/approvals/{id}/reject',   [ApprovalController::class, 'reject']);

// My Qualifications (Researchers and Students; FR-25, CR-02 request preview)
$router->get('/qualifications', [QualificationController::class, 'index']);

// Change password (every role; FR-06) and forced reset (FR-03)
$router->get('/password',  [PasswordController::class, 'show']);
$router->post('/password', [PasswordController::class, 'update']);

// Finished Chapter 02 screens whose functions come in later chapters (navigable previews)
$router->get('/admin/users',            [PreviewController::class, 'users']);
$router->get('/admin/reports',          [PreviewController::class, 'reports']);
$router->get('/admin/default-access',   [PreviewController::class, 'defaultAccess']);   // CR-02
$router->get('/tech/qualifications',    [PreviewController::class, 'qualifications']);
$router->get('/tech/equipment-status',  [PreviewController::class, 'equipmentStatus']);
$router->get('/calendar',               [PreviewController::class, 'calendar']);
