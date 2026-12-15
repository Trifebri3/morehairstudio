<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\DashboardController;


Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::delete('/bookings/{id}', [DashboardController::class, 'destroyBooking'])->name('bookings.destroy');
    Route::get('/outlets', [\App\Http\Controllers\Admin\OutletController::class, 'index'])->name('outlets');
    Route::post('/outlets', [\App\Http\Controllers\Admin\OutletController::class, 'store'])->name('outlets.store');
    Route::put('/outlets/{id}', [\App\Http\Controllers\Admin\OutletController::class, 'update'])->name('outlets.update');
    Route::post('/outlets/{id}/toggle', [\App\Http\Controllers\Admin\OutletController::class, 'toggleStatus'])->name('outlets.toggle');
    Route::get('/services', [\App\Http\Controllers\Admin\AdminPanelController::class, 'services'])->name('services');
    Route::post('/services', [\App\Http\Controllers\Admin\AdminPanelController::class, 'storeService'])->name('services.store');
    Route::put('/services/{id}', [\App\Http\Controllers\Admin\AdminPanelController::class, 'updateService'])->name('services.update');
    Route::post('/services/{id}/toggle', [\App\Http\Controllers\Admin\AdminPanelController::class, 'toggleServiceStatus'])->name('services.toggle');
    Route::post('/categories', [\App\Http\Controllers\Admin\AdminPanelController::class, 'storeCategory'])->name('categories.store');
    Route::put('/categories/{id}', [\App\Http\Controllers\Admin\AdminPanelController::class, 'updateCategory'])->name('categories.update');
    Route::delete('/categories/{id}', [\App\Http\Controllers\Admin\AdminPanelController::class, 'deleteCategory'])->name('categories.delete');

    Route::get('/stylists', [\App\Http\Controllers\Admin\AdminPanelController::class, 'stylists'])->name('stylists');
    Route::get('/stylists/template', [\App\Http\Controllers\Admin\AdminPanelController::class, 'downloadStylistTemplate'])->name('stylists.template');
    Route::get('/stylists/export', [\App\Http\Controllers\Admin\AdminPanelController::class, 'exportStylists'])->name('stylists.export');
    Route::post('/stylists/import', [\App\Http\Controllers\Admin\AdminPanelController::class, 'importStylists'])->name('stylists.import');
    Route::post('/stylists', [\App\Http\Controllers\Admin\AdminPanelController::class, 'storeStylist'])->name('stylists.store');
    Route::put('/stylists/{id}', [\App\Http\Controllers\Admin\AdminPanelController::class, 'updateStylist'])->name('stylists.update');
    Route::post('/stylists/{id}/toggle', [\App\Http\Controllers\Admin\AdminPanelController::class, 'toggleStylistStatus'])->name('stylists.toggle');
    Route::delete('/stylists/{id}', [\App\Http\Controllers\Admin\AdminPanelController::class, 'deleteStylist'])->name('stylists.delete');

    Route::resource('users', \App\Http\Controllers\Admin\UserController::class);

    Route::get('/customers', [\App\Http\Controllers\Admin\AdminPanelController::class, 'customers'])->name('customers');
    Route::post('/customers', [\App\Http\Controllers\Admin\AdminPanelController::class, 'storeCustomer'])->name('customers.store');
    Route::put('/customers/{id}', [\App\Http\Controllers\Admin\AdminPanelController::class, 'updateCustomer'])->name('customers.update');
    Route::delete('/customers/{id}', [\App\Http\Controllers\Admin\AdminPanelController::class, 'deleteCustomer'])->name('customers.delete');

    Route::get('/promotions', [\App\Http\Controllers\Admin\AdminPanelController::class, 'promotions'])->name('promotions');
    Route::post('/promotions', [\App\Http\Controllers\Admin\AdminPanelController::class, 'storePromotion'])->name('promotions.store');
    Route::put('/promotions/{id}', [\App\Http\Controllers\Admin\AdminPanelController::class, 'updatePromotion'])->name('promotions.update');
    Route::delete('/promotions/{id}', [\App\Http\Controllers\Admin\AdminPanelController::class, 'deletePromotion'])->name('promotions.delete');

    Route::get('/crm', [\App\Http\Controllers\Admin\AdminPanelController::class, 'crm'])->name('crm');
    Route::get('/crm/export', [\App\Http\Controllers\Admin\AdminPanelController::class, 'exportCrm'])->name('crm.export');
    Route::get('/whatsapp-logs', [\App\Http\Controllers\Admin\AdminPanelController::class, 'whatsappLogs'])->name('whatsapp-logs');

    Route::get('/cms', [\App\Http\Controllers\Admin\AdminPanelController::class, 'cms'])->name('cms');
    Route::post('/cms', [\App\Http\Controllers\Admin\AdminPanelController::class, 'updateCms'])->name('cms.update');

    Route::get('/seo', [\App\Http\Controllers\Admin\AdminPanelController::class, 'seo'])->name('seo');
    Route::post('/seo', [\App\Http\Controllers\Admin\AdminPanelController::class, 'storeSeo'])->name('seo.store');
    Route::put('/seo/{id}', [\App\Http\Controllers\Admin\AdminPanelController::class, 'updateSeo'])->name('seo.update');
    Route::delete('/seo/{id}', [\App\Http\Controllers\Admin\AdminPanelController::class, 'deleteSeo'])->name('seo.delete');

    Route::get('/analytics', [\App\Http\Controllers\Admin\AdminPanelController::class, 'analytics'])->name('analytics');
    Route::get('/analytics/export', [\App\Http\Controllers\Admin\AdminPanelController::class, 'exportAnalytics'])->name('analytics.export');
    
    Route::get('/settings', [\App\Http\Controllers\Admin\AdminPanelController::class, 'settings'])->name('settings');
    Route::post('/settings', [\App\Http\Controllers\Admin\AdminPanelController::class, 'updateSettings'])->name('settings.update');

    Route::get('/pos', [\App\Http\Controllers\Admin\PosController::class, 'index'])->name('pos');
    Route::get('/pos/booking/{id}', [\App\Http\Controllers\Admin\PosController::class, 'getBooking'])->name('pos.booking');
    Route::post('/pos/checkout', [\App\Http\Controllers\Admin\PosController::class, 'checkout'])->name('pos.checkout');

    Route::get('/transactions', [\App\Http\Controllers\Admin\AdminPanelController::class, 'transactions'])->name('transactions');
    Route::post('/transactions/booking/{id}/send-wa/{stage}', [\App\Http\Controllers\Admin\AdminPanelController::class, 'sendBookingWhatsAppStage'])->name('transactions.booking.send-wa');
    Route::post('/transactions/booking/{id}/lifecycle/{action}', [\App\Http\Controllers\Admin\AdminPanelController::class, 'recordBookingLifecycle'])->name('transactions.booking.lifecycle');
    Route::post('/transactions/{id}/refund', [\App\Http\Controllers\Admin\AdminPanelController::class, 'refundTransaction'])->name('transactions.refund');
    Route::get('/whatsapp', [\App\Http\Controllers\Admin\WhatsAppController::class, 'index'])->name('whatsapp');
    Route::post('/whatsapp/toggle', [\App\Http\Controllers\Admin\WhatsAppController::class, 'toggleChannel'])->name('whatsapp.toggle');
    Route::post('/whatsapp/switch/{provider}', [\App\Http\Controllers\Admin\WhatsAppController::class, 'switchProvider'])->name('whatsapp.switch');
    Route::post('/whatsapp/config/cloud', [\App\Http\Controllers\Admin\WhatsAppController::class, 'saveCloudConfig'])->name('whatsapp.config.cloud');
    Route::post('/whatsapp/config/fonnte', [\App\Http\Controllers\Admin\WhatsAppController::class, 'saveFonnteConfig'])->name('whatsapp.config.fonnte');
    Route::post('/whatsapp/test/{provider}', [\App\Http\Controllers\Admin\WhatsAppController::class, 'testConnection'])->name('whatsapp.test');
    Route::post('/whatsapp/template', [\App\Http\Controllers\Admin\WhatsAppController::class, 'createTemplate'])->name('whatsapp.template.create');
    Route::delete('/whatsapp/template/{id}', [\App\Http\Controllers\Admin\WhatsAppController::class, 'deleteTemplate'])->name('whatsapp.template.delete');
    Route::post('/whatsapp/automation', [\App\Http\Controllers\Admin\WhatsAppController::class, 'createAutomation'])->name('whatsapp.automation.create');
    Route::delete('/whatsapp/automation/{id}', [\App\Http\Controllers\Admin\WhatsAppController::class, 'deleteAutomation'])->name('whatsapp.automation.delete');
    Route::post('/whatsapp/send/single', [\App\Http\Controllers\Admin\WhatsAppController::class, 'sendSingleMessage'])->name('whatsapp.send.single');
    Route::post('/whatsapp/send/bulk', [\App\Http\Controllers\Admin\WhatsAppController::class, 'sendBulkMessage'])->name('whatsapp.send.bulk');
    Route::post('/whatsapp/import', [\App\Http\Controllers\Admin\WhatsAppController::class, 'importContacts'])->name('whatsapp.import');

    Route::get('/email', [\App\Http\Controllers\Admin\EmailController::class, 'index'])->name('email');
    Route::post('/email/toggle', [\App\Http\Controllers\Admin\EmailController::class, 'toggleChannel'])->name('email.toggle');
    Route::post('/email/config', [\App\Http\Controllers\Admin\EmailController::class, 'saveConfig'])->name('email.config');
    Route::post('/email/template', [\App\Http\Controllers\Admin\EmailController::class, 'createTemplate'])->name('email.template');
    Route::delete('/email/template/{id}', [\App\Http\Controllers\Admin\EmailController::class, 'deleteTemplate'])->name('email.delete-template');
    Route::post('/email/test', [\App\Http\Controllers\Admin\EmailController::class, 'sendTestEmail'])->name('email.test');

    // Database Research & Intelligence
    Route::get('/database-research', [\App\Http\Controllers\Admin\DatabaseResearchController::class, 'index'])->name('database-research');
    Route::post('/database-research/query', [\App\Http\Controllers\Admin\DatabaseResearchController::class, 'runQuery'])->name('database-research.query');
    Route::get('/database-research/export', [\App\Http\Controllers\Admin\DatabaseResearchController::class, 'export'])->name('database-research.export');

    // Database Backup & Disaster Recovery
    Route::get('/database-backup', [\App\Http\Controllers\Admin\DatabaseBackupController::class, 'index'])->name('database-backup');
    Route::post('/database-backup/create', [\App\Http\Controllers\Admin\DatabaseBackupController::class, 'create'])->name('database-backup.create');
    Route::get('/database-backup/download/{filename}', [\App\Http\Controllers\Admin\DatabaseBackupController::class, 'download'])->name('database-backup.download');
    Route::delete('/database-backup/{filename}', [\App\Http\Controllers\Admin\DatabaseBackupController::class, 'destroy'])->name('database-backup.destroy');
    Route::post('/database-backup/restore', [\App\Http\Controllers\Admin\DatabaseBackupController::class, 'restore'])->name('database-backup.restore');

    // Hidden IT Technical Diagnostics & Isolated Sandbox Console (Super Admin Only)
    Route::prefix('_it-console')->name('it-console.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\ItConsoleController::class, 'index'])->name('index');
        Route::get('/enter', [\App\Http\Controllers\Admin\ItConsoleController::class, 'enterItMode'])->name('enter');
        Route::get('/exit', [\App\Http\Controllers\Admin\ItConsoleController::class, 'exitItMode'])->name('exit');
        Route::post('/whatsapp/probe', [\App\Http\Controllers\Admin\ItConsoleController::class, 'probeWhatsApp'])->name('whatsapp.probe');
        Route::post('/whatsapp/test', [\App\Http\Controllers\Admin\ItConsoleController::class, 'sendWhatsAppTest'])->name('whatsapp.test');
        Route::post('/eticket/test', [\App\Http\Controllers\Admin\ItConsoleController::class, 'sendEticketTest'])->name('eticket.test');
        Route::post('/system/probe', [\App\Http\Controllers\Admin\ItConsoleController::class, 'probeSystem'])->name('system.probe');
        Route::post('/backup/run', [\App\Http\Controllers\Admin\ItConsoleController::class, 'runBackupNow'])->name('backup.run');
        Route::post('/report/daily', [\App\Http\Controllers\Admin\ItConsoleController::class, 'sendDailyReportNow'])->name('report.daily');
        Route::post('/report/incident-test', [\App\Http\Controllers\Admin\ItConsoleController::class, 'sendIncidentTestNow'])->name('report.incident-test');
        Route::get('/security-events', [\App\Http\Controllers\Admin\ItConsoleController::class, 'securityEvents'])->name('security-events');
        Route::get('/activity-logs', [\App\Http\Controllers\Admin\ItConsoleController::class, 'activityLogs'])->name('activity-logs');
        Route::get('/telemetry', [\App\Http\Controllers\Admin\ItConsoleController::class, 'telemetryData'])->name('telemetry');
        Route::post('/smtp/probe', [\App\Http\Controllers\Admin\ItConsoleController::class, 'probeSmtp'])->name('smtp.probe');
        Route::post('/smtp/test', [\App\Http\Controllers\Admin\ItConsoleController::class, 'sendSmtpTest'])->name('smtp.test');
        Route::get('/logs', [\App\Http\Controllers\Admin\ItConsoleController::class, 'readLogs'])->name('logs');
    });
});
