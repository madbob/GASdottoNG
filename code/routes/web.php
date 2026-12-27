<?php

use App\Http\Middleware\SetLanguage;

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CommonsController;
use App\Http\Controllers\GasController;
use App\Http\Controllers\MultiGasController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\FriendsController;
use App\Http\Controllers\RolesController;
use App\Http\Controllers\GroupsController;
use App\Http\Controllers\CirclesController;
use App\Http\Controllers\SuppliersController;
use App\Http\Controllers\ProductsController;
use App\Http\Controllers\VatRatesController;
use App\Http\Controllers\InvoicesController;
use App\Http\Controllers\ReceiptsController;
use App\Http\Controllers\CategoriesController;
use App\Http\Controllers\MeasuresController;
use App\Http\Controllers\VariantsController;
use App\Http\Controllers\OrdersController;
use App\Http\Controllers\DatesController;
use App\Http\Controllers\AggregatesController;
use App\Http\Controllers\AttachmentsController;
use App\Http\Controllers\BookingUserController;
use App\Http\Controllers\DeliveryUserController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\NotificationsController;
use App\Http\Controllers\MovementsController;
use App\Http\Controllers\MovementTypesController;
use App\Http\Controllers\ModifierTypesController;
use App\Http\Controllers\ModifiersController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\MailController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PublicGateController;
use App\Http\Controllers\TourController;
use App\Http\Controllers\PushSubscriptionController;

Route::get('sw.js', function () {
    $path = public_path('build/sw.js');
    abort_unless(file_exists($path), 404);

    return response()->file($path, [
        'Content-Type' => 'application/javascript',
        'Service-Worker-Allowed' => '/',
        'Cache-Control' => 'no-cache',
    ]);
});
Route::get('gas/{id}/logo', [GasController::class, 'getLogo']);
Route::get('payment/status/satispay', [PaymentController::class, 'statusPaymentSatispay'])->name('payment.status_satispay');
Route::post('mail/status/sway', [MailController::class, 'postStatusScaleway']);
Route::get('autologin/{token}', [LoginController::class, 'autologin'])->name('autologin');

Route::middleware([SetLanguage::class])->group(function () {
    Auth::routes();

    Route::get('public/gate/{token}/{action}', [PublicGateController::class, 'show'])->name('public.gate')->where(['token' => ".+"]);
    Route::get('ordini.xml', [OrdersController::class, 'rss'])->name('rss');
    Route::get('ordini.ics', [OrdersController::class, 'ical'])->name('ical');
});

Route::middleware(['auth'])->group(function () {
    Route::get('users/blocked', [UsersController::class, 'blocked'])->name('users.blocked');

    Route::middleware(['commonuser'])->group(function () {
        Route::get('/', function () {
            Session::reflash();

            return Redirect::to('/dashboard');
        })->name('root');

        Route::get('/home', function () {
            return Redirect::to('/dashboard');
        });

        Route::post('push/subscribe', [PushSubscriptionController::class, 'store'])->name('push.subscribe');
        Route::delete('push/subscribe', [PushSubscriptionController::class, 'destroy']);

        Route::get('dashboard', [CommonsController::class, 'getIndex'])->name('dashboard');
        Route::post('dashboard/verify', [CommonsController::class, 'postVerify']);

        Route::get('gas/{id}/header', [GasController::class, 'objhead'])->name('gas.objhead');
        Route::get('gas/dumpdb', [GasController::class, 'databaseDump'])->name('gas.dumpdb');

        Route::get('users/ro/{id}', [UsersController::class, 'show_ro']);
        Route::get('users/{id}/header', [UsersController::class, 'objhead'])->name('users.objhead');
        Route::get('users/search', [UsersController::class, 'search'])->name('users.search');
        Route::get('users/searchorders/{id}', [UsersController::class, 'searchOrders'])->name('users.orders');
        Route::get('users/profile', [UsersController::class, 'profile'])->name('profile');
        Route::get('users/picture/{id}', [UsersController::class, 'picture'])->name('users.picture');
        Route::post('users/export', [UsersController::class, 'export']);
        Route::post('users/notifications/{id}', [UsersController::class, 'notifications'])->name('users.notifications');
        Route::get('users/fees', [UsersController::class, 'fees'])->name('users.fees');
        Route::get('users/fee/{id}', [UsersController::class, 'feeRow'])->name('users.fee');
        Route::post('users/fees', [UsersController::class, 'feesSave'])->name('users.savefees');
        Route::get('users/password', [UsersController::class, 'changePassword'])->name('users.password');
        Route::post('users/revisioned/{id}', [UsersController::class, 'revisioned'])->name('users.revisioned');
        Route::post('users/promote/{id}', [UsersController::class, 'promote'])->name('users.promote');
        Route::post('users/reassign/{id}', [UsersController::class, 'reassign'])->name('users.reassign');
        Route::get('users/{id}/bookings', [UsersController::class, 'bookings'])->name('users.bookings');
        Route::get('users/{id}/stats', [UsersController::class, 'statistics'])->name('users.stats');
        Route::get('users/{id}/accounting', [UsersController::class, 'accounting'])->name('users.accounting');
        Route::get('users/{id}/friends', [UsersController::class, 'friends'])->name('users.friends');

        Route::get('users/tour/start', [TourController::class, 'startTour'])->name('users.tour.start');
        Route::get('users/tour/finish', [TourController::class, 'finishTour'])->name('users.tour.finish');

        Route::get('friends/{id}/header', [FriendsController::class, 'objhead'])->name('friends.objhead');

        Route::get('roles/{id}/header', [RolesController::class, 'objhead'])->name('roles.objhead');
        Route::get('roles/user/table/{user_id}', [RolesController::class, 'tableByUser'])->name('roles.usertable');
        Route::get('roles/user/{user_id}', [RolesController::class, 'formByUser']);
        Route::get('roles/supplier/table/{supplier_id}', [RolesController::class, 'tableBySupplier'])->name('roles.suppliertable');
        Route::get('roles/supplier/{supplier_id}', [RolesController::class, 'formBySupplier']);
        Route::post('roles/attach', [RolesController::class, 'attach']);
        Route::post('roles/detach', [RolesController::class, 'detach']);
        Route::get('roles/export', [RolesController::class, 'export'])->name('roles.export');

        Route::get('suppliers/ro/{id}', [SuppliersController::class, 'show_ro']);
        Route::get('suppliers/{id}/header', [SuppliersController::class, 'objhead'])->name('suppliers.objhead');
        Route::get('suppliers/catalogue/{id}/{format?}', [SuppliersController::class, 'catalogue'])->name('suppliers.catalogue');
        Route::get('suppliers/picture/{id}', [SuppliersController::class, 'picture'])->name('suppliers.picture');
        Route::get('suppliers/{id}/products', [SuppliersController::class, 'productsDetails']);
        Route::get('suppliers/{id}/products_grid', [SuppliersController::class, 'productsGrid']);
        Route::get('suppliers/{id}/invoicedata', [SuppliersController::class, 'invoiceData'])->name('suppliers.invoicedata');

        Route::get('products/ro/{id}', [ProductsController::class, 'show_ro']);
        Route::get('products/duplicate/{id}', [ProductsController::class, 'duplicate'])->name('products.duplicate');
        Route::get('products/{id}/header', [ProductsController::class, 'objhead'])->name('products.objhead');
        Route::post('products/massiveupdate', [ProductsController::class, 'massiveUpdate']);
        Route::get('products/picture/{id}', [ProductsController::class, 'picture'])->name('products.picture');
        Route::get('products/{id}/post_feedback', [ProductsController::class, 'postFeedback'])->name('products.feedback');
        Route::get('products/{id}/ask_update_price', [ProductsController::class, 'askUpdatePrices'])->name('products.askupdateprices');
        Route::post('products/{id}/update_price', [ProductsController::class, 'updatePrices'])->name('products.updateprices');
        Route::get('products/search', [ProductsController::class, 'search'])->name('products.search');
        Route::get('products/price', [ProductsController::class, 'price'])->name('products.price');
        Route::get('products/askdelete/{id}', [ProductsController::class, 'askDelete'])->name('products.askdelete');

        Route::get('vatrates/{id}/header', [VatRatesController::class, 'objhead'])->name('vatrates.objhead');

        Route::get('invoices', [InvoicesController::class, 'index'])->name('invoices.index');
        Route::get('invoices/{id}/products', [InvoicesController::class, 'products'])->name('invoices.products');
        Route::get('invoices/{id}/orders', [InvoicesController::class, 'orders'])->name('invoices.orders');
        Route::get('invoices/{id}/movements', [InvoicesController::class, 'getMovements'])->name('invoices.movements');
        Route::post('invoices/{id}/movements', [InvoicesController::class, 'postMovements'])->name('invoices.savemovements');
        Route::post('invoices/wire/{step}/{id}', [InvoicesController::class, 'wiring']);
        Route::get('invoices/search', [InvoicesController::class, 'search'])->name('invoices.search');
        Route::get('invoices/{id}/header', [InvoicesController::class, 'objhead']);

        Route::get('receipts', [ReceiptsController::class, 'index'])->name('receipts.index');
        Route::get('receipts/search', [ReceiptsController::class, 'search'])->name('receipts.search');
        Route::get('receipts/{id}/header', [ReceiptsController::class, 'objhead'])->name('receipts.objhead');
        Route::get('receipts/{id}/handle', [ReceiptsController::class, 'handle'])->name('receipts.handle');
        Route::get('receipts/{id}/download', [ReceiptsController::class, 'download'])->name('receipts.download');

        Route::get('categories/{id}/header', [CategoriesController::class, 'objhead'])->name('categories.objhead');

        Route::get('measures/{id}/header', [MeasuresController::class, 'objhead'])->name('measures.objhead');
        Route::get('measures/discretes', [MeasuresController::class, 'discretes']);

        Route::get('variants/{id}/matrix', [VariantsController::class, 'matrix'])->name('variants.matrix');
        Route::post('variants/{id}/matrix', [VariantsController::class, 'updateMatrix'])->name('variants.updatematrix');
        Route::get('variants/{id}/header', [VariantsController::class, 'objhead'])->name('variants.objhead');

        Route::get('orders/{id}/header', [OrdersController::class, 'objhead'])->name('orders.objhead');
        Route::get('orders/catalogue/{id}/{format?}', [OrdersController::class, 'catalogue'])->name('orders.catalogue');
        Route::get('orders/search', [OrdersController::class, 'search']);
        Route::get('orders/advanced/{id}', [OrdersController::class, 'advanced'])->name('orders.advanced');
        Route::post('orders/duplicate/{id}', [OrdersController::class, 'duplicate'])->name('orders.duplicate');
        Route::get('orders/nodestroy/{id}', [OrdersController::class, 'noDestroyNotice'])->name('orders.nodestroy');
        Route::get('orders/fixes/{id}/{product_id}', [OrdersController::class, 'getFixes']);
        Route::post('orders/fixes/{id}', [OrdersController::class, 'postFixes']);
        Route::get('orders/fixmods/{id}', [OrdersController::class, 'getFixModifiers'])->name('orders.fixmodifiers');
        Route::post('orders/fixmods/{id}', [OrdersController::class, 'postFixModifiers'])->name('orders.postfixmodifiers');
        Route::get('orders/export/{id}/{type}', [OrdersController::class, 'exportModal'])->name('orders.export');
        Route::get('orders/document/{id}/{type}', [OrdersController::class, 'document'])->name('orders.document');

        Route::get('modtype/search', [ModifierTypesController::class, 'search'])->name('modtype.search');
        Route::get('modtypes/{id}/header', [ModifierTypesController::class, 'objhead'])->name('modtype.objhead');

        Route::get('modifiers/strings/{target}', [ModifiersController::class, 'strings'])->name('modifiers.string');
        Route::get('modifiers/{id}/post_feedback', [ModifiersController::class, 'postFeedback'])->name('modifiers.feedback');
        Route::get('modifiers/{id}/fix_order_attach', [ModifiersController::class, 'getFixOrderAttach'])->name('modifiers.fixorderattach');
        Route::post('modifiers/{id}/fix_order_attach', [ModifiersController::class, 'postFixOrderAttach'])->name('modifiers.postfixorderattach');

        Route::get('dates/query', [DatesController::class, 'query']);
        Route::get('dates/{id}/header', [DatesController::class, 'objhead'])->name('dates.objhead');
        Route::get('dates/orders', [DatesController::class, 'orders'])->name('dates.orders');
        Route::post('dates/orders', [DatesController::class, 'updateOrders'])->name('dates.updateorders');

        Route::get('aggregates/{id}/header', [AggregatesController::class, 'objhead'])->name('aggregates.objhead');
        Route::post('aggregates/notify/{id}', [AggregatesController::class, 'notify']);
        Route::get('aggregates/export/{id}/{type}', [AggregatesController::class, 'exportModal'])->name('aggregates.export');
        Route::get('aggregates/document/{id}/{type}', [AggregatesController::class, 'document'])->name('aggregates.document');
        Route::get('aggregates/{id}/post_feedback', [AggregatesController::class, 'postFeedback'])->name('aggregates.feedback');
        Route::get('aggregates/{id}/multigas', [AggregatesController::class, 'multiGAS'])->name('aggregates.multigas');

        Route::get('attachments/{id}/header', [AttachmentsController::class, 'objhead'])->name('attachments.objhead');
        Route::get('attachments/download/{id}', [AttachmentsController::class, 'download']);

        Route::put('booking/{aggregate_id}/user/{user_id}/dynamics', [BookingUserController::class, 'dynamicModifiers'])->name('booking.dynamics');
        Route::get('bookings/{id}/header', [BookingController::class, 'objhead'])->name('bookings.objhead');
        Route::get('booking/{aggregate_id}/user/{user_id}/header', [BookingUserController::class, 'objhead2']);
        Route::get('booking/{aggregate_id}/user/{user_id}/document', [BookingUserController::class, 'document']);
        Route::get('booking/{id}/header', [BookingController::class, 'objhead'])->name('booking.objhead');

        Route::get('groups/matrix', [GroupsController::class, 'matrix'])->name('groups.matrix');
        Route::post('groups/matrix/save', [GroupsController::class, 'saveMatrix'])->name('groups.matrix.save');
        Route::get('groups/{id}/header', [GroupsController::class, 'objhead'])->name('groups.objhead');
        Route::get('circles/{id}/header', [CirclesController::class, 'objhead'])->name('circles.objhead');

        Route::get('delivery/{aggregate_id}/user/{user_id}/header', [DeliveryUserController::class, 'objhead2']);
        Route::get('deliveries/{aggregate_id}/fast', [DeliveryUserController::class, 'getFastShipping']);
        Route::post('deliveries/{aggregate_id}/fast', [DeliveryUserController::class, 'postFastShipping']);

        Route::get('notifications/{id}/header', [NotificationsController::class, 'objhead'])->name('notifications.objhead');
        Route::get('notificatios/search', [NotificationsController::class, 'search'])->name('notifications.search');
        Route::post('notifications/markread/{id}', [NotificationsController::class, 'markread']);

        Route::post('multigas/attach', [MultiGasController::class, 'attach']);
        Route::post('multigas/detach', [MultiGasController::class, 'detach']);
        Route::get('multigas/{id}/goto', [MultiGasController::class, 'goTo'])->name('multigas.goto');
        Route::get('multigas/{id}/header', [GasController::class, 'objhead'])->name('multigas.objhead');

        Route::post('payment/do', [PaymentController::class, 'doPayment'])->name('payment.do');

        Route::get('movements/ro/{id}', [MovementsController::class, 'show_ro']);
        Route::get('movements/{id}/header', [MovementsController::class, 'objhead'])->name('movements.objhead');
        Route::get('movtypes/{id}/header', [MovementTypesController::class, 'objhead'])->name('movtypes.objhead');
        Route::get('movements/credits/{type}', [MovementsController::class, 'creditsTable'])->name('movements.credits');
        Route::get('movements/{targetid}/history', [MovementsController::class, 'getHistory'])->name('movements.history');
        Route::get('movements/history/details', [MovementsController::class, 'getHistoryDetails'])->name('movements.history.details');
        Route::get('movements/{targetid}/balance', [MovementsController::class, 'getBalance'])->name('movements.balance');
        Route::get('movements/askdelete/{id}', [MovementsController::class, 'askDelete'])->name('movements.askdelete');
        Route::get('movements/askdeletebalance/{id}', [MovementsController::class, 'askDeleteBalance'])->name('movements.askdeletebalance');
        Route::get('movements/document/{type}/{subtype?}', [MovementsController::class, 'document']);

        Route::get('movtypes/{id}/post_feedback', [MovementTypesController::class, 'postFeedback'])->name('movtypes.feedback');
        Route::get('movtypes/{id}/brokenmodifier', [MovementTypesController::class, 'brokenModifier'])->name('movtypes.notifybrokenmodifier');

        Route::get('import/esmodal', [ImportController::class, 'esModal'])->name('import.integrations.esmodal');
        Route::get('import/nodesmodal', [ImportController::class, 'nodesModal'])->name('import.integrations.nodesmodal');
        Route::post('import/csv', [ImportController::class, 'postCsv']);
        Route::get('import/gdxp', [ImportController::class, 'getGdxp'])->name('import.gdxp');
        Route::post('import/gdxp', [ImportController::class, 'postGdxp']);

        Route::middleware('password.confirm')->group(function() {
            Route::post('movements/recalculate', [MovementsController::class, 'recalculate'])->name('movements.recalculate');
            Route::post('movements/close', [MovementsController::class, 'closeBalance'])->name('movements.close');
            Route::post('movements/deletebalance/{id}', [MovementsController::class, 'deleteBalance'])->name('movements.deletebalance');
        });

        Route::resource('gas', GasController::class);
        Route::resource('multigas', MultiGasController::class);
        Route::resource('users', UsersController::class);
        Route::resource('friends', FriendsController::class);
        Route::resource('roles', RolesController::class);
        Route::resource('groups', GroupsController::class);
        Route::resource('circles', CirclesController::class);
        Route::resource('suppliers', SuppliersController::class);
        Route::resource('products', ProductsController::class);
        Route::resource('vatrates', VatRatesController::class);
        Route::resource('invoices', InvoicesController::class);
        Route::resource('receipts', ReceiptsController::class);
        Route::resource('categories', CategoriesController::class);
        Route::resource('measures', MeasuresController::class);
        Route::resource('variants', VariantsController::class);
        Route::resource('orders', OrdersController::class);
        Route::resource('dates', DatesController::class);
        Route::resource('aggregates', AggregatesController::class);
        Route::resource('attachments', AttachmentsController::class);
        Route::resource('booking.user', BookingUserController::class);
        Route::resource('delivery.user', DeliveryUserController::class);
        Route::resource('booking', BookingController::class);
        Route::resource('bookings', BookingController::class);
        Route::resource('notifications', NotificationsController::class);
        Route::resource('movements', MovementsController::class);
        Route::resource('movtypes', MovementTypesController::class);
        Route::resource('modtypes', ModifierTypesController::class);
        Route::resource('modifiers', ModifiersController::class);
        Route::resource('stats', StatisticsController::class);
    });
});
