<?php

use App\Livewire\Frontend\Checkout\CheckoutSuccess;
use App\Livewire\Frontend\Checkout\CourseCheckout;
use App\Livewire\Frontend\Auth\CustomerDashboard;
use App\Livewire\Frontend\Auth\CustomerRegister;
use App\Livewire\Frontend\Auth\CustomerLogin;
use App\Http\Controllers\CouponController;
use App\Livewire\Customer\ForgotPassword;
use App\Livewire\Customer\ResetPassword;
use App\Livewire\DefaultPage;
use App\Livewire\Frontend\Club\MembershipCreate;
use App\Livewire\Frontend\Course\CategoryShow;
use App\Livewire\Frontend\Course\CoursesShow;
use App\Livewire\Frontend\Crashcourse\CrashCourseList;
use App\Livewire\Frontend\Event\EventList;
use App\Livewire\Frontend\Event\EventSingle;
use App\Livewire\Frontend\HomeFrontPage;
use App\Livewire\Frontend\Page\CouponPage;
use App\Livewire\Frontend\Page\PricePage;
use App\Livewire\Frontend\Page\FaqPage;
use App\Livewire\Frontend\Page\ContactPage;
use App\Livewire\Frontend\Page\PrivateLessonPage;
use App\Livewire\Frontend\Page\TeamPage;
use App\Livewire\Frontend\Page\VacationPage;
use App\Livewire\Frontend\Workshop\WorkshopList;
use App\Livewire\Page\CouponSingle;
use App\Livewire\Page\Courseinfo;
use App\Mail\EventPurchaseConfirmationEmail;
use App\Models\Customer;
use App\Models\EventSubscription;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// guest:customer = nur eingeloggte Kunden umleiten. „guest“ allein prüft den Admin-Login und schickte Admins zur Startseite.
Route::get('/forgot-password', ForgotPassword::class)->middleware('guest:customer')->name('password.request');

Route::get('/', HomeFrontPage::class)->name('frontend.home');
Route::get('/team', TeamPage::class)->name('frontend.team');
Route::get('/preise', PricePage::class)->name('frontend.preise');
Route::get('/faq', FaqPage::class)->name('frontend.faq');
Route::get('/kontakt', ContactPage::class)->name('frontend.kontakt');
Route::get('/gutsheine', CouponPage::class)->name('frontend.coupon');
Route::get('/betribsferien', VacationPage::class)->name('frontend.vacation');
Route::get('/gutsheine/{slug}', CouponSingle::class)->name('frontend.coupon.show');
Route::get('/privatunterricht', PrivateLessonPage::class)->name('frontend.private.lessons');
Route::get('salsa-tanzschule/{slug}', DefaultPage::class)->name('frontend.page');

// Immer erreichbar: Der Link aus der Mail muss auch gehen, wenn im Browser noch jemand eingeloggt ist.
Route::get('/reset-password/{token}', ResetPassword::class)->name('password.reset');

Route::get('/coupon/preview', [CouponController::class, 'preview'])->name('coupon.preview');

Route::get('/kurse/kursuebersicht', Courseinfo::class)->name('frontend.course.info');
Route::get('/kurse/{course}', CoursesShow::class)->name('frontend.course.show');
// Alte URL (z. B. noch in Google Ads) dauerhaft weiterleiten – muss vor /tanzen/{courseCategory} stehen
Route::permanentRedirect('/tanzen/schnupperstunde', '/tanzen/probestunde');
Route::get('/tanzen/{courseCategory}', CategoryShow::class)->name('frontend.course.category');
Route::get('/mitgliedschaft', MembershipCreate::class)->name('frontend.memebrship.create');

// Abomodell: Anmelde-Flow, nur mit ABO_FLOW_ENABLED=true erreichbar (config/abo.php, docs/01-abo.md)
// abo.testphase: Passwort + noindex, solange ABO_TESTPHASE=true · abo.bereit: freundliche Meldung, wenn Abo-Stripe-Keys fehlen
if (config('abo.enabled')) {
    Route::middleware('abo.testphase')->group(function () {
        Route::middleware('abo.bereit')->group(function () {
            Route::get('/anmeldung-neu', \App\Livewire\Frontend\Abo\AboAnmeldung::class)->name('frontend.abo.anmeldung');
            Route::get('/anmeldung-neu/danke', \App\Livewire\Frontend\Abo\AboDanke::class)->name('frontend.abo.danke');
            // Login aus der Anmeldestrecke: danach zurück zur Strecke (Auswahl bleibt in der Sitzung erhalten)
            Route::get('/anmeldung-neu/login', function () {
                session()->put('url.intended', route('frontend.abo.anmeldung'));
                return redirect()->route('frontend.login');
            })->name('frontend.abo.login');
        });
        // Kündigungsseite ohne Login (§ 312k BGB „Verträge hier kündigen“) – braucht kein Stripe
        Route::get('/vertraege-kuendigen', \App\Livewire\Frontend\Abo\AboKuendigungsformular::class)->name('frontend.abo.kuendigen');
        // Widerrufsbutton (§ 356a BGB „Vertrag widerrufen“)
        Route::get('/vertrag-widerrufen', \App\Livewire\Frontend\Abo\AboWiderrufsformular::class)->name('frontend.abo.widerruf');
        Route::get('/widerrufsbelehrung', \App\Livewire\Frontend\Abo\Widerrufsbelehrung::class)->name('frontend.abo.widerrufsbelehrung');
    });
}

// Stripe-Webhook (Abomodell). Ohne CSRF (siehe VerifyCsrfToken), Signatur wird im Controller geprüft.
Route::post('/stripe/webhook', \App\Http\Controllers\StripeWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('stripe.webhook');

Route::get('/workshop', WorkshopList::class)->name('frontend.workshops.list');
Route::get('/crashkurse', CrashCourseList::class)->name('frontend.crashcourse.list');

Route::group(['prefix' => '/events'], function () {
    Route::get('/', EventList::class)->name('frontend.event.list');
    Route::get('/{event}', EventSingle::class)->name('frontend.event.single');
});

Route::get('/test-error', function () {
    throw new \Exception('Test error for logging.');
});

Route::group(['prefix' => '/checkout'], function () {
    Route::get('/course/success/{session_id}', CourseCheckout::class)->name('frontend.checkout.success');
    Route::get('/event/success/{session_id}', CheckoutSuccess::class)->name('frontend.checkout.event.success');
});


Route::middleware(['guest:customer'])->group(function () {
    Route::get('/login', CustomerLogin::class)->name('frontend.login');
    Route::get('/register', CustomerRegister::class)->name('frontend.register');
});

Route::middleware('customer.auth')->group(function () {
    Route::get('/konto', CustomerDashboard::class)->name('frontend.konto');
    Route::get('/profile', CustomerDashboard::class)->name('frontend.profile');
    Route::post('/logout', function () {
        Auth::guard('customer')->logout();
        return redirect()->route('frontend.home');
    })->name('frontend.logout')->middleware('customer.auth');
});
