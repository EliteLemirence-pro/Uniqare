<?php

use App\Http\Controllers\AiAssistantController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AvatarController;
use App\Http\Controllers\CaregiverController;
use App\Http\Controllers\DailyVitalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FestiveThemeController;
use App\Http\Controllers\HealthRecordController;
use App\Http\Controllers\PharmacyController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RewardsController;
use App\Models\Specialist;
use Illuminate\Support\Facades\Route;

Route::get('/festive-theme/status', [FestiveThemeController::class, 'status'])
    ->name('festive-theme.status');

Route::post('/festive-theme', [FestiveThemeController::class, 'update'])
    ->middleware('auth')
    ->name('festive-theme.update');

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showAuth'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::post('/demo-login', [AuthController::class, 'demoLogin'])->name('demo.login');
Route::post('/register', [AuthController::class, 'register'])->name('register.submit');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/about', function () {
        $specialists = Specialist::orderByDesc('rating')->get();

        return view('about', compact('specialists'));
    })->name('about');

    Route::get('/assistant/history', [AiAssistantController::class, 'history'])->name('assistant.history');
    Route::post('/assistant/chat', [AiAssistantController::class, 'chat'])->name('assistant.chat');
    Route::post('/assistant/clear', [AiAssistantController::class, 'clear'])->name('assistant.clear');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/appointments/slots', [AppointmentController::class, 'availableSlots'])
        ->name('appointments.slots');
    Route::patch('/appointments/{appointment}/cancel', [AppointmentController::class, 'cancel'])
        ->name('appointments.cancel');
    Route::patch('/appointments/{appointment}/status', [AppointmentController::class, 'updateStatus'])
        ->name('appointments.status');
    Route::resource('appointments', AppointmentController::class);

    Route::post('/vitals/claim', [DailyVitalController::class, 'claimPoints'])
        ->name('vitals.claim');
    Route::get('/vitals/patients/{patient}', [DailyVitalController::class, 'showPatient'])
        ->name('vitals.patient');
    Route::resource('vitals', DailyVitalController::class)->except(['show']);

    Route::get('/records/summary-pdf', [HealthRecordController::class, 'exportSummaryPdf'])
        ->name('records.summary-pdf');
    Route::get('/records/patients/{patient}/summary-pdf', [HealthRecordController::class, 'exportPatientSummaryPdf'])
        ->name('records.patient-summary-pdf');
    Route::get('/records/{record}/pdf', [HealthRecordController::class, 'exportRecordPdf'])
        ->name('records.pdf');
    Route::resource('records', HealthRecordController::class);

    Route::prefix('pharmacy')->name('pharmacy.')->group(function () {
        Route::get('/', [PharmacyController::class, 'index'])->name('index');

        Route::get('/cart', [PharmacyController::class, 'cart'])->name('cart');
        Route::post('/cart/add/{medication}', [PharmacyController::class, 'addToCart'])->name('cart.add');
        Route::patch('/cart/update/{medication}', [PharmacyController::class, 'updateCart'])->name('cart.update');
        Route::delete('/cart/remove/{medication}', [PharmacyController::class, 'removeFromCart'])->name('cart.remove');
        Route::delete('/cart/clear', [PharmacyController::class, 'clearCart'])->name('cart.clear');

        Route::get('/checkout', [PharmacyController::class, 'checkout'])->name('checkout');
        Route::post('/checkout', [PharmacyController::class, 'placeOrder'])->name('checkout.submit');

        Route::get('/orders', [PharmacyController::class, 'orders'])->name('orders');
        Route::get('/orders/{order}', [PharmacyController::class, 'showOrder'])->name('orders.show');
        Route::patch('/orders/{order}/cancel', [PharmacyController::class, 'cancelOrder'])->name('orders.cancel');
        Route::post('/orders/{order}/reorder', [PharmacyController::class, 'reorder'])->name('orders.reorder');
        Route::get('/orders/{order}/pdf', [PharmacyController::class, 'exportReceiptPdf'])->name('orders.pdf');

        Route::get('/admin/medications/create', [PharmacyController::class, 'createMedication'])->name('admin.medications.create');
        Route::post('/admin/medications', [PharmacyController::class, 'storeMedication'])->name('admin.medications.store');
        Route::get('/admin/medications/{medication}/edit', [PharmacyController::class, 'editMedication'])->name('admin.medications.edit');
        Route::put('/admin/medications/{medication}', [PharmacyController::class, 'updateMedication'])->name('admin.medications.update');
        Route::delete('/admin/medications/{medication}', [PharmacyController::class, 'destroyMedication'])->name('admin.medications.destroy');
        Route::patch('/admin/medications/{medication}/restock', [PharmacyController::class, 'restockMedication'])->name('admin.medications.restock');
        Route::patch('/admin/orders/{order}/status', [PharmacyController::class, 'updateOrderStatus'])->name('admin.orders.status');
        Route::post('/admin/automation/run', [PharmacyController::class, 'runAutomation'])->name('admin.automation.run');
        Route::post('/admin/automation/restock-low', [PharmacyController::class, 'autoRestockLow'])->name('admin.automation.restock-low');
    });

    // Wellness Rewards (Patient-only — controllers return 403 for admins)
    Route::prefix('rewards')->name('rewards.')->group(function () {
        Route::get('/', [RewardsController::class, 'index'])->name('index');
        Route::post('/checkin', [RewardsController::class, 'checkin'])->name('checkin');
        Route::post('/games/{slug}/complete', [RewardsController::class, 'completeGame'])->name('games.complete');
        Route::post('/missions/{slug}/claim', [RewardsController::class, 'claimMission'])->name('missions.claim');
        Route::post('/gifts/{slug}/redeem', [RewardsController::class, 'redeemGift'])->name('gifts.redeem');
    });

    // Customizable Avatar Studio & Shop (Patient-only)
    Route::prefix('avatar')->name('avatar.')->group(function () {
        Route::get('/', [AvatarController::class, 'studio'])->name('studio');
        Route::get('/shop', [AvatarController::class, 'shop'])->name('shop');
        Route::get('/shop/{slug}/confirm', [AvatarController::class, 'confirm'])->name('confirm');
        Route::post('/shop/{slug}/redeem', [AvatarController::class, 'redeem'])->name('redeem');
        Route::get('/shop/{slug}/unlocked', [AvatarController::class, 'unlocked'])->name('unlocked');
        Route::post('/equip', [AvatarController::class, 'equip'])->name('equip');
        Route::post('/unequip', [AvatarController::class, 'unequip'])->name('unequip');
    });

    // Caregiver & Child Monitoring
    Route::prefix('caregiver')->name('caregiver.')->group(function () {
        Route::get('/', [CaregiverController::class, 'index'])->name('index');
        Route::post('/dependents', [CaregiverController::class, 'store'])->name('dependents.store');
        Route::post('/switch', [CaregiverController::class, 'switchProfile'])->name('switch');
        Route::post('/dependents/{dependent}/logs', [CaregiverController::class, 'storeLog'])->name('logs.store');
    });

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});