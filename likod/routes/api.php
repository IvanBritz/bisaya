<?php

use App\Http\Controllers\Api\SubscriptionPlanController;
use App\Http\Controllers\Api\UserSubscriptionController;
use App\Http\Controllers\Api\AdminDashboardController;
use App\Http\Controllers\Api\FundAllocationController;
use App\Http\Controllers\FinancialAidController;
use App\Http\Controllers\BeneficiaryController;
use App\Http\Controllers\CaseworkerController;
use App\Http\Controllers\EmployeeController;
use App\Models\SubscriptionPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    // Include role and caseworker for beneficiary dashboard
    return $request->user()->load(['systemRole','caseworker']);
});

// Public read-only subscription plans
Route::get('public/subscription-plans', function () {
    $plans = SubscriptionPlan::where('archived', false)->orderBy('plan_name')->get();
    return response()->json([
        'success' => true,
        'data' => $plans,
        'message' => 'Subscription plans retrieved successfully.'
    ]);
});

// Simple alias to match generic docs/UI expectations
Route::get('plans', function () {
    $plans = SubscriptionPlan::where('archived', false)->orderBy('plan_name')->get();
    return response()->json(['success' => true, 'data' => $plans]);
});

Route::get('public/subscription-plans/{subscriptionPlan}', function (SubscriptionPlan $subscriptionPlan) {
    return response()->json([
        'success' => true,
        'data' => $subscriptionPlan,
        'message' => 'Subscription plan retrieved successfully.'
    ]);
});


// Financial Aid Routes
Route::middleware(['auth:sanctum'])->group(function () {
    Route::get('my-facilities', [FinancialAidController::class, 'myFacilities']);
    Route::apiResource('financial-aid', FinancialAidController::class);
    Route::patch('financial-aid/{id}/status', [FinancialAidController::class, 'updateStatus']);
    
    // Employees (facility-scoped)
    Route::apiResource('employees', EmployeeController::class)->only(['index','store','update','destroy']);
    Route::post('employees/{id}/reset-password', [EmployeeController::class, 'resetPassword']);
    
    // Subscription Plan Routes (Admin only)
    Route::apiResource('subscription-plans', SubscriptionPlanController::class, [
        'parameters' => ['subscription-plans' => 'subscriptionPlan']
    ]);

    // Admin Dashboard data
    Route::get('admin/dashboard', [AdminDashboardController::class, 'dashboard']);
    
    // User Subscription Routes
    Route::get('my-subscriptions', [UserSubscriptionController::class, 'mySubscriptions']);
    Route::get('subscription-status', [UserSubscriptionController::class, 'subscriptionStatus']);
    Route::post('subscribe', [UserSubscriptionController::class, 'subscribe']);
    Route::post('subscribe/free-trial', [UserSubscriptionController::class, 'availFreeTrial']);
    Route::get('free-trial-eligibility/{planId}', [UserSubscriptionController::class, 'freeTrialEligibility']);
    Route::post('manual-subscription-activate', [UserSubscriptionController::class, 'manualActivateSubscription']);
    Route::delete('cancel-pending-subscription', [UserSubscriptionController::class, 'cancelPendingSubscription']);
    Route::get('subscription-transactions', [UserSubscriptionController::class, 'transactionHistory']);
    
    // Admin: all subscription transactions
    Route::get('admin/subscription-transactions', [UserSubscriptionController::class, 'adminTransactions']);

    // Receipt download (owner or admin)
    Route::get('subscriptions/{id}/receipt', [UserSubscriptionController::class, 'receipt']);

    // PayMongo subscription checkout (GCash/Maya)
    Route::post('payments/paymongo/checkout', [\App\Http\Controllers\Api\PayMongoController::class, 'createCheckout']);

    // PayMongo Payment Intent flow (cards or saved methods)
    Route::post('payments/paymongo/intent', [\App\Http\Controllers\Api\PayMongoController::class, 'createPaymentIntent']);
    Route::post('payments/paymongo/confirm', [\App\Http\Controllers\Api\PayMongoController::class, 'confirmPaymentIntent']);
    Route::post('payments/paymongo/intent/verify', [\App\Http\Controllers\Api\PayMongoController::class, 'verifyIntent']);
    Route::post('payments/paymongo/checkout/verify', [\App\Http\Controllers\Api\PayMongoController::class, 'verifyCheckout']);
    // Alias to match requirement without breaking existing /subscribe behavior elsewhere
    Route::post('subscribe-intent', [\App\Http\Controllers\Api\PayMongoController::class, 'createPaymentIntent']);
    
    // Beneficiary Routes (for financial facilities)
    Route::apiResource('beneficiaries', BeneficiaryController::class);
    // Caseworker assigned beneficiaries
    Route::get('my-assigned-beneficiaries', [BeneficiaryController::class, 'myAssigned']);
    Route::post('beneficiaries/{id}/reset-password', [BeneficiaryController::class, 'resetPassword']);

    // Beneficiary Document Submission Routes
    Route::post('beneficiary/document-submissions', [\App\Http\Controllers\BeneficiaryDocumentSubmissionController::class, 'store']);
    Route::get('beneficiary/my-document-submission', [\App\Http\Controllers\BeneficiaryDocumentSubmissionController::class, 'mySubmission']);

    // Caseworker review of submissions
    Route::get('beneficiary-document-submissions/pending', [\App\Http\Controllers\BeneficiaryDocumentSubmissionController::class, 'pendingForCaseworker']);
    Route::post('beneficiary-document-submissions/{id}/review', [\App\Http\Controllers\BeneficiaryDocumentSubmissionController::class, 'review']);
    
    // Caseworker Routes
    Route::get('caseworkers', [CaseworkerController::class, 'index']);
    Route::get('caseworkers/dropdown', [CaseworkerController::class, 'forDropdown']);
    Route::post('caseworkers/assign', [CaseworkerController::class, 'assignBeneficiary']);

    // Document serving route with authentication
    Route::get('documents/{path}', [FinancialAidController::class, 'serveDocument'])->where('path', '.*');
    
    // Fund Allocation Routes
    Route::get('funds/dashboard', [FundAllocationController::class, 'dashboard']); // per-user (finance)
    Route::get('funds/facility-dashboard', [FundAllocationController::class, 'facilityDashboard']); // facility-wide (director)
    // Combined report: download + share via email
    Route::get('funds/combined-report', [FundAllocationController::class, 'combinedReport']);
    Route::post('funds/combined-report/share', [FundAllocationController::class, 'shareCombinedReport']);
    Route::apiResource('fund-allocations', FundAllocationController::class);

    // Aid Request Routes
    Route::get('beneficiary/aid-requests', [\App\Http\Controllers\AidRequestController::class, 'myRequests']);
    Route::post('beneficiary/aid-requests', [\App\Http\Controllers\AidRequestController::class, 'store']);
    
    // COLA Calculation Routes
    Route::post('beneficiary/cola-preview', [\App\Http\Controllers\AidRequestController::class, 'previewColaCalculation']);
    Route::post('calculate-cola-amount', [\App\Http\Controllers\AttendanceController::class, 'calculateColaAmount']);

    // Caseworker stage
    Route::get('aid-requests/pending', [\App\Http\Controllers\AidRequestController::class, 'pendingForCaseworker']);
    Route::post('aid-requests/{id}/review', [\App\Http\Controllers\AidRequestController::class, 'review']);

    // Finance stage
    Route::get('aid-requests/finance/pending', [\App\Http\Controllers\AidRequestController::class, 'pendingForFinance']);
    Route::post('aid-requests/{id}/finance-review', [\App\Http\Controllers\AidRequestController::class, 'financeReview']);

    // Director stage
    Route::get('aid-requests/director/pending', [\App\Http\Controllers\AidRequestController::class, 'pendingForDirector']);
    Route::post('aid-requests/{id}/director-review', [\App\Http\Controllers\AidRequestController::class, 'directorReview']);

    // Disbursement workflow (Finance → Caseworker → Beneficiary)
    Route::get('disbursements/finance/ready', [\App\Http\Controllers\DisbursementController::class, 'readyForFinance']);
    Route::get('disbursements/caseworker', [\App\Http\Controllers\DisbursementController::class, 'forCaseworker']);
    Route::post('aid-requests/{id}/disburse', [\App\Http\Controllers\DisbursementController::class, 'financeDisburse']);
    Route::post('disbursements/{id}/caseworker-receive', [\App\Http\Controllers\DisbursementController::class, 'caseworkerReceive']);
    Route::post('disbursements/{id}/caseworker-disburse', [\App\Http\Controllers\DisbursementController::class, 'caseworkerDisburse']);
    Route::post('disbursements/{id}/beneficiary-receive', [\App\Http\Controllers\DisbursementController::class, 'beneficiaryReceive']);
    Route::get('disbursements/received', [\App\Http\Controllers\DisbursementController::class, 'receivedByBeneficiaries']);
    Route::get('my-disbursements', [\App\Http\Controllers\DisbursementController::class, 'myDisbursements']);
    
    // Authenticated user password update
    Route::put('user/password', [\App\Http\Controllers\Auth\UserPasswordController::class, 'update']);
    
    // Lifecycle: expire now and suspend access (client trigger when remaining hits 0)
    Route::post('subscriptions/expire-now', [\App\Http\Controllers\Api\AccessCheckController::class, 'checkExpirationAndSuspend']);

    // Enhanced Notification Routes
    Route::get('notifications', [\App\Http\Controllers\NotificationController::class, 'index']);
    Route::get('notifications/unread-count', [\App\Http\Controllers\NotificationController::class, 'unreadCount']);
    Route::get('notifications/recent', [\App\Http\Controllers\NotificationController::class, 'recent']);
    Route::get('notifications/statistics', [\App\Http\Controllers\NotificationController::class, 'statistics']);
    Route::post('notifications/{id}/read', [\App\Http\Controllers\NotificationController::class, 'markAsRead']);
    Route::post('notifications/mark-all-read', [\App\Http\Controllers\NotificationController::class, 'markAllAsRead']);
    Route::delete('notifications/{id}', [\App\Http\Controllers\NotificationController::class, 'destroy']);
    
    // Audit Log Routes (Finance, Director, Admin only)
    Route::get('audit-logs', [\App\Http\Controllers\AuditLogController::class, 'index']);
    Route::get('audit-logs/statistics', [\App\Http\Controllers\AuditLogController::class, 'statistics']);
    Route::get('audit-logs/filter-options', [\App\Http\Controllers\AuditLogController::class, 'filterOptions']);
    
    // Attendance Management Routes (Caseworker)
    Route::get('attendance', [\App\Http\Controllers\AttendanceController::class, 'index']);
    Route::get('attendance/beneficiaries', [\App\Http\Controllers\AttendanceController::class, 'getAssignedBeneficiaries']);
    Route::get('attendance/beneficiaries/{beneficiaryId}/monthly', [\App\Http\Controllers\AttendanceController::class, 'getBeneficiaryMonthlyAttendance']);
    Route::post('attendance/record', [\App\Http\Controllers\AttendanceController::class, 'recordAttendance']);
    Route::put('attendance/{id}', [\App\Http\Controllers\AttendanceController::class, 'updateAttendance']);
    
    // Liquidation Routes
    Route::get('beneficiary/liquidations', [\App\Http\Controllers\LiquidationController::class, 'index']);
    Route::post('beneficiary/liquidations', [\App\Http\Controllers\LiquidationController::class, 'store']);
    Route::get('beneficiary/disbursements/available', [\App\Http\Controllers\LiquidationController::class, 'availableDisbursements']);
    
    // Caseworker liquidation review (legacy - kept for backward compatibility)
    Route::get('caseworker/liquidations', [\App\Http\Controllers\LiquidationController::class, 'forCaseworker']);
    Route::post('liquidations/{id}/review', [\App\Http\Controllers\LiquidationController::class, 'review']);
    
    // Multi-level Liquidation Approval Workflow
    Route::get('liquidations/pending-approvals', [\App\Http\Controllers\LiquidationApprovalController::class, 'getPendingApprovals']);
    Route::get('liquidations/{id}/for-approval', [\App\Http\Controllers\LiquidationApprovalController::class, 'getLiquidationForApproval']);
    Route::get('liquidations/{id}/approval-history', [\App\Http\Controllers\LiquidationApprovalController::class, 'getApprovalHistory']);
    
    // Beneficiary submission for approval
    Route::post('liquidations/{id}/submit-for-approval', [\App\Http\Controllers\LiquidationApprovalController::class, 'submitForApproval']);
    
    // Caseworker approval/rejection
    Route::post('liquidations/{id}/caseworker-approve', [\App\Http\Controllers\LiquidationApprovalController::class, 'approveByCaseworker']);
    Route::post('liquidations/{id}/caseworker-reject', [\App\Http\Controllers\LiquidationApprovalController::class, 'rejectByCaseworker']);
    
    // Finance team approval/rejection
    Route::post('liquidations/{id}/finance-approve', [\App\Http\Controllers\LiquidationApprovalController::class, 'approveByFinance']);
    Route::post('liquidations/{id}/finance-reject', [\App\Http\Controllers\LiquidationApprovalController::class, 'rejectByFinance']);
    
    // Project director approval/rejection
    Route::post('liquidations/{id}/director-approve', [\App\Http\Controllers\LiquidationApprovalController::class, 'approveByDirector']);
    Route::post('liquidations/{id}/director-reject', [\App\Http\Controllers\LiquidationApprovalController::class, 'rejectByDirector']);
    
    // Receipt downloads
    Route::get('liquidations/{liquidationId}/receipts/{receiptId}/download', [\App\Http\Controllers\LiquidationController::class, 'downloadReceipt']);
    
    // Receipt image viewing (inline display)
    Route::get('liquidations/{liquidationId}/receipts/{receiptId}/view', [\App\Http\Controllers\LiquidationImageController::class, 'viewReceiptImage']);
    
    // Generate signed URL for receipt image
    Route::get('liquidations/{liquidationId}/receipts/{receiptId}/signed-url', [\App\Http\Controllers\LiquidationImageController::class, 'generateSignedUrl']);
    
    // Completed liquidations (fully approved cases)
    Route::get('liquidations/completed', [\App\Http\Controllers\LiquidationController::class, 'completedLiquidations']);
    
    // Download liquidation summary PDF
    Route::get('liquidations/{liquidationId}/download-summary', [\App\Http\Controllers\LiquidationController::class, 'downloadSummary']);
    
    
    
    // Analytics Routes (Admin/Director only)
    Route::get('analytics/dashboard', [\App\Http\Controllers\AnalyticsController::class, 'dashboard']);
    
    // Director-specific API endpoints
    Route::get('director/dashboard-data', [\App\Http\Controllers\DirectorController::class, 'dashboardData']); // Optimized: all data in one request
    Route::get('director/facility-overview', [\App\Http\Controllers\DirectorController::class, 'facilityOverview']);
    Route::get('director/pending-approvals', [\App\Http\Controllers\DirectorController::class, 'pendingApprovals']);
    Route::get('director/staff-performance', [\App\Http\Controllers\DirectorController::class, 'staffPerformance']);
    Route::get('director/facility-analytics', [\App\Http\Controllers\DirectorController::class, 'facilityAnalytics']);
    
    
    // Feedback/Review Routes
    Route::get('feedback', [\App\Http\Controllers\FeedbackController::class, 'index']); // Admin: all feedback
    Route::get('my-feedback', [\App\Http\Controllers\FeedbackController::class, 'myFeedback']); // User: own feedback
    Route::post('feedback', [\App\Http\Controllers\FeedbackController::class, 'store']); // Submit feedback
    Route::put('feedback/{id}', [\App\Http\Controllers\FeedbackController::class, 'update']); // Admin: update/respond
    Route::delete('feedback/{id}', [\App\Http\Controllers\FeedbackController::class, 'destroy']); // Admin: delete
    Route::get('feedback/statistics', [\App\Http\Controllers\FeedbackController::class, 'statistics']); // Admin: stats
    
    
    
    
    

});



// Public route for signed receipt image serving (no auth required)
Route::get('public/receipts/{liquidationId}/{receiptId}/image', [\App\Http\Controllers\LiquidationImageController::class, 'viewReceiptImagePublic'])
     ->name('receipt.image.public')
     ->middleware('signed');

// PayMongo webhook receiver (configure this URL in Dashboard -> Webhooks)
Route::post('webhooks/paymongo', [\App\Http\Controllers\Api\PayMongoController::class, 'webhook']);
// Alternate short endpoint: /api/webhook
Route::post('webhook', [\App\Http\Controllers\Api\PayMongoController::class, 'webhook']);
