<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\MetricsController;
use App\Http\Controllers\Admin\ReceiptController;
use App\Http\Controllers\Admin\SupportController as AdminSupportController;
use App\Http\Controllers\Admin\TemplateGalleryController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\VkIdController;
use App\Http\Controllers\Billing\BillingController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\GuestTrialController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\Presentations\AiEditController;
use App\Http\Controllers\Presentations\ImageController;
use App\Http\Controllers\Presentations\PresentationController;
use App\Http\Controllers\Presentations\PublicPresentationController;
use App\Http\Controllers\Presentations\VersionController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\TemplateDemoController;
use App\Http\Controllers\UnsubscribeController;
use App\Http\Middleware\EnsureAdmin;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

/*
   «Попробовать бесплатно» без регистрации: заводит гостевой аккаунт и
   ведёт к форме новой презентации. Подробности — GuestTrialController.
*/
Route::match(['get', 'post'], 'try', GuestTrialController::class)
    ->middleware('throttle:10,1,try:')
    ->name('try');

/*
   Лендинги под рекламу. Каждый — папка со статикой в public/l/<слug>,
   доступная по /l/<slug>. Маршрут нужен, чтобы адрес работал и без
   завершающего слэша: иначе всё зависело бы от директивы index в nginx,
   а она на локальной машине и на сервере разная.
*/
Route::get('l/{slug}', LandingController::class)
    ->where('slug', '[a-z0-9-]+')
    ->name('landing');

/*
   Вход и регистрация через VK ID. Только для гостей: вошедший сюда
   не попадёт. Подробности — App\Http\Controllers\Auth\VkIdController.
*/
Route::middleware(['guest', 'throttle:20,1,auth.vk.:'])->prefix('auth/vk')->name('auth.vk.')->group(function () {
    Route::get('/', [VkIdController::class, 'redirect'])->name('redirect');
    Route::get('callback', [VkIdController::class, 'callback'])->name('callback');
    Route::get('email', [VkIdController::class, 'email'])->name('email');
    Route::post('email', [VkIdController::class, 'storeEmail'])->name('email.store');
});

// Вход и регистрация через Google — App\Http\Controllers\Auth\GoogleController
Route::middleware(['guest', 'throttle:20,1,auth.google.:'])->prefix('auth/google')->name('auth.google.')->group(function () {
    Route::get('/', [GoogleController::class, 'redirect'])->name('redirect');
    Route::get('callback', [GoogleController::class, 'callback'])->name('callback');
});

// Правовые документы: открыты всем, реквизиты берутся из config/legal.php
Route::get('offer', [LegalController::class, 'offer'])->name('legal.offer');
Route::get('privacy', [LegalController::class, 'privacy'])->name('legal.privacy');
Route::get('consent', [LegalController::class, 'consent'])->name('legal.consent');
Route::get('pricing', [LegalController::class, 'pricing'])->name('legal.pricing');

// Демо шаблона: живые слайды в выбранном шаблоне, ссылки с лендинга
Route::get('templates/{template}', [TemplateDemoController::class, 'show'])
    ->where('template', '[a-z0-9-]+')
    ->middleware('throttle:60,1,templates.demo:')
    ->name('templates.demo');
Route::get('templates/{template}/slides', [TemplateDemoController::class, 'slides'])
    ->where('template', '[a-z0-9-]+')
    ->middleware('throttle:60,1,templates.demo.slides:')
    ->name('templates.demo.slides');

// Публичная ссылка на готовую презентацию — без авторизации
Route::get('p/{token}', [PublicPresentationController::class, 'show'])
    ->middleware('throttle:60,1,presentations.public:')
    ->name('presentations.public');
Route::get('p/{token}/slides', [PublicPresentationController::class, 'slides'])
    ->middleware('throttle:60,1,presentations.public.slides:')
    ->name('presentations.public.slides');
// Смотрелка PDF запрашивает файл кусками — лимит щедрее
Route::get('p/{token}/pdf', [PublicPresentationController::class, 'pdf'])
    ->middleware('throttle:300,1,presentations.public.pdf:')
    ->name('presentations.public.pdf');

// Отписка от писем о новостях: по подписанной ссылке из письма, без входа.
// POST — и кнопка на странице, и «Отписаться» в почтовом клиенте
Route::middleware(['signed', 'throttle:30,1,news.unsubscribe:'])->group(function () {
    Route::get('unsubscribe/{user}', [UnsubscribeController::class, 'show'])->name('news.unsubscribe');
    Route::post('unsubscribe/{user}', [UnsubscribeController::class, 'store']);
});

// Вебхук провайдера: без входа в аккаунт и без CSRF —
// это машина-машина, подпись проверяется внутри провайдера.
Route::post('billing/webhook', [BillingController::class, 'webhook'])
    ->middleware('throttle:120,1,billing.webhook:')
    ->name('billing.webhook');

Route::middleware(['auth', 'verified'])->group(function () {
    // Оставлено ради ссылок из стартер-кита: после входа человек
    // сразу попадает к своим презентациям.
    Route::redirect('dashboard', '/presentations')->name('dashboard');

    // Гостю (пробует без регистрации) — сначала регистрация
    Route::middleware('real')->prefix('billing')->name('billing.')->group(function () {
        Route::get('/', [BillingController::class, 'index'])->name('index');
        // Клик по кнопке скидки над списком презентаций
        Route::post('discount', [BillingController::class, 'discount'])
            ->middleware('throttle:10,1,discount:')
            ->name('discount');

        // Включить или отключить автопродление подписки
        Route::post('auto-renew', [BillingController::class, 'autoRenew'])
            ->middleware('throttle:10,1,auto-renew:')
            ->name('auto-renew');

        Route::post('checkout', [BillingController::class, 'checkout'])
            ->middleware('throttle:10,1,checkout:')
            ->name('checkout');

        // Песочница видна только при провайдере fake
        // Чек по платежу: свой — всегда, чужой — только администратору
        Route::get('receipt/{payment}', [BillingController::class, 'receipt'])->name('receipt');

        Route::get('sandbox/{payment}', [BillingController::class, 'sandbox'])->name('sandbox');
        Route::post('sandbox/{payment}', [BillingController::class, 'sandboxSettle'])->name('sandbox.settle');
    });

    // Кабинет администратора: только чтение, доступ по ADMIN_EMAILS
    Route::middleware(EnsureAdmin::class)->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', [AdminController::class, 'index'])->name('index');
        Route::get('users', [AdminController::class, 'users'])->name('users');

        // Галерея шаблонов: одна презентация во всех шаблонах рядом
        Route::get('templates', [TemplateGalleryController::class, 'index'])->name('templates');
        Route::get('templates/{template}/preview', [TemplateGalleryController::class, 'preview'])
            ->middleware('throttle:240,1,templates.preview:')
            ->name('templates.preview');
        Route::get('users/{user}', [AdminController::class, 'user'])->name('user');

        // Просмотр чужой готовой презентации — как её видит владелец
        Route::get('presentations/{presentation}', [AdminController::class, 'presentation'])
            ->name('presentation');
        Route::get('presentations/{presentation}/preview', [AdminController::class, 'presentationPreview'])
            ->middleware('throttle:240,1,presentation.preview:')
            ->name('presentation.preview');

        // Единственное, что админка пишет: чеки НПД выбиваются вручную
        // в «Мой налог», сюда приносится ссылка или файл
        Route::get('receipts', [ReceiptController::class, 'index'])->name('receipts');
        Route::post('receipts/{payment}', [ReceiptController::class, 'store'])
            ->name('receipts.store');

        // Метрики: метки, с которыми пришли люди, и что из них вышло
        Route::get('metrics', [MetricsController::class, 'index'])->name('metrics');
        Route::get('metrics/presentations-export', [MetricsController::class, 'exportPresentations'])
            ->middleware('throttle:10,1,metrics.presentations:')
            ->name('metrics.presentations-export');
        Route::get('metrics/export', [MetricsController::class, 'export'])
            ->middleware('throttle:10,1,metrics.export:')
            ->name('metrics.export');

        // Чат с пользователями: список диалогов, диалог, ответ
        Route::get('support', [AdminSupportController::class, 'index'])->name('support');
        // Написать первым: диалог по почте. До support/{user}, иначе
        // «find» приняли бы за id пользователя
        Route::get('support/find', [AdminSupportController::class, 'find'])->name('support.find');
        Route::get('support/{user}', [AdminSupportController::class, 'show'])->name('support.show');
        Route::post('support/{user}', [AdminSupportController::class, 'store'])
            ->middleware('throttle:30,1,support.store:')
            ->name('support.store');
    });

    // Чат с администратором: окошко опрашивает переписку, пока открыто
    Route::get('support', [SupportController::class, 'index'])
        ->middleware(['real', 'throttle:60,1,support.index:'])
        ->name('support.index');
    Route::post('support', [SupportController::class, 'store'])
        // Спам в чат — это и письма администратору, хоть и не каждое
        ->middleware(['real', 'throttle:10,1,support.store2:'])
        ->name('support.store');

    // Отзыв о сервисе: форма в кабинете, письмо владельцу
    Route::get('feedback', [FeedbackController::class, 'create'])->middleware('real')->name('feedback');
    Route::post('feedback', [FeedbackController::class, 'store'])
        // Письмо — действие с последствиями, и злоупотреблять им
        // незачем: трёх отзывов в минуту хватит любому
        ->middleware(['real', 'throttle:3,1,feedback.store:'])
        ->name('feedback.store');

    Route::prefix('presentations')->name('presentations.')->group(function () {
        Route::get('/', [PresentationController::class, 'index'])->name('index');
        Route::get('new', [PresentationController::class, 'create'])->name('create');

        // Каждое из этих действий стоит денег — ограничиваем частоту,
        // чтобы один аккаунт не мог выжечь баланс в цикле.
        Route::post('/', [PresentationController::class, 'store'])
            ->middleware('throttle:10,1,store:')
            ->name('store');
        Route::post('{presentation}/answers', [PresentationController::class, 'answers'])
            ->middleware('throttle:20,1,answers:')
            ->name('answers');
        Route::post('{presentation}/retry', [PresentationController::class, 'retry'])
            ->middleware('throttle:10,1,retry:')
            ->name('retry');

        // Перепечатка бесплатна, но всё же не бесконечна
        Route::post('{presentation}/theme', [PresentationController::class, 'theme'])
            ->middleware('throttle:20,1,theme:')
            ->name('theme');

        // Шаблон: оформление и раскладки разом, тоже только перепечатка
        Route::post('{presentation}/template', [PresentationController::class, 'template'])
            ->middleware('throttle:20,1,template:')
            ->name('template');

        // Открыть полную версию бесплатной презентации
        Route::post('{presentation}/unlock', [PresentationController::class, 'unlock'])
            ->middleware(['real', 'throttle:10,1,unlock:'])
            ->name('unlock');

        // Скрыть или вернуть слайд с источниками — тоже перепечатка
        Route::post('{presentation}/sources', [PresentationController::class, 'sources'])
            ->middleware('throttle:20,1,sources:')
            ->name('sources');

        // Оценка готовой презентации: звёзды и пара слов
        Route::post('{presentation}/review', [PresentationController::class, 'review'])
            ->middleware('throttle:10,1,review:')
            ->name('review');

        Route::get('{presentation}', [PresentationController::class, 'show'])->name('show');

        // Фронт опрашивает раз в 2,5 секунды — с запасом на несколько вкладок
        Route::get('{presentation}/status', [PresentationController::class, 'status'])
            ->middleware('throttle:120,1,status:')
            ->name('status');

        // Редактировать, скачать и речь — после регистрации
        // TODO(старый редактор): со страницы презентации сюда больше не ведут
        // (Show.vue, SHOW_OLD_EDITOR). Не понадобится — удалить вместе с Edit.vue
        Route::get('{presentation}/edit', [PresentationController::class, 'edit'])->middleware('real')->name('edit');
        Route::put('{presentation}/outline', [PresentationController::class, 'updateOutline'])
            ->middleware(['real', 'throttle:60,1,outline:'])
            ->name('outline');
        // GET — сохранённая версия, POST — черновик из редактора
        Route::match(['get', 'post'], '{presentation}/preview', [PresentationController::class, 'preview'])
            ->middleware('throttle:240,1,preview:')
            ->name('preview');

        Route::get('{presentation}/download', [PresentationController::class, 'download'])->middleware('real')->name('download');

        // История версий: список и откат
        Route::get('{presentation}/versions', [VersionController::class, 'index'])
            ->middleware('real')
            ->name('versions');
        // «Отменить» на странице презентации: шаг назад по истории
        Route::post('{presentation}/redo', [VersionController::class, 'redo'])
            ->middleware(['real', 'throttle:60,1,redo:'])
            ->name('redo');
        Route::post('{presentation}/undo', [VersionController::class, 'undo'])
            ->middleware(['real', 'throttle:60,1,undo:'])
            ->name('undo');
        Route::post('{presentation}/versions/{version}/restore', [VersionController::class, 'restore'])
            ->middleware(['real', 'throttle:20,1,versions.restore:'])
            ->name('versions.restore');

        // Правка через ИИ: запрос стоит денег — лимит по тарифу
        // (AiEditController) и частота здесь
        Route::post('{presentation}/ai-edits', [AiEditController::class, 'store'])
            ->middleware(['real', 'throttle:10,1,ai-edits.store:'])
            ->name('ai-edits.store');
        // Картинка слайда: нарисовать ИИ (как правка через ИИ) или загрузить свою
        Route::post('{presentation}/ai-images', [AiEditController::class, 'image'])
            ->middleware(['real', 'throttle:10,1,ai-images:'])
            ->name('ai-images.store');
        Route::post('{presentation}/images', [ImageController::class, 'upload'])
            ->middleware(['real', 'throttle:30,1,images:'])
            ->name('images.store');
        // Чат с ИИ: переписка, «Вернуть как было», «Очистить»
        Route::get('{presentation}/ai-edits', [AiEditController::class, 'index'])
            ->middleware(['real', 'throttle:120,1,ai-edits.index:'])
            ->name('ai-edits.index');
        Route::post('{presentation}/ai-edits/clear', [AiEditController::class, 'clear'])
            ->middleware(['real', 'throttle:20,1,ai-edits.clear:'])
            ->name('ai-edits.clear');
        Route::post('{presentation}/ai-edits/{aiEdit}/revert', [AiEditController::class, 'revert'])
            ->middleware(['real', 'throttle:20,1,ai-edits.revert:'])
            ->name('ai-edits.revert');
        Route::get('{presentation}/ai-edits/{aiEdit}', [AiEditController::class, 'show'])
            ->middleware(['real', 'throttle:120,1,ai-edits.show:'])
            ->name('ai-edits.show');

        // Печатается на лету: свой Chrome на каждый запрос, поэтому
        // ограничение строже, чем у готового файла
        Route::get('{presentation}/speech', [PresentationController::class, 'speech'])
            ->middleware(['real', 'throttle:20,1,speech:'])
            ->name('speech');
        Route::delete('{presentation}', [PresentationController::class, 'destroy'])->name('destroy');
    });
});

require __DIR__.'/settings.php';
