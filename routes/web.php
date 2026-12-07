<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\InteractionLogController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\CatalogItemController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ContentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EvaluationController;
use App\Http\Controllers\GenerationController;
use App\Http\Controllers\ResearchResultsController;
use App\Http\Controllers\TargetAudienceController;
use Illuminate\Support\Facades\Route;

// ---------- Acceso ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.attempt');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::get('/panel', DashboardController::class)->name('dashboard');

    // ---------- Perfil de la PYME (solo gestor PYME) ----------
    Route::middleware('role:pyme_manager')->group(function () {
        Route::get('/empresa', [CompanyController::class, 'edit'])->name('company.edit');
        Route::put('/empresa', [CompanyController::class, 'update'])->name('company.update');

        Route::middleware('company')->group(function () {
            Route::resource('publicos', TargetAudienceController::class)
                ->parameters(['publicos' => 'audience'])->except('show')->names('audiences');
            Route::resource('catalogo', CatalogItemController::class)
                ->parameters(['catalogo' => 'item'])->except('show')->names('catalog');
            Route::resource('campanas', CampaignController::class)
                ->parameters(['campanas' => 'campaign'])->except('show')->names('campaigns');

            Route::post('/versiones/{version}/aprobar', [ContentController::class, 'approve'])->name('versions.approve');
            Route::post('/versiones/{version}/descartar', [ContentController::class, 'discard'])->name('versions.discard');
        });
    });

    // ---------- Generación y contenidos (gestor PYME y creador de contenido) ----------
    Route::middleware(['role:pyme_manager,content_creator', 'company'])->group(function () {
        Route::get('/generar', [GenerationController::class, 'create'])->name('generate.create');
        Route::post('/generar', [GenerationController::class, 'store'])->middleware('throttle:ai-generation')->name('generate.store');

        Route::get('/contenidos', [ContentController::class, 'index'])->name('contents.index');
        Route::get('/contenidos/{contentRequest}', [ContentController::class, 'show'])->name('contents.show');
        Route::post('/contenidos/{contentRequest}/versiones', [ContentController::class, 'storeVersion'])->name('contents.versions.store');
        Route::post('/contenidos/{contentRequest}/regenerar', [GenerationController::class, 'regenerate'])
            ->middleware('throttle:ai-generation')->name('contents.regenerate');
    });

    // ---------- Evaluación ciega (evaluador) ----------
    Route::middleware('role:evaluator')->group(function () {
        Route::get('/evaluacion', [EvaluationController::class, 'index'])->name('evaluations.index');
        Route::get('/evaluacion/{version}', [EvaluationController::class, 'create'])->name('evaluations.create');
        Route::post('/evaluacion/{version}', [EvaluationController::class, 'store'])->name('evaluations.store');
    });

    // ---------- Resultados preliminares del estudio ----------
    Route::get('/resultados', ResearchResultsController::class)
        ->middleware('role:pyme_manager,evaluator,admin')->name('research.results');

    // ---------- Administración ----------
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('usuarios', UserController::class)->parameters(['usuarios' => 'user'])->except(['show', 'destroy'])->names('users');
        Route::post('usuarios/{user}/estado', [UserController::class, 'toggle'])->name('users.toggle');
        Route::get('interacciones', [InteractionLogController::class, 'index'])->name('interactions.index');
        Route::get('interacciones/{contentRequest}', [InteractionLogController::class, 'show'])->name('interactions.show');
        Route::get('auditoria', [AuditLogController::class, 'index'])->name('audit.index');
    });
});
