<?php

use App\Http\Controllers\Approval\ApprovalRequestController;
use App\Http\Controllers\Audit\AuditLogController;
use App\Http\Controllers\Auth\ChangePasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\Billing\InvoiceController;
use App\Http\Controllers\Billing\PaymentController;
use App\Http\Controllers\Booking\BookingController;
use App\Http\Controllers\Customer\CustomerController;
use App\Http\Controllers\Customer\ImportController;
use App\Http\Controllers\Customer\VehicleController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Inventory\GoodsReceiptController;
use App\Http\Controllers\Inventory\SparepartController;
use App\Http\Controllers\Inventory\StockAdjustmentController;
use App\Http\Controllers\Inventory\StockBalanceController;
use App\Http\Controllers\Inventory\StockImportController;
use App\Http\Controllers\Inventory\StockOpnameController;
use App\Http\Controllers\Inventory\SupplierController;
use App\Http\Controllers\PublicBookingController;
use App\Http\Controllers\PublicServiceController;
use App\Http\Controllers\Reporting\ReportingController;
use App\Http\Controllers\Service\AssignMechanicsController;
use App\Http\Controllers\Service\CancelWorkOrderController;
use App\Http\Controllers\Service\CheckInController;
use App\Http\Controllers\Service\ComplaintController;
use App\Http\Controllers\Service\CustomerDecisionController;
use App\Http\Controllers\Service\DeliveryController;
use App\Http\Controllers\Service\EstimateController;
use App\Http\Controllers\Service\EstimateRevisionController;
use App\Http\Controllers\Service\InspectionController;
use App\Http\Controllers\Service\PartIssueConfirmController;
use App\Http\Controllers\Service\PartIssueController;
use App\Http\Controllers\Service\QualityControlController;
use App\Http\Controllers\Service\ResumeFromWaitingForPartsController;
use App\Http\Controllers\Service\ServiceController;
use App\Http\Controllers\Service\StockShortageController;
use App\Http\Controllers\Service\WorkOrderController;
use App\Http\Controllers\Service\WorkOrderListController;
use App\Http\Controllers\Service\WorkOrderProgressController;
use App\Http\Controllers\Settings\BusinessCalendarController;
use App\Http\Controllers\Settings\RoleController;
use App\Http\Controllers\Settings\SettingController;
use App\Http\Controllers\Settings\UserController;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/
Route::get('/public/services', [PublicServiceController::class, 'index'])->name('public.services');
Route::get('/public/slots', [PublicBookingController::class, 'slots'])->name('public.slots');
Route::post('/public/bookings', [PublicBookingController::class, 'store'])->name('public.bookings.store');

// Halaman publik (tanpa login)
Route::get('/booking', function () {
    $services = DB::table('services')
        ->where('is_active', true)
        ->orderBy('code')
        ->get();
    $settings = Settings::forBranch('00000000-0000-0000-0000-000000000001');
    $whatsapp = $settings->publicWhatsappNumber();
    $weeklyHours = $settings->weeklyHours();

    return view('public.booking', compact('services', 'whatsapp', 'weeklyHours'));
})->name('public.booking');

Route::get('/booking/{booking_no}', function ($booking_no) {
    $branchId = '00000000-0000-0000-0000-000000000001';
    $booking = DB::table('bookings')
        ->where('branch_id', $branchId)
        ->where('booking_no', $booking_no)
        ->first();

    if (! $booking) {
        abort(404);
    }

    return view('public.booking_confirm', compact('booking'));
})->name('public.booking.confirm');

/*
|--------------------------------------------------------------------------
| Auth Routes
|--------------------------------------------------------------------------
*/
Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.post');
Route::post('/logout', [LogoutController::class, 'logout'])->name('logout');
Route::get('/password/change', [ChangePasswordController::class, 'show'])->name('password.change');
Route::post('/password/change', [ChangePasswordController::class, 'update'])->name('password.change.post');

/*
|--------------------------------------------------------------------------
| Protected Routes (require auth)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');

    // Settings
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');

    // Users (Owner only)
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/roles', [UserController::class, 'syncRoles'])->name('users.roles.sync');
    Route::post('/users/{user}/reset-password', [UserController::class, 'resetPassword'])->name('users.reset-password');

    // Roles
    Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');

    // Approval requests
    Route::get('/approval-requests', [ApprovalRequestController::class, 'index'])->name('approval-requests.index');
    Route::post('/approval-requests/{request}/decide', [ApprovalRequestController::class, 'decide'])->name('approval-requests.decide');

    // Audit logs (Owner only)
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    // Services
    Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
    Route::get('/services/create', [ServiceController::class, 'create'])->name('services.create');
    Route::post('/services', [ServiceController::class, 'store'])->name('services.store');
    Route::get('/services/{service}/edit', [ServiceController::class, 'edit'])->name('services.edit');
    Route::patch('/services/{service}', [ServiceController::class, 'update'])->name('services.update');
    Route::patch('/services/{service}/deactivate', [ServiceController::class, 'deactivate'])->name('services.deactivate');

    // Customers
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::get('/customers/create', [CustomerController::class, 'create'])->name('customers.create');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])->name('customers.show');
    Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])->name('customers.edit');
    Route::patch('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::patch('/customers/{customer}/deactivate', [CustomerController::class, 'deactivate'])->name('customers.deactivate');

    // Vehicles
    Route::get('/vehicles/create', [VehicleController::class, 'create'])->name('vehicles.create');
    Route::post('/vehicles', [VehicleController::class, 'store'])->name('vehicles.store');
    Route::get('/vehicles/{vehicle}/edit', [VehicleController::class, 'edit'])->name('vehicles.edit');
    Route::patch('/vehicles/{vehicle}', [VehicleController::class, 'update'])->name('vehicles.update');
    Route::patch('/vehicles/{vehicle}/deactivate', [VehicleController::class, 'deactivate'])->name('vehicles.deactivate');
    Route::patch('/vehicles/{vehicle}/transfer', [VehicleController::class, 'transfer'])->name('vehicles.transfer');

    // Import pelanggan (SET-07)
    Route::post('/imports/customers', [ImportController::class, 'importCustomers'])->name('imports.customers');

    // Business calendar (SET-02)
    Route::get('/settings/calendar', [BusinessCalendarController::class, 'index'])->name('settings.calendar');
    Route::post('/settings/calendar', [BusinessCalendarController::class, 'update'])->name('settings.calendar.update');

    // Bookings (E3)
    Route::get('/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/bookings/create', [BookingController::class, 'create'])->name('bookings.create');
    Route::post('/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::patch('/bookings/{booking}', [BookingController::class, 'update'])->name('bookings.update');
    Route::patch('/bookings/{booking}/transition', [BookingController::class, 'transition'])->name('bookings.transition');

    // Inventory - Stok Intis Standalone (E6.1)
    Route::get('/inventory', [StockBalanceController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/create', [SparepartController::class, 'create'])->name('inventory.create');
    Route::post('/inventory', [SparepartController::class, 'store'])->name('inventory.store');
    Route::get('/inventory/{sparepart}/edit', [SparepartController::class, 'edit'])->name('inventory.edit');
    Route::patch('/inventory/{sparepart}', [SparepartController::class, 'update'])->name('inventory.update');
    Route::patch('/inventory/{sparepart}/deactivate', [SparepartController::class, 'deactivate'])->name('inventory.deactivate');
    Route::get('/inventory/import', [StockImportController::class, 'create'])->name('inventory.import.create');
    Route::post('/inventory/import', [StockImportController::class, 'store'])->name('inventory.import.store');

    // Penerimaan barang
    Route::get('/inventory/goods-receipt', [GoodsReceiptController::class, 'index'])->name('inventory.goods-receipt.index');
    Route::get('/inventory/goods-receipt/create', [GoodsReceiptController::class, 'create'])->name('inventory.goods-receipt.create');
    Route::post('/inventory/goods-receipt', [GoodsReceiptController::class, 'store'])->name('inventory.goods-receipt.store');
    Route::patch('/inventory/goods-receipt/{receipt}/confirm', [GoodsReceiptController::class, 'confirm'])->name('inventory.goods-receipt.confirm');

    // Penyesuaian stok
    Route::get('/inventory/adjustment', [StockAdjustmentController::class, 'index'])->name('inventory.adjustment.index');
    Route::get('/inventory/adjustment/create', [StockAdjustmentController::class, 'create'])->name('inventory.adjustment.create');
    Route::post('/inventory/adjustment', [StockAdjustmentController::class, 'store'])->name('inventory.adjustment.store');
    Route::patch('/inventory/adjustment/{id}/apply', [StockAdjustmentController::class, 'apply'])->name('inventory.adjustment.apply');

    // Stock opname
    Route::get('/inventory/opname', [StockOpnameController::class, 'index'])->name('inventory.opname.index');
    Route::get('/inventory/opname/create', [StockOpnameController::class, 'create'])->name('inventory.opname.create');
    Route::post('/inventory/opname', [StockOpnameController::class, 'store'])->name('inventory.opname.store');
    Route::get('/inventory/opname/{opname}', [StockOpnameController::class, 'show'])->name('inventory.opname.show');
    Route::patch('/inventory/opname/{opname}/count', [StockOpnameController::class, 'count'])->name('inventory.opname.count');
    Route::patch('/inventory/opname/{opname}/review', [StockOpnameController::class, 'review'])->name('inventory.opname.review');
    Route::patch('/inventory/opname/{opname}/post', [StockOpnameController::class, 'post'])->name('inventory.opname.post');
    Route::patch('/inventory/opname/{opname}/cancel', [StockOpnameController::class, 'cancel'])->name('inventory.opname.cancel');

    // Supplier
    Route::get('/inventory/supplier', [SupplierController::class, 'index'])->name('inventory.supplier.index');
    Route::get('/inventory/supplier/create', [SupplierController::class, 'create'])->name('inventory.supplier.create');
    Route::post('/inventory/supplier', [SupplierController::class, 'store'])->name('inventory.supplier.store');
    Route::patch('/inventory/supplier/{supplier}/deactivate', [SupplierController::class, 'deactivate'])->name('inventory.supplier.deactivate');

    // Check-in, Inspeksi, Estimasi, Work Order (E4)
    Route::get('/service/checkin', [CheckInController::class, 'create'])->name('service.checkin.create');
    Route::post('/service/checkin', [CheckInController::class, 'store'])->name('service.checkin.store');

    Route::get('/service/work-orders', [WorkOrderController::class, 'index'])->name('service.work-orders.index');
    Route::get('/service/work-orders/{work_order}', [WorkOrderController::class, 'show'])->name('service.work-orders.show');
    Route::patch('/service/work-orders/{work_order}/assign', [WorkOrderController::class, 'assignMechanics'])->name('service.work-orders.assign');
    Route::patch('/service/work-orders/{work_order}/transition', [WorkOrderController::class, 'transition'])->name('service.work-orders.transition');

    Route::get('/service/work-orders/{work_order}/inspection', [InspectionController::class, 'create'])->name('service.inspection.create');
    Route::post('/service/work-orders/{work_order}/inspection', [InspectionController::class, 'store'])->name('service.inspection.store');

    Route::get('/service/work-orders/{work_order}/estimate', [EstimateController::class, 'create'])->name('service.estimate.create');
    Route::post('/service/work-orders/{work_order}/estimate', [EstimateController::class, 'store'])->name('service.estimate.store');
    Route::patch('/service/estimates/{estimate}/items', [EstimateController::class, 'updateItems'])->name('service.estimate.items');
    Route::patch('/service/work-orders/{work_order}/estimate/{estimate}/send', [EstimateController::class, 'send'])->name('service.estimate.send');

    Route::get('/service/work-orders/{work_order}/estimate/{estimate}/revise', [EstimateRevisionController::class, 'create'])->name('service.estimate.revise');
    Route::post('/service/work-orders/{work_order}/estimate/{estimate}/revise', [EstimateRevisionController::class, 'store'])->name('service.estimate.revise.store');

    Route::get('/service/work-orders/{work_order}/estimate/{estimate}/decision', [CustomerDecisionController::class, 'create'])->name('service.decision.create');
    Route::post('/service/work-orders/{work_order}/estimate/{estimate}/decision', [CustomerDecisionController::class, 'store'])->name('service.decision.store');

    // Work Order Progres, QC, Delivery, Cancel, Complaint (E5)
    Route::get('/service/work-orders/list', [WorkOrderListController::class, 'index'])->name('service.work-orders.list');

    Route::get('/service/work-orders/{work_order}/assign/create', [AssignMechanicsController::class, 'create'])->name('service.work-orders.assign.create');
    Route::post('/service/work-orders/{work_order}/assign', [AssignMechanicsController::class, 'store'])->name('service.work-orders.assign.store');

    Route::post('/service/work-orders/{work_order}/progress/start', [WorkOrderProgressController::class, 'start'])->name('service.work-orders.progress.start');
    Route::patch('/service/work-orders/{work_order}/progress/item-done/{item}', [WorkOrderProgressController::class, 'markItemDone'])->name('service.work-orders.progress.item-done');
    Route::post('/service/work-orders/{work_order}/progress/additional-finding', [WorkOrderProgressController::class, 'reportAdditionalFinding'])->name('service.work-orders.progress.additional-finding');

    Route::get('/service/work-orders/{work_order}/qc', [QualityControlController::class, 'create'])->name('service.qc.create');
    Route::post('/service/work-orders/{work_order}/qc', [QualityControlController::class, 'store'])->name('service.qc.store');

    Route::get('/service/work-orders/{work_order}/delivery', [DeliveryController::class, 'create'])->name('service.delivery.create');
    Route::post('/service/work-orders/{work_order}/delivery', [DeliveryController::class, 'store'])->name('service.delivery.store');

    Route::get('/service/work-orders/{work_order}/cancel/create', [CancelWorkOrderController::class, 'create'])->name('service.work-orders.cancel.create');
    Route::post('/service/work-orders/{work_order}/cancel', [CancelWorkOrderController::class, 'store'])->name('service.work-orders.cancel.store');

    Route::post('/service/work-orders/{work_order}/resume', [ResumeFromWaitingForPartsController::class, 'store'])->name('service.work-orders.resume');

    Route::get('/service/complaints', [ComplaintController::class, 'index'])->name('service.complaints.index');
    Route::get('/service/work-orders/{work_order}/complaint/create', [ComplaintController::class, 'create'])->name('service.complaint.create');
    Route::post('/service/work-orders/{work_order}/complaint', [ComplaintController::class, 'store'])->name('service.complaint.store');

    // Stok Integrasi WO (E6.2)
    Route::get('/service/work-orders/{work_order}/part-issues', [PartIssueController::class, 'index'])->name('service.part-issue.index');
    Route::post('/service/work-orders/{work_order}/part-issues', [PartIssueController::class, 'store'])->name('service.part-issue.store');

    Route::get('/service/part-issues/confirm', [PartIssueConfirmController::class, 'index'])->name('service.part-issue.confirm.index');
    Route::post('/service/part-issues/{issue}/confirm', [PartIssueConfirmController::class, 'confirm'])->name('service.part-issue.confirm');

    Route::get('/service/stock-shortage', [StockShortageController::class, 'index'])->name('service.stock-shortage.index');

    // Invoice dan pembayaran (E7)
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');

    Route::post('/invoices/{invoice}/payments', [PaymentController::class, 'store'])->name('invoices.payments.store');
    Route::post('/payments/{payment}/void-request', [PaymentController::class, 'requestVoid'])->name('payments.void-request');
    Route::post('/invoices/{invoice}/cancel-request', [PaymentController::class, 'requestCancel'])->name('invoices.cancel-request');

    // Dasbor dan laporan (E8)
    Route::get('/reports/dashboard', [ReportingController::class, 'dashboard'])->name('reports.dashboard');
    Route::get('/reports/revenue', [ReportingController::class, 'revenue'])->name('reports.revenue');
    Route::get('/reports/stock', [ReportingController::class, 'stock'])->name('reports.stock');
    Route::get('/reports/service', [ReportingController::class, 'service'])->name('reports.service');
    Route::get('/reports/{type}.csv', [ReportingController::class, 'exportCsv'])->name('reports.csv');
});
