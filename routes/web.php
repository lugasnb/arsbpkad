<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// Redirect root to login
Route::get('/', function () {
    return redirect()->route('login');
});

// Authenticated Routes
Route::middleware('auth')->group(function () {
    
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // ========================================
    // ADMIN ONLY ROUTES
    // ========================================
    Route::middleware(['role:admin'])->prefix('admin')->name('admin.')->group(function () {
        
        // User Management
        Route::resource('users', \App\Http\Controllers\Admin\UserController::class);
        
        // Department Management
        Route::resource('departments', \App\Http\Controllers\Admin\DepartmentController::class);
        
        // Mail Type Management
        Route::resource('mail-types', \App\Http\Controllers\Admin\MailTypeController::class);
        
        // Settings
        Route::get('settings', function () {
            return view('admin.settings.index');
        })->name('settings');
    });

    // ========================================
    // ADMIN & KEPALA BAGIAN ROUTES
    // ========================================
    Route::middleware(['role:admin,kepala_bagian'])->prefix('approvals')->name('approvals.')->group(function () {
        
        // Outgoing Mail Approvals
        Route::get('outgoing-mails', function () {
            $outgoingMails = \App\Models\OutgoingMail::with(['creator', 'mailType'])
                ->where('status', 'pending_approval')
                ->orderBy('created_at', 'desc')
                ->paginate(20);
            
            return view('approvals.outgoing-mails', compact('outgoingMails'));
        })->name('outgoing-mails');
        
        Route::post('outgoing-mails/{outgoingMail}/approve', function ($id) {
            $mail = \App\Models\OutgoingMail::findOrFail($id);
            $mail->approve(auth()->user());
            
            return redirect()->back()->with('success', 'Surat berhasil disetujui!');
        })->name('outgoing-mails.approve');
        
        Route::post('outgoing-mails/{outgoingMail}/reject', function ($id) {
            $mail = \App\Models\OutgoingMail::findOrFail($id);
            $mail->updateStatus('draft', auth()->user(), 'Surat ditolak');
            
            return redirect()->back()->with('success', 'Surat ditolak!');
        })->name('outgoing-mails.reject');
    });

    // ========================================
    // ALL AUTHENTICATED USERS ROUTES
    // ========================================
    
    // Incoming Mails (Surat Masuk)
    Route::resource('incoming-mails', \App\Http\Controllers\IncomingMailController::class);

    // Outgoing Mails (Surat Keluar)
    Route::resource('outgoing-mails', \App\Http\Controllers\OutgoingMailController::class);

    // Dispositions
    Route::prefix('dispositions')->name('dispositions.')->group(function () {
        Route::get('/', [\App\Http\Controllers\DispositionController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\DispositionController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\DispositionController::class, 'store'])->name('store');
        Route::get('/{disposition}', [\App\Http\Controllers\DispositionController::class, 'show'])->name('show');
        Route::post('/{disposition}/respond', [\App\Http\Controllers\DispositionController::class, 'respond'])->name('respond');
        Route::post('/{disposition}/complete', [\App\Http\Controllers\DispositionController::class, 'complete'])->name('complete');
    });

    // Reports
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/incoming-mails', [\App\Http\Controllers\ReportController::class, 'incomingMails'])->name('incoming-mails');
        Route::get('/outgoing-mails', [\App\Http\Controllers\ReportController::class, 'outgoingMails'])->name('outgoing-mails');
        Route::get('/dispositions', [\App\Http\Controllers\ReportController::class, 'dispositions'])->name('dispositions');
        Route::get('/export-pdf', [\App\Http\Controllers\ReportController::class, 'exportPdf'])->name('export-pdf');
        Route::get('/export-excel', [\App\Http\Controllers\ReportController::class, 'exportExcel'])->name('export-excel');
    });

    // Archive & Search
    Route::prefix('archives')->name('archives.')->group(function () {
        Route::get('/', [\App\Http\Controllers\ArchiveController::class, 'index'])->name('index');
        Route::get('/search', [\App\Http\Controllers\ArchiveController::class, 'search'])->name('search');
    });
});

require __DIR__.'/auth.php';