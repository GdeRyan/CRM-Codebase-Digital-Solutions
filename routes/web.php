<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\OAuthController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\CompanyPicController;
use App\Http\Controllers\CompanyStatusController;
use App\Http\Controllers\ComplexityRateController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\MilestoneController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PipelineController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectFeatureController;
use App\Http\Controllers\ProposalController;
use App\Http\Controllers\RetentionController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SourceController;
use App\Http\Controllers\WhatsAppTemplateController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Halaman awal diarahkan ke dashboard.
Route::redirect('/', '/dashboard');

// Bahasa bisa diubah tanpa login.
Route::post('locale', [LocaleController::class, 'update'])->name('locale.update');

// Halaman login hanya untuk tamu.
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    // OAuth (placeholder — belum dikonfigurasi melalui env variabel)
    Route::get('login/google', [OAuthController::class, 'handle'])->name('login.google');
    Route::get('login/github', [OAuthController::class, 'handle'])->name('login.github');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

// Halaman error publik.
Route::get('403', fn () => Inertia::render('Errors/403'))->name('errors.403');
Route::get('404', fn () => Inertia::render('Errors/404'))->name('errors.404');

// Halaman aplikasi hanya untuk pengguna login.
Route::middleware('auth')->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('pipeline', PipelineController::class)->name('pipeline.index');

    Route::get('notifications', NotificationController::class)->name('notifications.index');

    Route::get('exports', [ExportController::class, 'index'])->name('exports.index');
    Route::get('exports/clients', [ExportController::class, 'clients'])->name('exports.clients');

    Route::get('settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile.update');
    Route::put('settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password.update');
    Route::put('settings/preferences', [SettingsController::class, 'updatePreferences'])->name('settings.preferences.update');
    Route::get('settings/sources', fn () => redirect()->route('settings.index', ['tab' => 'sources']))->name('sources.index');
    Route::post('settings/sources', [SourceController::class, 'store'])->name('sources.store');
    Route::put('settings/sources/{source}', [SourceController::class, 'update'])->name('sources.update');
    Route::delete('settings/sources/{source}', [SourceController::class, 'destroy'])->name('sources.destroy');
    Route::put('settings/complexity-rates/{complexityRate}', [ComplexityRateController::class, 'update'])
        ->name('settings.complexity-rates.update');
    Route::post('settings/whatsapp-templates', [WhatsAppTemplateController::class, 'store'])
        ->name('whatsapp-templates.store');
    Route::put('settings/whatsapp-templates/{whatsappTemplate}', [WhatsAppTemplateController::class, 'update'])
        ->name('whatsapp-templates.update');
    Route::delete('settings/whatsapp-templates/{whatsappTemplate}', [WhatsAppTemplateController::class, 'destroy'])
        ->name('whatsapp-templates.destroy');

    Route::post('clients/check-duplicate', [CompanyController::class, 'checkDuplicate'])
        ->name('clients.check-duplicate');

    Route::resource('clients', CompanyController::class)
        ->parameters(['clients' => 'company']);

    Route::patch('clients/{company}/status', [CompanyStatusController::class, 'update'])
        ->name('clients.status.update');

    Route::post('clients/{company}/pics', [CompanyPicController::class, 'store'])->name('pics.store');
    Route::put('pics/{pic}', [CompanyPicController::class, 'update'])->name('pics.update');
    Route::patch('pics/{pic}/primary', [CompanyPicController::class, 'primary'])->name('pics.primary');
    Route::delete('pics/{pic}', [CompanyPicController::class, 'destroy'])->name('pics.destroy');

    Route::resource('projects', ProjectController::class)
        ->only(['index', 'create', 'store', 'show']);

    Route::post('projects/{project}/features', [ProjectFeatureController::class, 'store'])
        ->name('project-features.store');
    Route::put('features/{feature}', [ProjectFeatureController::class, 'update'])
        ->name('project-features.update');
    Route::delete('features/{feature}', [ProjectFeatureController::class, 'destroy'])
        ->name('project-features.destroy');

    Route::get('follow-ups', [FollowUpController::class, 'index'])->name('follow-ups.index');
    Route::get('follow-ups/create', [FollowUpController::class, 'create'])->name('follow-ups.create');
    Route::post('follow-ups', [FollowUpController::class, 'store'])->name('follow-ups.store');
    Route::put('follow-ups/{followUp}', [FollowUpController::class, 'update'])->name('follow-ups.update');
    Route::delete('follow-ups/{followUp}', [FollowUpController::class, 'destroy'])->name('follow-ups.destroy');

    Route::get('proposals', [ProposalController::class, 'index'])->name('proposals.index');
    Route::get('proposals/create', [ProposalController::class, 'create'])->name('proposals.create');
    Route::post('proposals', [ProposalController::class, 'store'])->name('proposals.store');
    Route::put('proposals/{proposal}', [ProposalController::class, 'update'])->name('proposals.update');
    Route::patch('proposals/{proposal}/status', [ProposalController::class, 'updateStatus'])
        ->name('proposals.status.update');
    Route::delete('proposals/{proposal}', [ProposalController::class, 'destroy'])->name('proposals.destroy');
    Route::get('proposals/{proposal}/file', [ProposalController::class, 'file'])->name('proposals.file');
    Route::get('proposals/{proposal}/pdf', [ProposalController::class, 'pdf'])->name('proposals.pdf');

    Route::get('contracts', [ContractController::class, 'index'])->name('contracts.index');
    Route::get('contracts/create', [ContractController::class, 'create'])->name('contracts.create');
    Route::post('contracts', [ContractController::class, 'store'])->name('contracts.store');
    Route::get('contracts/{contract}', [ContractController::class, 'show'])->name('contracts.show');
    Route::put('contracts/{contract}', [ContractController::class, 'update'])->name('contracts.update');
    Route::patch('contracts/{contract}/status', [ContractController::class, 'updateStatus'])
        ->name('contracts.status.update');
    Route::delete('contracts/{contract}', [ContractController::class, 'destroy'])->name('contracts.destroy');
    Route::get('contracts/{contract}/file/{type}', [ContractController::class, 'file'])->name('contracts.file');
    Route::get('contracts/{contract}/pdf/{template}', [ContractController::class, 'pdf'])->name('contracts.pdf');

    Route::post('contracts/{contract}/milestones', [MilestoneController::class, 'store'])
        ->name('milestones.store');
    Route::put('milestones/{milestone}', [MilestoneController::class, 'update'])
        ->name('milestones.update');
    Route::delete('milestones/{milestone}', [MilestoneController::class, 'destroy'])
        ->name('milestones.destroy');

    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::put('payments/{payment}', [PaymentController::class, 'update'])->name('payments.update');
    Route::patch('payments/{payment}/verify', [PaymentController::class, 'verify'])
        ->name('payments.verify');
    Route::delete('payments/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');
    Route::get('payments/{payment}/proof', [PaymentController::class, 'proof'])->name('payments.proof');

    Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
    Route::post('invoices', [InvoiceController::class, 'store'])->name('invoices.store');
    Route::put('invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
    Route::patch('invoices/{invoice}/status', [InvoiceController::class, 'updateStatus'])
        ->name('invoices.status.update');
    Route::delete('invoices/{invoice}', [InvoiceController::class, 'destroy'])->name('invoices.destroy');
    Route::get('invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');

    Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');

    Route::get('retentions', [RetentionController::class, 'index'])->name('retentions.index');
    Route::get('retentions/create', [RetentionController::class, 'create'])->name('retentions.create');
    Route::post('retentions', [RetentionController::class, 'store'])->name('retentions.store');
    Route::put('retentions/{retention}', [RetentionController::class, 'update'])->name('retentions.update');
    Route::delete('retentions/{retention}', [RetentionController::class, 'destroy'])->name('retentions.destroy');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});
