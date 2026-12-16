<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\CustomAuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AirtimeController;
use App\Http\Controllers\MyTaskController;
use App\Http\Controllers\FirstTimerController;
use App\Http\Controllers\PendingTasksController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\MarketplaceController;
use App\Http\Controllers\AdminAssignmentController;
use App\Http\Controllers\LeadViewController;
use App\Http\Controllers\WeekListController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\ManageDepartmentController;
use App\Http\Controllers\BirthdayController;
use App\Http\Controllers\AdminFirstTimerController;
use App\Http\Controllers\AdminGalleryController;
use App\Http\Controllers\AdminAirtimeController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\WeekTaskController;
use App\Http\Controllers\SubGroupController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\TouchpointController;
use App\Http\Controllers\ChartController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ChildrenChurchController;
use App\Http\Controllers\ChildCeremonyController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\AttendanceAnalysisController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\OutreachController;
use App\Http\Controllers\AdminOutreachController;

// ============================================================
// PUBLIC ROUTES (No authentication required)
// ============================================================

Route::get('/', [CustomAuthController::class, 'showLoginForm'])->name('login');
Route::post('/', [CustomAuthController::class, 'login'])->name('login.post');
Route::post('/logout', [CustomAuthController::class, 'logout'])->name('logout');
Route::post('/password/email', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');

// The rest of the password reset flow. "password.email" only *sends* the mail:
// the link inside it is built with route('password.reset'), so without the
// three routes below the notification throws RouteNotFoundException and the
// "Forgot Password" modal on the login page fails instead of mailing a link.
// The views these render already exist (resources/views/auth/passwords/email.blade.php
// and reset.blade.php) and so does ResetPasswordController.
Route::get('/password/reset', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::get('/password/reset/{token}', [App\Http\Controllers\Auth\ResetPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('/password/reset', [App\Http\Controllers\Auth\ResetPasswordController::class, 'reset'])->name('password.update');

// Public member registration (NO LOGIN REQUIRED)
Route::get('/register', [MemberController::class, 'publicRegister'])->name('member.public-register');
Route::post('/register', [MemberController::class, 'publicStore'])->name('member.public-store');

// Public member registration - Main public form (NO LOGIN REQUIRED)
Route::get('/mregister', [MemberController::class, 'publicRegister'])->name('mregister');
Route::post('/mregister', [MemberController::class, 'publicStore'])->name('member.public.store');

// Activation links for accounts created with email_verified = 0
// (docs/MEMBER-VERIFICATION.md). All three are guest routes: the login form
// refuses an unverified account (MemberSessionService::canSignIn()), so the
// member who needs them cannot sign in yet.
//   member.verify               - the signed link inside the mail
//   member.verification.notice  - the page an expired link falls back to
//   member.verification.resend  - the form that page posts to
Route::get('/member/verify/{id}/{hash}', [MemberController::class, 'verifyEmail'])->name('member.verify');
Route::get('/member/verification/notice', [MemberController::class, 'verificationNotice'])->name('member.verification.notice');
Route::post('/member/verification/resend', [MemberController::class, 'resendVerification'])
    ->middleware('throttle:6,1')->name('member.verification.resend');

// Right after activation: the account was created with a random password nobody
// was told, so the link lands here and the member chooses one, then signs in.
Route::get('/member/set-password', [MemberController::class, 'showPasswordForm'])->name('member.password.create');
Route::post('/member/set-password', [MemberController::class, 'storePassword'])->name('member.password.store');

// Public attendance routes
Route::get('/attendance', [AttendanceController::class, 'clockIn']);
Route::post('/attendance/search', [AttendanceController::class, 'search']);
Route::post('/attendance/submit', [AttendanceController::class, 'submit']);

// Auto-unassign route (for testing or cron job via HTTP).
// ?dry-run=1 only reports who would be released.
Route::get('/auto-unassign', function () {
    $dryRun = request()->boolean('dry-run') || request()->boolean('dry_run');

    echo "<h1>Starting Auto-Unassign Process...</h1>";

    if ($dryRun) {
        echo "<p style='color:orange;font-weight:bold;'>DRY RUN: nothing will be written.</p>";
    }

    // GuideArchiveService copies each follow-up into
    // member_tracking_followup_archive before deleting it, so the last guide and
    // the last comment stay visible under /weeklist/guide-history.
    $result = app(\App\Services\GuideArchiveService::class)->unassignAtEightWeeks($dryRun);

    foreach ($result['lines'] as $line) {
        $style = 'color:#333;';

        if (strpos($line, '>> ERROR:') === 0) {
            $style = 'color:red;';
        } elseif (strpos($line, '>> SUCCESS:') === 0) {
            $style = 'color:green;';
        } elseif (strpos($line, '>> WARNING:') === 0) {
            $style = 'color:orange;';
        } elseif (strpos($line, '>>') === 0) {
            $style = 'color:blue;';
        }

        echo "<p style='{$style}'>" . htmlspecialchars($line, ENT_QUOTES, 'UTF-8') . "</p><hr>";
    }

    echo "<h2>Complete. Total unassigned: {$result['unassigned']}</h2>";
    echo "<p>Follow-ups kept in the archive: {$result['archived']}</p>";
})->name('auto-unassign');

// Test routes
Route::get('/test-db', function () {
    return "Database connected! Total members: " . \App\Models\TiuMember::count();
});

Route::get('/simple-test', function () {
    return 'Laravel is working!';
});

Route::get('/db-test', function () {
    try {
        $count = DB::table('tiu_member')->count();
        return "Database connected! Total members: " . $count;
    } catch (\Exception $e) {
        return "Database error: " . $e->getMessage();
    }
});

Route::get('/session-test', function () {
    session(['test' => 'working']);
    return "Session set: " . session('test');
});

Route::get('/standalone-test', function () {
    return '<!DOCTYPE html>
    <html>
    <head>
        <title>Standalone Test</title>
    </head>
    <body>
        <h1>Standalone Page Test</h1>
        <p>This page does not use any Laravel layout.</p>
        <p>If you see this, the issue is in your layout file.</p>
    </body>
    </html>';
});

Route::get('/simple-layout-test', function () {
    return view('simple-test');
});

// Public Data Policy Page
Route::get('/data-policy', function () {
    $hasSigned = false;
    if (auth()->check()) {
        $hasSigned = \App\Models\Policy::where('tiu_member_id', auth()->user()->tiu_member_id)
            ->where('signature', 'yes')
            ->exists();
    }
    return view('data-policy', compact('hasSigned'));
})->name('data-policy');

Route::get('/privacy-policy', function () {
    return view('privacy-policy');
})->name('privacy-policy');

Route::post('/data-policy/accept', function () {
    $user = auth()->user();
    if ($user) {
        // Check if already signed
        $existing = \App\Models\Policy::where('tiu_member_id', $user->tiu_member_id)
            ->where('signature', 'yes')->first();
        if (!$existing) {
            // Insert or update the policy record
            \App\Models\Policy::updateOrCreate(
                ['tiu_member_id' => $user->tiu_member_id],
                [
                    'name' => $user->first_name . ' ' . $user->last_name,
                    'signature' => 'yes',
                    'date_signed' => now()->format('Y-m-d H:i:s'),
                ]
            );
        }
        session(['data_policy_accepted' => true]);
    }
    return redirect()->back()->with('success', 'You have accepted the Data Privacy & Acceptable Use Policy.');
})->name('policy.accept-data-policy');

Route::post('/privacy-policy/sign', function () {
    $user = auth()->user();
    if ($user) {
        session(['privacy_policy_accepted' => true]);
    }
    return redirect('/home')->with('success', 'You have accepted the Privacy Policy.');
})->name('policy.sign');

// ============================================================
// AUTHENTICATED ROUTES (Login required)
// ============================================================

Route::middleware(['auth', 'profile.complete'])->group(function () {

    // ========== DASHBOARD (Landing page for all roles) ==========
    Route::get('/home', [HomeController::class, 'index'])->name('home');
    Route::post('/home/prayer', [HomeController::class, 'storePrayer'])->name('home.prayer');
    Route::post('/home/suggestion', [HomeController::class, 'storeSuggestion'])->name('home.suggestion');
    Route::post('/home/attendance', [HomeController::class, 'markAttendance'])->name('home.attendance');

    // Admin - Prayer/Suggestion list management
    Route::get('/prayer-suggestion-list', [HomeController::class, 'adminList'])->name('home.admin-list');
    Route::post('/prayer-suggestion-list/{id}/status', [HomeController::class, 'updateStatus'])->name('home.update-status');

    // Dashboard & Overview
    Route::get('/aoverview', [DashboardController::class, 'adminOverview'])->name('aoverview');
    Route::get('/mytask', [DashboardController::class, 'myTask'])->name('mytask');

    // My Tasks
    Route::get('/my-tasks', [MyTaskController::class, 'index'])->name('my-tasks.index');
    Route::post('/my-tasks/update', [MyTaskController::class, 'update'])->name('my-tasks.update');
    Route::get('/my-tasks/{id}/tasks', [MyTaskController::class, 'showTasks'])->name('my-tasks.tasks');
    Route::post('/my-tasks/update-task', [MyTaskController::class, 'updateTask'])->name('my-tasks.update-task');

    // Pending Tasks
    Route::get('/pending-tasks', [PendingTasksController::class, 'index'])->name('pending-tasks.index');

    // Profile
    Route::get('/profile', [ProfileController::class, 'index'])->name('profile.index');
    Route::post('/profile/update', [ProfileController::class, 'update'])->name('profile.update');

    // Airtime
    Route::post('/airtime-request', [AirtimeController::class, 'request'])->name('airtime.request');
    Route::get('/airtime-admin', [AirtimeController::class, 'admin'])->name('airtime.admin');

    // First Timer
    Route::get('/ft-register', [FirstTimerController::class, 'index'])->name('first-timer.index');
    Route::post('/ft-register', [FirstTimerController::class, 'store'])->name('first-timer.store');

    // Outreach / Evangelism - "Register Convert" (the dashboard card of the same
    // name posts here). The church member's own name and number are not typed on
    // the form: OutreachController::store() reads them from the signed-in member.
    Route::get('/outreach', [OutreachController::class, 'index'])->name('outreach.index');
    Route::post('/outreach', [OutreachController::class, 'store'])->name('outreach.store');

    // ========== MEMBER MANAGEMENT (Admin Only) ==========
    // Admin registration routes (require login)
    Route::get('/member/register', [MemberController::class, 'create'])->name('member.register');
    Route::post('/member/store', [MemberController::class, 'store'])->name('member.store');
    
    // Member listing and management
    Route::get('/mview', [MemberController::class, 'index'])->name('member.index');
    // DataTables server-side data source (must stay above /mview/{id})
    Route::get('/mview/data', [MemberController::class, 'data'])->name('member.data');
    Route::get('/mview/{id}', [MemberController::class, 'show'])->name('member.show');
    Route::match(['get', 'post'], '/member/activate/{id}', [MemberController::class, 'activate'])->name('member.activate');
    Route::match(['get', 'post'], '/member/delete/{id}', [MemberController::class, 'destroy'])->name('member.delete');

    // Attendance
    Route::get('/attendance-report', [AttendanceController::class, 'report'])->name('attendance.report');

    // Announcements
    Route::get('/admin-announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::post('/admin-announcements/store', [AnnouncementController::class, 'store'])->name('announcements.store');
    Route::post('/admin-announcements/update', [AnnouncementController::class, 'update'])->name('announcements.update');
    Route::get('/admin-announcements/delete/{id}', [AnnouncementController::class, 'destroy'])->name('announcements.delete');
    Route::get('/notice', [AnnouncementController::class, 'noticeBoard'])->name('announcements.notice');

    // Marketplace
    Route::get('/admin-marketplace', [MarketplaceController::class, 'admin'])->name('marketplace.admin');
    Route::post('/marketplace/approve', [MarketplaceController::class, 'approve'])->name('marketplace.approve');
    Route::post('/marketplace/deactivate', [MarketplaceController::class, 'deactivate'])->name('marketplace.deactivate');
    Route::match(['get', 'post'], '/my-business', [MarketplaceController::class, 'myBusinesses'])->name('marketplace.my-businesses');
    Route::post('/my-business/store', [MarketplaceController::class, 'storeBusiness'])->name('marketplace.store-business');
    // The two deactivation URLs below used to share one route name, which made
    // `route:cache` abort with "Another route has already been assigned name
    // [marketplace.deactivate-request]" - the deploy then ran with no route cache
    // at all and `app:post-deploy` reported the step as FAILED. Only the form URL
    // is ever generated by name; the `{id}` form keeps its own.
    Route::get('/my-business/deactivate/{id}', [MarketplaceController::class, 'requestDeactivation'])->name('marketplace.deactivate-request-by-id');
    Route::get('/purchase', [MarketplaceController::class, 'purchase'])->name('marketplace.purchase');
    Route::get('/my-business/deactivate-request', [MarketplaceController::class, 'requestDeactivation'])->name('marketplace.deactivate-request');

    // Admin Assignments
    Route::get('/admin-assign', [AdminAssignmentController::class, 'index'])->name('admin.assignments.index');
    Route::post('/admin-assign/assign', [AdminAssignmentController::class, 'assign'])->name('admin.assignments.assign');
    Route::post('/admin-assign/unassign', [AdminAssignmentController::class, 'unassign'])->name('admin.assignments.unassign');
    Route::get('/admin-assign-suggest', [AdminAssignmentController::class, 'suggest'])->name('admin.assignments.suggest');
    Route::post('/admin-assign-generate', [AdminAssignmentController::class, 'generatePairings'])->name('admin.assignments.generate');

    // Drag & Drop Assignments
    Route::get('/admin-assign-dragdrop', [AdminAssignmentController::class, 'dragDropIndex'])->name('admin.assignments.drag-drop');
    Route::post('/admin-assign-ajax-assign', [AdminAssignmentController::class, 'ajaxAssign'])->name('admin.assignments.ajax-assign');
    Route::post('/admin-assign-ajax-unassign', [AdminAssignmentController::class, 'ajaxUnassign'])->name('admin.assignments.ajax-unassign');
    Route::get('/admin-assign-ajax-suggest', [AdminAssignmentController::class, 'ajaxSuggest'])->name('admin.assignments.ajax-suggest');

    // Lead Views
    Route::get('/lead', [LeadViewController::class, 'departmentLead'])->name('lead.department');
    Route::get('/weeklist', [WeekListController::class, 'index'])->name('weeklist.index');
    // The call list as a page (weekly/filters carried in the query string): the
    // caller split with one pre-filled WhatsApp button per caller. It used to be
    // a print window the bell modal's "Print List" button opened.
    Route::get('/weeklist/call-list', [WeekListController::class, 'callList'])->name('weeklist.call-list');
    Route::post('/weeklist/assign-caller', [WeekListController::class, 'saveCallerAssignment'])->name('weeklist.assign-caller');
    // Admin-only bulk actions (rendered for Admins / Super Users only - the
    // toolbar under the list and the "Assign all callers" button inside the
    // Weekly Call List modal - and the controller re-checks the role).
    Route::post('/weeklist/assign-callers', [WeekListController::class, 'assignAllCallers'])->name('weeklist.assign-callers');
    Route::post('/weeklist/assign-guides', [WeekListController::class, 'assignGuides'])->name('weeklist.assign-guides');
    Route::post('/weeklist/unassign-guides', [WeekListController::class, 'unassignAllGuides'])->name('weeklist.unassign-guides');
    Route::get('/weeklist/guide-history', [WeekListController::class, 'guideHistory'])->name('weeklist.guide-history');
    // Legacy alias for /lead (same view, bookmarked URL). It must not repeat the
    // name: a duplicate makes `route:cache` abort, see RouteNameCollisionTest.
    Route::get('/leaddepartment', [LeadViewController::class, 'departmentLead'])->name('lead.department-legacy');
    Route::get('/ftlead', [LeadViewController::class, 'firstTimerLead'])->name('lead.first-timer');

    // New split Lead Views (Department, House Fellowship, Cluster)
    Route::get('/lead/department', [LeadViewController::class, 'departmentMembersOnly'])->name('lead.department-only');
    Route::get('/lead/house-fellowship', [LeadViewController::class, 'houseFellowshipOnly'])->name('lead.house-fellowship');
    Route::get('/lead/cluster', [LeadViewController::class, 'clusterOnly'])->name('lead.cluster');

    // Shared Resource -> Public / Private
    //
    // `/public` cannot be the URL of a page on the live hosts. The cPanel document
    // root sits one level above the folder that holds index.php, so https://host/public
    // answers with that folder, not with Laravel: DirectorySlash redirects to
    // /public/, the front controller then sees the path "/" and renders the login
    // page. Every URL that begins with /public belongs to the folder, never to a
    // route. `php artisan serve` (base path "/") kept answering /public normally,
    // which is what hid this - the sidebar link only broke on dev and production.
    //
    // The page answers on /resources/public now, which no folder shadows, and keeps
    // its route name. The bare /public route stays registered for local development;
    // public/index.php forwards the folder's URL to the new address on the hosts.
    Route::get('/resources/public', [ResourceController::class, 'publicResources'])->name('resources.public');
    Route::get('/public', [ResourceController::class, 'publicResources'])->name('resources.public.dev');
    Route::get('/private', [ResourceController::class, 'privateResources'])->name('resources.private');
    Route::post('/resources/store', [ResourceController::class, 'store'])->name('resources.store');
    Route::get('/resources/delete/{id}', [ResourceController::class, 'destroy'])->name('resources.delete');
    Route::get('/manage-resources', [ResourceController::class, 'admin'])->name('resources.admin');
    Route::post('/resources/upload-ajax', [ResourceController::class, 'uploadAjax'])->name('resources.upload-ajax');
    Route::post('/resources/share', [ResourceController::class, 'share'])->name('resources.share');
    Route::post('/resources/delete-ajax', [ResourceController::class, 'deleteAjax'])->name('resources.delete-ajax');

    // Admin First Timer
    Route::get('/fview', [AdminFirstTimerController::class, 'index'])->name('admin.first-timers');
    // Download CSV for the date range / filters selected on /fview. Built server
    // side so the file holds every matching record, not just the page on screen.
    Route::get('/fview/export', [AdminFirstTimerController::class, 'exportCsv'])->name('admin.first-timers.export');
    // Admin Console -> "Convert Data": the converts captured with the dashboard
    // Register Convert form, with the member who captured each one. The
    // controller re-checks the Super User / Admin gate.
    Route::get('/outreach-data', [AdminOutreachController::class, 'index'])->name('admin.outreach-data');
    Route::get('/fviewupdate', [AdminFirstTimerController::class, 'updates'])->name('admin.first-timers-update');
    Route::get('/fthangout', [AdminFirstTimerController::class, 'hangout'])->name('admin.hangout');
    Route::get('/fthangout/data', [AdminFirstTimerController::class, 'getHangoutData'])->name('admin.hangout.data');
    Route::post('/admin/ft/hangout-register', [AdminFirstTimerController::class, 'hangoutRegister'])->name('admin.ft.hangout-register');
    Route::post('/admin/ft/perform-action', [AdminFirstTimerController::class, 'performAction'])->name('admin.ft.perform-action');
    Route::post('/admin/ft/update-details', [AdminFirstTimerController::class, 'updateDetails'])->name('admin.ft.update-details');
    Route::get('/admin/ft/chat-history', [AdminFirstTimerController::class, 'getChatHistory'])->name('admin.ft.chat');
    Route::post('/admin/ft/chat-send', [AdminFirstTimerController::class, 'submitChatMessage'])->name('admin.ft.chat-send');
    Route::get('/admin/ft/occupations', [AdminFirstTimerController::class, 'getOccupations'])->name('admin.ft.occupations');
    Route::post('/admin/ft/guides', [AdminFirstTimerController::class, 'getGuides'])->name('admin.ft.guides');

    // Gallery
    Route::get('/gallery', [AdminGalleryController::class, 'index'])->name('admin.gallery');
    Route::post('/gallery/store', [AdminGalleryController::class, 'store'])->name('admin.gallery.store');
    Route::get('/gallery/delete/{id}', [AdminGalleryController::class, 'destroy'])->name('admin.gallery.delete');

    // Admin Airtime
    Route::match(['get', 'post'], '/airtime_admin', [AdminAirtimeController::class, 'index'])->name('admin.airtime');

    // Departments Management
    Route::get('/manage-departments', [ManageDepartmentController::class, 'index'])->name('departments.index');
    Route::get('/config-departments', [ManageDepartmentController::class, 'index'])->name('departments.config');
    Route::post('/manage-departments/store', [ManageDepartmentController::class, 'store'])->name('departments.store');
    Route::post('/manage-departments/update', [ManageDepartmentController::class, 'update'])->name('departments.update');
    Route::get('/manage-departments/delete/{id}', [ManageDepartmentController::class, 'destroy'])->name('departments.delete');
    Route::get('/departments/members', [ManageDepartmentController::class, 'getMembers'])->name('departments.members');

    // Department List View (with cascading filters, chart, and member table)
    Route::get('/department-view', [ManageDepartmentController::class, 'listView'])->name('departments.list');
    Route::get('/department-view/get-departments', [ManageDepartmentController::class, 'getDepartmentsByType']);
    Route::get('/department-view/chart-data', [ManageDepartmentController::class, 'getChartData']);
    Route::get('/department-view/fetch-members', [ManageDepartmentController::class, 'fetchMembers']);

    // Community Management
    Route::get('/config-community', [CommunityController::class, 'index'])->name('community.index');
    Route::post('/config-community/store', [CommunityController::class, 'store'])->name('community.store');
    Route::get('/config-community/delete/{id}', [CommunityController::class, 'destroy'])->name('community.delete');

    // Settings
    Route::match(['get', 'post'], '/setting', [SettingController::class, 'index'])->name('settings.index');

    // Week Tasks
    Route::get('/etask', [WeekTaskController::class, 'index'])->name('week-task.index');
    Route::post('/etask/store', [WeekTaskController::class, 'store'])->name('week-task.store');
    Route::get('/etask/delete', [WeekTaskController::class, 'destroy'])->name('week-task.delete');

    // Sub Groups
    Route::get('/group', [SubGroupController::class, 'index'])->name('subgroup.index');
    Route::get('/group/fetch', [SubGroupController::class, 'fetchAssignmentData'])->name('subgroup.fetch');
    Route::post('/group/create', [SubGroupController::class, 'create'])->name('subgroup.create');
    Route::post('/group/delete', [SubGroupController::class, 'destroy'])->name('subgroup.delete');
    Route::post('/group/assign', [SubGroupController::class, 'updateAssignment'])->name('subgroup.assign');
    Route::post('/group/promote', [SubGroupController::class, 'promoteToLead'])->name('subgroup.promote');

    // Birthdays
    Route::get('/birthdays', [BirthdayController::class, 'index'])->name('birthdays.index');
    Route::get('/birthdays/filter', [BirthdayController::class, 'filter'])->name('birthdays.filter');
    // The members' list: same table, no reminder status, open to every signed-in
    // member. The staff list above and the status page below are the gated ones.
    Route::get('/celebrations', [BirthdayController::class, 'celebrations'])->name('birthdays.celebrations');
    Route::get('/birthdays/status', [BirthdayController::class, 'status'])->name('birthdays.status');
    Route::post('/birthdays/send-wish', [BirthdayController::class, 'sendWish'])->name('birthdays.send-wish');

    // Notifications (in-app bell)
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');

    // Polled by the layout (resources/views/layouts/app.blade.php) so an open page
    // can raise a browser notification for a caller / guide alert, and read by the
    // bell's modal to fill its list (`?limit=` asks for more than the poll needs).
    Route::get('/notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');

    // Reading an alert clears it: the modal and the page only ever list what still
    // needs attention, so both actions are POSTs that delete the row(s).
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');

    // Web Push (phone alerts with the app closed). The page subscribes the browser
    // with pushManager.subscribe() and posts the endpoint here; `push:send` then
    // delivers the queued alerts. Any one member only ever sees their own devices.
    // See docs/PUSH.md.
    Route::get('/push/status', [PushSubscriptionController::class, 'status'])->name('push.status');
    Route::post('/push/subscribe', [PushSubscriptionController::class, 'subscribe'])->name('push.subscribe');
    Route::post('/push/unsubscribe', [PushSubscriptionController::class, 'unsubscribe'])->name('push.unsubscribe');

    // Touchpoint
    Route::get('/mtouchpoint', [TouchpointController::class, 'index'])->name('touchpoint');

    // Charts & Reports
    Route::get('/report-barcharts', [ChartController::class, 'barcharts'])->name('charts.barcharts');
    Route::get('/report-piecharts', [ChartController::class, 'piecharts'])->name('charts.piecharts');

    // ========== MAPS ==========
    // Map view - Community Map (full Leaflet-based map with community list, markers, demographics, member listing)
    Route::get('/map-view', [MapController::class, 'communityMap'])->name('maps.community');

    // ========== ATTENDANCE ANALYSIS ==========
    // Attendance Analysis - view present/absent members per department/house-fellowship/cluster by date
    Route::get('/attendance-analysis', [AttendanceAnalysisController::class, 'index'])->name('attendance.analysis');
    
    // AJAX endpoint for fetching community members
    Route::post('/map-view/get-members', [MapController::class, 'getCommunityMembers'])->name('maps.community.members');
    
    // My Inbox (Coming Soon)
    Route::get('/my-inbox', function () {
        return view('placeholder', ['title' => 'My Inbox', 'message' => 'This page is coming soon.']);
    })->name('inbox');

    // ========== CHILD CEREMONY (Naming / Dedication) ==========
    Route::get('/child-ceremony', [ChildCeremonyController::class, 'index'])->name('child-ceremony.index');
    Route::post('/child-ceremony/store', [ChildCeremonyController::class, 'store'])->name('child-ceremony.store');
    Route::get('/child-ceremony/admin', [ChildCeremonyController::class, 'adminList'])->name('child-ceremony.admin');
    Route::get('/child-ceremony/admin/detail/{id}', [ChildCeremonyController::class, 'getDetail'])->name('child-ceremony.detail');
    Route::post('/child-ceremony/admin/mark-completed/{id}', [ChildCeremonyController::class, 'markCompleted'])->name('child-ceremony.mark-completed');
    Route::post('/child-ceremony/admin/mark-pending/{id}', [ChildCeremonyController::class, 'markPending'])->name('child-ceremony.mark-pending');

    // ========== CHILDREN CHURCH ==========
    Route::get('/children-church', [ChildrenChurchController::class, 'index'])->name('children-church.index');
    Route::get('/children-church/search', [ChildrenChurchController::class, 'search'])->name('children-church.search');
    Route::post('/children-church/mark-attendance', [ChildrenChurchController::class, 'markAttendance'])->name('children-church.mark-attendance');
    Route::post('/children-church/store', [ChildrenChurchController::class, 'store'])->name('children-church.store');
    Route::get('/children-church/today-attendance', [ChildrenChurchController::class, 'todayAttendance'])->name('children-church.today-attendance');
    Route::get('/children-church/manage', [ChildrenChurchController::class, 'manage'])->name('children-church.manage');
    Route::post('/children-church/update/{id}', [ChildrenChurchController::class, 'update'])->name('children-church.update');

});
