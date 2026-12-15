<?php

namespace app\api\route;

use app\api\auth\controller\AuthController;
use app\api\auth\middleware\ApiAuthMiddleware;
use app\api\auth\middleware\ApiOptionalAuthMiddleware;
use app\api\category\controller\CategoryController;
use app\api\comment\controller\CommentController;
use app\api\friendLink\controller\FriendLinkController;
use app\api\home\controller\HomeController;
use app\api\home\controller\IndexController;
use app\api\navigation\controller\NavigationController;
use app\api\notice\controller\NoticeController;
use app\api\membership\controller\MembershipController;
use app\api\payment\controller\PaymentController;
use app\api\notification\controller\NotificationController;
use app\api\resource\controller\ResourceController;
use app\api\signin\controller\SignInController;
use app\api\tag\controller\TagController;
use app\api\site\controller\SiteController;
use app\api\upload\controller\UploadController;
use app\api\user\controller\UserController;
use app\common\route\RouteProviderInterface;
use Webman\Route;

final class RouteProvider implements RouteProviderInterface
{
    public static function registerRoutes(): void
    {
        $prefix = trim((string)env('APP_API_PREFIX', 'api'), '/');
        $base = $prefix === '' ? '/' : '/' . $prefix;

        Route::group($base, function () {
            Route::get('/index', [IndexController::class, 'index']);

            Route::group('/auth', function () {
                Route::post('/email-code', [AuthController::class, 'sendEmailCode']);
                Route::post('/email-code/verify', [AuthController::class, 'verifyEmailCode']);
                Route::post('/register', [AuthController::class, 'register']);
                Route::post('/login', [AuthController::class, 'login']);
                Route::get('/captcha', [AuthController::class, 'captcha']);
                Route::post('/refresh', [AuthController::class, 'refresh']);

                Route::group('', function () {
                    Route::get('/me', [AuthController::class, 'me']);
                    Route::post('/logout', [AuthController::class, 'logout']);
                })->middleware([ApiAuthMiddleware::class]);
            });

            // 公开只读
            Route::get('/site', [SiteController::class, 'index']);
            Route::get('/home', [HomeController::class, 'index']);
            Route::get('/navigations', [NavigationController::class, 'index'])
                ->middleware([ApiOptionalAuthMiddleware::class]);
            Route::get('/notices/active', [NoticeController::class, 'active']);
            Route::get('/friend-links', [FriendLinkController::class, 'index']);
            Route::get('/membership-levels', [MembershipController::class, 'index']);
            Route::post('/membership-orders', [MembershipController::class, 'purchase'])
                ->middleware([ApiAuthMiddleware::class]);
            Route::post('/payment/recharge', [PaymentController::class, 'recharge'])->middleware([ApiAuthMiddleware::class]);
            Route::get('/payment/orders/{no}', [PaymentController::class, 'status'])->middleware([ApiAuthMiddleware::class]);
            Route::get('/payment/account', [PaymentController::class, 'account'])->middleware([ApiAuthMiddleware::class]);
            Route::put('/payment/withdraw-account', [PaymentController::class, 'bindWithdrawAccount'])->middleware([ApiAuthMiddleware::class]);
            Route::post('/payment/withdrawals', [PaymentController::class, 'withdraw'])->middleware([ApiAuthMiddleware::class]);
            Route::post('/payment/alipay/notify', [PaymentController::class, 'alipayNotify']);
            Route::get('/payment/alipay/return', [PaymentController::class, 'alipayReturn']);

            Route::group('/categories', function () {
                Route::get('', [CategoryController::class, 'index']);
                Route::get('/{slug}/resources', [CategoryController::class, 'resources']);
                Route::get('/{slug}', [CategoryController::class, 'show']);
            });

            Route::group('/tags', function () {
                Route::get('/{slug}/resources', [TagController::class, 'resources']);
                Route::get('/{slug}', [TagController::class, 'show']);
            });

            Route::group('/resources', function () {
                Route::get('', [ResourceController::class, 'index']);
                Route::get('/{id}/chapters', [ResourceController::class, 'chapters']);
                Route::get('/{id}/comments', [CommentController::class, 'index'])
                    ->middleware([ApiOptionalAuthMiddleware::class]);
                Route::post('/{id}/comments', [CommentController::class, 'store'])
                    ->middleware([ApiAuthMiddleware::class]);
                Route::get('/{id}/access', [ResourceController::class, 'access'])
                    ->middleware([ApiOptionalAuthMiddleware::class]);
                Route::post('/{id}/download-links', [ResourceController::class, 'downloadLinks'])
                    ->middleware([ApiOptionalAuthMiddleware::class]);
                Route::post('/{id}/purchase', [PaymentController::class, 'purchaseResource'])
                    ->middleware([ApiAuthMiddleware::class]);
                Route::get('/{id}/hidden-content/{blockId}', [ResourceController::class, 'hiddenContent'])
                    ->middleware([ApiAuthMiddleware::class]);
                Route::post('/{id}/view', [ResourceController::class, 'view'])
                    ->middleware([ApiOptionalAuthMiddleware::class]);
                Route::post('/{id}/like', [ResourceController::class, 'like'])
                    ->middleware([ApiAuthMiddleware::class]);
                Route::post('/{id}/favorite', [ResourceController::class, 'favorite'])
                    ->middleware([ApiAuthMiddleware::class]);
                Route::post('/{id}/share', [ResourceController::class, 'share'])
                    ->middleware([ApiOptionalAuthMiddleware::class]);
                Route::get('/{id}', [ResourceController::class, 'show'])
                    ->middleware([ApiOptionalAuthMiddleware::class]);
            });

            Route::get('/chapters/{id}', [ResourceController::class, 'chapter'])
                ->middleware([ApiOptionalAuthMiddleware::class]);

            Route::post('/comments/{id}/like', [CommentController::class, 'like'])
                ->middleware([ApiAuthMiddleware::class]);

            Route::group('/signin', function () {
                Route::get('/status', [SignInController::class, 'status']);
                Route::get('/calendar', [SignInController::class, 'calendar']);
                Route::post('', [SignInController::class, 'checkIn']);
            })->middleware([ApiAuthMiddleware::class]);

            Route::group('/user', function () {
                Route::get('/overview', [UserController::class, 'overview']);
                Route::get('/assets', [UserController::class, 'assets']);
                Route::get('/orders', [UserController::class, 'orders']);
                Route::put('/profile', [UserController::class, 'updateProfile']);
                Route::get('/verification', [UserController::class, 'verification']);
                Route::post('/verification', [UserController::class, 'applyVerification']);
                Route::delete('/verification', [UserController::class, 'cancelVerification']);
            })->middleware([ApiAuthMiddleware::class]);

            Route::get('/users/search', [UserController::class, 'search'])->middleware([ApiOptionalAuthMiddleware::class]);
            Route::get('/users/{id}', [UserController::class, 'publicProfile'])->middleware([ApiOptionalAuthMiddleware::class]);
            Route::post('/users/{id}/follow', [UserController::class, 'toggleFollow'])->middleware([ApiAuthMiddleware::class]);

            Route::post('/uploads', [UploadController::class, 'upload'])
                ->middleware([ApiAuthMiddleware::class]);

            Route::group('/notifications', function () {
                Route::get('', [NotificationController::class, 'index']);
                Route::get('/unread-count', [NotificationController::class, 'unreadCount']);
                Route::post('/read', [NotificationController::class, 'markRead']);
                Route::delete('/{id}', [NotificationController::class, 'destroy']);
            })->middleware([ApiAuthMiddleware::class]);
        });
    }
}
