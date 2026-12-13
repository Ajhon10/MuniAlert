<?php

use App\Http\Controllers\Api\AccountPreferencesController;
use App\Http\Controllers\Api\AccountRecoveryController;
use App\Http\Controllers\Api\AccountSecurityController;
use App\Http\Controllers\Api\ActivityLogController;
use App\Http\Controllers\Api\AdminAccountController;
use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CommunityController;
use App\Http\Controllers\Api\DashboardBackgroundController;
use App\Http\Controllers\Api\DepartmentController;
use App\Http\Controllers\Api\EvidenceController;
use App\Http\Controllers\Api\IdentityVerificationController;
use App\Http\Controllers\Api\ImageReviewController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PolicyController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\ReportMapPhotoController;
use App\Http\Controllers\Api\ReportPublicationController;
use App\Http\Controllers\Api\ReportVerificationController;
use App\Http\Middleware\RecordWorkspaceActivity;
use App\Http\Middleware\RefreshMobileSession;
use App\Http\Middleware\RequireSecureAccount;
use App\Http\Middleware\RequireVerifiedReporter;
use App\Services\AccountOnboarding;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:120,1,api-global')->group(function () {
    Route::get('health', function () {
        try {
            DB::select('SELECT 1');
            $response = response()->json(['status' => 'ok']);
        } catch (Throwable $error) {
            report($error);
            $response = response()->json(['status' => 'unavailable'], 503);
        }
        if (app()->environment('local')) {
            $workspace = strtolower(str_replace('\\', '/', dirname(base_path())));
            $response->header('X-MuniAlert-Dev', substr(hash('sha256', $workspace), 0, 16));
        }

        return $response;
    });
    Route::get('catalog', [ReportController::class, 'catalog']);
    Route::get('policies', [PolicyController::class, 'index']);
    Route::get('auth/security-options', [AccountRecoveryController::class, 'options']);
    Route::post('auth/recovery', [AccountRecoveryController::class, 'requestReset'])->middleware('throttle:recovery-request');
    Route::post('auth/recovery/consume', [AccountRecoveryController::class, 'consume'])->middleware('throttle:10,1,recovery-consume');
    Route::post('auth/recovery/code', [AccountRecoveryController::class, 'codeReset'])->middleware('throttle:5,1,recovery-code');
    Route::get('stats', [ReportController::class, 'stats']);
    Route::get('reports', [ReportController::class, 'index']);
    Route::get('reports/{report}/progress', [ReportController::class, 'progress'])->whereUuid('report');
    Route::get('reports/{report}/map-photo', [ReportMapPhotoController::class, 'show'])->whereUuid('report')->middleware('throttle:public-media');
    Route::get('reports/{report}/news-photo/{photo}', [ReportPublicationController::class, 'photo'])->whereUuid(['report', 'photo'])->middleware('throttle:public-media');
    Route::get('settings', [CommunityController::class, 'settings']);
    Route::get('dashboard-background/{id}', [DashboardBackgroundController::class, 'show'])->whereUuid('id')->middleware('throttle:public-media');
    Route::get('badges', [CommunityController::class, 'badges']);
    Route::get('news', [CommunityController::class, 'news']);
    Route::get('news/{report}/comments', [CommunityController::class, 'comments']);
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:auth-login');
    Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:5,1,auth-register');
    Route::post('auth/mfa/verify', [AccountSecurityController::class, 'verify'])->middleware('throttle:10,1,mfa-verify');
    Route::middleware(['auth:sanctum', RecordWorkspaceActivity::class, RequireSecureAccount::class, RefreshMobileSession::class])->group(function () {
        Route::get('security/status', [AccountSecurityController::class, 'status']);
        Route::get('account/verification', [IdentityVerificationController::class, 'status']);
        Route::post('account/policies', [IdentityVerificationController::class, 'accept']);
        Route::post('account/identity', [IdentityVerificationController::class, 'store'])->middleware('throttle:3,60,identity-upload');
        Route::delete('account/identity', [IdentityVerificationController::class, 'withdraw']);
        Route::get('admin/activity-logs', [ActivityLogController::class, 'index'])->middleware('throttle:admin-read');
        Route::get('admin/accounts', [AdminAccountController::class, 'index'])->middleware('throttle:admin-read');
        Route::post('admin/accounts', [AdminAccountController::class, 'store'])->middleware('throttle:5,1,admin-create');
        Route::post('admin/accounts/{administrator}/enrollment', [AdminAccountController::class, 'enrollment'])->whereNumber('administrator')->middleware('throttle:5,1,admin-enrollment');
        Route::delete('admin/accounts/{administrator}', [AdminAccountController::class, 'destroy'])->whereNumber('administrator')->middleware('throttle:5,1,admin-delete');
        Route::get('admin/identities', [IdentityVerificationController::class, 'index'])->middleware('throttle:admin-read');
        Route::get('admin/identities/{identity}/image', [IdentityVerificationController::class, 'image'])->whereUuid('identity')->middleware('throttle:30,1,identity-view');
        Route::post('admin/identities/{identity}/review', [IdentityVerificationController::class, 'review'])->whereUuid('identity')->middleware('throttle:20,1,identity-review');
        Route::post('security/verify-email', [AccountRecoveryController::class, 'verifyEmail'])->middleware('throttle:3,1,email-verification');
        Route::post('security/reauthenticate', [AccountSecurityController::class, 'reauthenticate'])->middleware('throttle:5,1,security-reauth');
        Route::post('security/recovery-codes', [AccountSecurityController::class, 'recoveryCodes'])->middleware('throttle:5,1,security-recovery-codes');
        Route::get('auth/me', fn (Request $r) => app(AccountOnboarding::class)->serialize($r->user()));
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('profile', [CommunityController::class, 'profile']);
        Route::put('preferences/reading', [AccountPreferencesController::class, 'reading']);
        Route::put('preferences/email', [AccountPreferencesController::class, 'email']);
        Route::patch('profile', [CommunityController::class, 'updateProfile']);
        Route::put('admin/settings', [CommunityController::class, 'saveSettings'])->middleware('throttle:admin-write');
        Route::get('admin/departments', [DepartmentController::class, 'index'])->middleware('throttle:admin-read');
        Route::post('admin/departments', [DepartmentController::class, 'store'])->middleware('throttle:admin-write');
        Route::patch('admin/departments/{department}', [DepartmentController::class, 'update'])->middleware('throttle:admin-write');
        Route::patch('admin/categories/{category}/routing', [DepartmentController::class, 'routeCategory'])->middleware('throttle:admin-write');
        Route::post('admin/dashboard-background', [DashboardBackgroundController::class, 'store'])->middleware('throttle:5,1,branding-upload');
        Route::delete('admin/dashboard-background', [DashboardBackgroundController::class, 'destroy'])->middleware('throttle:admin-write');
        Route::post('admin/badges', [CommunityController::class, 'createBadge'])->middleware('throttle:admin-write');
        Route::patch('admin/badges/{badge}', [CommunityController::class, 'saveBadge'])->whereNumber('badge')->middleware('throttle:admin-write');
        Route::delete('admin/badges/{badge}', [CommunityController::class, 'deleteBadge'])->whereNumber('badge')->middleware('throttle:admin-write');
        Route::get('reports/mine', [ReportController::class, 'index'])->name('reports.mine');
        Route::get('admin/reports', [ReportController::class, 'index'])->name('reports.admin')->middleware('throttle:admin-read');
        Route::get('admin/analytics', [AnalyticsController::class, 'index'])->middleware('throttle:admin-read');
        Route::get('admin/analytics/export/{format}', [AnalyticsController::class, 'export'])->whereIn('format', ['pdf', 'docx', 'xlsx'])->middleware('throttle:6,1,statistics-export');
        Route::get('admin/stats', [ReportController::class, 'stats'])->name('reports.admin.stats');
        Route::post('admin/reports/{report}/verify', [ReportVerificationController::class, 'store'])->name('reports.verify')->middleware('throttle:admin-write');
        Route::put('admin/reports/{report}/map-photo', [ReportMapPhotoController::class, 'update'])->whereUuid('report')->middleware('throttle:admin-write');
        Route::post('admin/reports/{report}/photos/{photo}/review', [ImageReviewController::class, 'store'])->whereUuid('photo')->middleware('throttle:admin-write');
        Route::post('admin/reports/{report}/post', [ReportPublicationController::class, 'store'])->name('reports.publish')->middleware('throttle:admin-write');
        Route::delete('admin/reports/{report}/post', [ReportPublicationController::class, 'destroy'])->name('reports.delete-post')->middleware('throttle:admin-write');
        Route::post('reports', [ReportController::class, 'store'])->middleware([RequireVerifiedReporter::class, 'throttle:10,1,report-submit'])->name('reports.store');
        Route::post('reports/nearby', [ReportController::class, 'nearby'])->middleware([RequireVerifiedReporter::class, 'throttle:10,1,report-nearby']);
        Route::get('reports/{report}', [ReportController::class, 'show'])->whereUuid('report')->name('reports.show');
        Route::patch('reports/{report}', [ReportController::class, 'update'])->name('reports.update')->middleware('throttle:admin-write');
        Route::patch('reports/{report}/post-preferences', [ReportPublicationController::class, 'preferences'])->whereUuid('report');
        Route::patch('reports/{report}/map-photo-permission', [ReportMapPhotoController::class, 'permission'])->whereUuid('report');
        Route::get('reports/{report}/photos/{photo}', [EvidenceController::class, 'show'])->whereUuid(['report', 'photo'])->middleware('throttle:private-evidence');
        Route::post('reports/{report}/resolution-photos', [EvidenceController::class, 'store'])->middleware('throttle:10,1,resolution-upload');
        Route::post('reports/{report}/confirm', [ReportController::class, 'confirm'])->middleware(RequireVerifiedReporter::class);
        Route::delete('reports/{report}', [ReportController::class, 'destroy']);
        Route::post('news/{report}/comments', [CommunityController::class, 'comment'])->middleware('throttle:20,1,news-comment');
        Route::delete('news/{report}/comments/{comment}', [CommunityController::class, 'deleteComment']);
        Route::post('news/{report}/reactions', [CommunityController::class, 'react'])->middleware('throttle:30,1,news-reaction');
        Route::get('notifications', [NotificationController::class, 'index']);
        Route::patch('notifications/read', [NotificationController::class, 'read']);
        Route::patch('notifications/{notification}/read', [NotificationController::class, 'readOne'])->whereUuid('notification');
        Route::post('devices', [NotificationController::class, 'device']);
        Route::delete('devices', [NotificationController::class, 'removeDevice']);
    });
});
