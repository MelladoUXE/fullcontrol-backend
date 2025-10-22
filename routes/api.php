<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\TimeEntryController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReminderController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\VacationController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\PermissionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\DB;

// Health check endpoint
Route::get('/health', function () {
    try {
        // Check database connection
        DB::connection()->getPdo();
        
        return response()->json([
            'status' => 'healthy',
            'timestamp' => now()->toIso8601String(),
            'services' => [
                'database' => 'up',
                'cache' => cache()->getStore()->getRedis()->ping() ? 'up' : 'down',
            ]
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'unhealthy',
            'error' => $e->getMessage()
        ], 503);
    }
});

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

// Auth routes
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
    
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/logout-all', [AuthController::class, 'logoutFromAllDevices']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});

// Dashboard route (protected)
Route::middleware('auth:sanctum')->get('/dashboard', [DashboardController::class, 'index']);

// Profile routes (protected)
Route::middleware('auth:sanctum')->prefix('profile')->group(function () {
    Route::get('/', [ProfileController::class, 'show']);
    Route::put('/', [ProfileController::class, 'update']);
    Route::post('/change-password', [ProfileController::class, 'changePassword']);
    Route::post('/avatar', [ProfileController::class, 'uploadAvatar']);
    Route::delete('/avatar', [ProfileController::class, 'deleteAvatar']);
    Route::put('/notification-preferences', [ProfileController::class, 'updateNotificationPreferences']);
});

// Company routes (protected)
Route::middleware('auth:sanctum')->prefix('companies')->group(function () {
    Route::get('/', [CompanyController::class, 'index']);
    Route::get('/active', [CompanyController::class, 'active']);
    Route::get('/{id}', [CompanyController::class, 'show']);
    Route::post('/', [CompanyController::class, 'store']);
    Route::put('/{id}', [CompanyController::class, 'update']);
    Route::delete('/{id}', [CompanyController::class, 'destroy']);
    
    // Settings routes
    Route::get('/{id}/settings', [CompanyController::class, 'getSettings']);
    Route::put('/{id}/settings', [CompanyController::class, 'updateSettings']);
});

// User routes (protected)
Route::middleware('auth:sanctum')->prefix('users')->group(function () {
    Route::get('/', [UserController::class, 'index']); // All users (admin only)
    Route::get('/company', [UserController::class, 'byCompany']); // Users by company
    Route::get('/active', [UserController::class, 'active']); // Active users
    Route::get('/role/{role}', [UserController::class, 'byRole']); // Users by role
    Route::get('/{id}', [UserController::class, 'show']); // Get user by ID
    Route::post('/', [UserController::class, 'store']); // Create user
    Route::put('/{id}', [UserController::class, 'update']); // Update user
    Route::delete('/{id}', [UserController::class, 'destroy']); // Delete user
    
    // Role management
    Route::get('/{id}/roles', [UserController::class, 'getRoles']); // Get user roles
    Route::post('/{id}/roles', [UserController::class, 'assignRoles']); // Assign roles to user
    Route::get('/{id}/permissions', [UserController::class, 'getPermissions']); // Get user permissions
});

Route::middleware('auth:sanctum')->prefix('time-entries')->group(function () {
    // Clock in/out
    Route::post('/clock-in', [TimeEntryController::class, 'clockIn']);
    Route::post('/clock-out', [TimeEntryController::class, 'clockOut']);
    
    // Breaks
    Route::post('/break/start', [TimeEntryController::class, 'startBreak']);
    Route::post('/break/end', [TimeEntryController::class, 'endBreak']);
    
    // Active entry
    Route::get('/active', [TimeEntryController::class, 'active']);
    
    // My entries
    Route::get('/my-entries', [TimeEntryController::class, 'myEntries']);
    
    // User entries (admin)
    Route::get('/user/{userId}', [TimeEntryController::class, 'userEntries']);
    
    // Company entries
    Route::get('/company', [TimeEntryController::class, 'companyEntries']);
    
    // Approve/Reject
    Route::post('/{timeEntryId}/approve', [TimeEntryController::class, 'approve']);
    Route::post('/{timeEntryId}/reject', [TimeEntryController::class, 'reject']);
});

// Approval routes (protected - managers and admins only)
Route::middleware('auth:sanctum')->prefix('approvals')->group(function () {
    Route::get('/pending', [ApprovalController::class, 'pending']); // Get pending approvals
    Route::get('/status/{status}', [ApprovalController::class, 'byStatus']); // Get by status
    Route::post('/{id}/approve', [ApprovalController::class, 'approve']); // Approve/reject single
    Route::post('/approve-multiple', [ApprovalController::class, 'approveMultiple']); // Approve/reject multiple
    Route::get('/stats', [ApprovalController::class, 'stats']); // Get approval statistics
});

// Report routes (protected - managers and admins only)
Route::middleware('auth:sanctum')->prefix('reports')->group(function () {
    Route::post('/time', [ReportController::class, 'timeReport']); // Generate time report
    Route::get('/executive-summary', [ReportController::class, 'executiveSummary']); // Executive summary
    Route::get('/user/{userId}/stats', [ReportController::class, 'userStats']); // User statistics
    Route::post('/export/csv', [ReportController::class, 'exportCsv']); // Export to CSV
    Route::post('/export/pdf', [ReportController::class, 'exportPdf']); // Export to PDF
});

// Notification routes (protected)
Route::middleware('auth:sanctum')->prefix('notifications')->group(function () {
    Route::get('/', [NotificationController::class, 'index']); // Get all notifications
    Route::get('/unread-count', [NotificationController::class, 'unreadCount']); // Get unread count
    Route::post('/{id}/read', [NotificationController::class, 'markAsRead']); // Mark as read
    Route::post('/mark-all-read', [NotificationController::class, 'markAllAsRead']); // Mark all as read
    Route::delete('/{id}', [NotificationController::class, 'destroy']); // Delete notification
    Route::delete('/read/all', [NotificationController::class, 'deleteAllRead']); // Delete all read
});

// Reminder routes (protected - managers and admins only)
Route::middleware('auth:sanctum')->prefix('reminders')->group(function () {
    Route::get('/', [ReminderController::class, 'index']); // Get all reminders
    Route::get('/types', [ReminderController::class, 'types']); // Get available types
    Route::get('/frequencies', [ReminderController::class, 'frequencies']); // Get available frequencies
    Route::get('/{id}', [ReminderController::class, 'show']); // Get reminder by ID
    Route::post('/', [ReminderController::class, 'store']); // Create reminder
    Route::put('/{id}', [ReminderController::class, 'update']); // Update reminder
    Route::delete('/{id}', [ReminderController::class, 'destroy']); // Delete reminder
    Route::post('/{id}/toggle', [ReminderController::class, 'toggleActive']); // Toggle active status
});

// Shift routes (protected - managers and admins only)
Route::middleware('auth:sanctum')->prefix('shifts')->group(function () {
    // Templates
    Route::get('/templates', [ShiftController::class, 'templates']); // Get all templates
    Route::get('/templates/{id}', [ShiftController::class, 'showTemplate']); // Get template by ID
    Route::post('/templates', [ShiftController::class, 'storeTemplate']); // Create template
    Route::put('/templates/{id}', [ShiftController::class, 'updateTemplate']); // Update template
    Route::delete('/templates/{id}', [ShiftController::class, 'destroyTemplate']); // Delete template
    
    // Assignments
    Route::post('/assign', [ShiftController::class, 'assignShift']); // Assign shift to user
    Route::post('/assign-range', [ShiftController::class, 'assignShiftRange']); // Assign shift range
    Route::get('/user/{userId}', [ShiftController::class, 'userShifts']); // Get user shifts
    Route::get('/company', [ShiftController::class, 'companyShifts']); // Get company shifts
    Route::delete('/{id}', [ShiftController::class, 'destroyShift']); // Delete shift assignment
});

// Audit log routes (protected - admins only)
Route::middleware('auth:sanctum')->prefix('audit')->group(function () {
    Route::get('/', [AuditLogController::class, 'index']); // Get all audit logs with filters
    Route::get('/summary', [AuditLogController::class, 'summary']); // Get activity summary
    Route::get('/user/{userId?}', [AuditLogController::class, 'userActivity']); // Get user activity
    Route::get('/entity/{entityType}/{entityId}', [AuditLogController::class, 'entityHistory']); // Get entity history
    Route::get('/actions', [AuditLogController::class, 'actions']); // Get available actions
    Route::get('/entity-types', [AuditLogController::class, 'entityTypes']); // Get available entity types
    Route::post('/clean', [AuditLogController::class, 'clean']); // Clean old logs
});

// Vacation routes (protected)
Route::middleware('auth:sanctum')->prefix('vacations')->group(function () {
    Route::get('/', [VacationController::class, 'index']); // Get all vacation requests
    Route::get('/pending-approvals', [VacationController::class, 'pendingApprovals']); // Get pending approvals (managers/admins)
    Route::get('/balance', [VacationController::class, 'balance']); // Get vacation balance
    Route::get('/statistics', [VacationController::class, 'statistics']); // Get statistics (managers/admins)
    Route::get('/calendar', [VacationController::class, 'calendar']); // Get vacation calendar
    Route::get('/upcoming', [VacationController::class, 'upcoming']); // Get upcoming vacations
    Route::get('/current', [VacationController::class, 'current']); // Get current vacations (who's on vacation today)
    Route::get('/{id}', [VacationController::class, 'show']); // Get specific vacation request
    Route::post('/', [VacationController::class, 'store']); // Create vacation request
    Route::post('/{id}/approve', [VacationController::class, 'approve']); // Approve vacation (managers/admins)
    Route::post('/{id}/reject', [VacationController::class, 'reject']); // Reject vacation (managers/admins)
    Route::post('/{id}/cancel', [VacationController::class, 'cancel']); // Cancel vacation
});

// Role routes (protected - managers and admins only)
Route::middleware('auth:sanctum')->prefix('roles')->group(function () {
    Route::get('/', [RoleController::class, 'index']); // Get all roles
    Route::get('/{role}', [RoleController::class, 'show']); // Get role by ID
    Route::post('/', [RoleController::class, 'store']); // Create role
    Route::put('/{role}', [RoleController::class, 'update']); // Update role
    Route::delete('/{role}', [RoleController::class, 'destroy']); // Delete role
    Route::post('/{role}/permissions', [RoleController::class, 'assignPermissions']); // Assign permissions to role
});

// Permission routes (protected)
Route::middleware('auth:sanctum')->prefix('permissions')->group(function () {
    Route::get('/', [PermissionController::class, 'index']); // Get all permissions
    Route::get('/groups', [PermissionController::class, 'groups']); // Get permissions grouped by category
});