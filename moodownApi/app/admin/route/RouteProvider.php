<?php

namespace app\admin\route;

use app\admin\baiduPan\controller\BaiduPanController;
use app\admin\auth\controller\AuthController;
use app\admin\auth\middleware\AdminAuthMiddleware;
use app\admin\auth\middleware\AdminCapabilityMiddleware;
use app\admin\auth\middleware\AdminSettingCapabilityMiddleware;
use app\admin\auth\middleware\AdminOperationLogMiddleware;
use app\admin\banner\controller\BannerController;
use app\admin\category\controller\CategoryController;
use app\admin\comment\controller\CommentController;
use app\admin\dashboard\controller\DashboardController;
use app\admin\file\controller\FileController;
use app\admin\friendLink\controller\FriendLinkController;
use app\admin\homeSection\controller\HomeSectionController;
use app\admin\membership\controller\MembershipLevelController;
use app\admin\membership\controller\UserLevelController;
use app\admin\navigation\controller\NavigationController;
use app\admin\notice\controller\NoticeController;
use app\admin\order\controller\OrderController;
use app\admin\resource\controller\ResourceController;
use app\admin\resource\controller\SerialChapterController;
use app\admin\system\controller\AdminUserController;
use app\admin\system\controller\ConfigController;
use app\admin\system\controller\IndexController;
use app\admin\system\controller\RoleController;
use app\admin\testData\controller\TestDataController;
use app\admin\upload\controller\UploadController;
use app\admin\user\controller\UserController;
use app\admin\verification\controller\VerificationController;
use app\common\route\RouteProviderInterface;
use Webman\Route;

final class RouteProvider implements RouteProviderInterface
{
    public static function registerRoutes(): void
    {
        $prefix = trim((string)env('APP_ADMIN_PREFIX', 'admin'), '/');
        $base = $prefix === '' ? '/' : '/' . $prefix;

        Route::group($base, function () {
            // 公开接口
            Route::post('/auth/login', [AuthController::class, 'login']);
            Route::get('/auth/captcha', [AuthController::class, 'captcha']);
            Route::post('/auth/refresh', [AuthController::class, 'refresh']);
            // 百度网盘 OAuth 回调（浏览器跳转，无登录态）
            Route::get('/baidu-pan/oauth/callback', [BaiduPanController::class, 'callback']);

            // 需管理员登录
            Route::group('', function () {
                Route::get('/auth/me', [AuthController::class, 'me']);
                Route::post('/auth/logout', [AuthController::class, 'logout']);

                Route::get('/', [IndexController::class, 'index']);
                Route::get('/admin-users', [AdminUserController::class, 'index']);
                Route::group('/roles', function () {
                    Route::get('', [RoleController::class, 'index']);
                    Route::get('/capabilities', [RoleController::class, 'capabilities']);
                    Route::get('/users', [RoleController::class, 'users']);
                    Route::post('', [RoleController::class, 'store']);
                    Route::put('/{id}', [RoleController::class, 'update']);
                    Route::put('/{id}/capabilities', [RoleController::class, 'saveCapabilities']);
                    Route::put('/users/{id}', [RoleController::class, 'saveUserRoles']);
                })->middleware(new AdminCapabilityMiddleware('role.manage'));

                Route::group('/dashboard', function () {
                    Route::get('/summary', [DashboardController::class, 'summary']);
                    Route::get('/trends', [DashboardController::class, 'trends']);
                })->middleware(new AdminCapabilityMiddleware('dashboard.view'));

                Route::group('/baidu-pan', function () {
                    Route::get('/status', [BaiduPanController::class, 'status']);
                    Route::get('/oauth/url', [BaiduPanController::class, 'authorizeUrl']);
                    Route::post('/unbind', [BaiduPanController::class, 'unbind']);
                    Route::get('/files', [BaiduPanController::class, 'files']);
                    Route::post('/import', [BaiduPanController::class, 'import']);
                    Route::post('/download-url', [BaiduPanController::class, 'downloadUrl']);
                    Route::post('/share', [BaiduPanController::class, 'share']);
                })->middleware(AdminSettingCapabilityMiddleware::class);

                Route::group('/users', function () {
                    Route::get('', [UserController::class, 'index'])->middleware(new AdminCapabilityMiddleware('user.view'));
                    Route::get('/{id}', [UserController::class, 'show'])->middleware(new AdminCapabilityMiddleware('user.view'));
                    Route::patch('/{id}/status', [UserController::class, 'updateStatus'])->middleware(new AdminCapabilityMiddleware('user.manage'));
                    Route::post('/{id}/membership', [UserController::class, 'grantMembership'])->middleware(new AdminCapabilityMiddleware('membership.manage'));
                    Route::delete('/{id}/membership', [UserController::class, 'cancelMembership'])->middleware(new AdminCapabilityMiddleware('membership.manage'));
                    Route::delete('/{id}/verification', [UserController::class, 'cancelVerification'])->middleware(new AdminCapabilityMiddleware('user.manage'));
                    Route::post('/{id}/reset-password', [UserController::class, 'resetPassword'])->middleware(new AdminCapabilityMiddleware('user.manage'));
                });

                Route::group('/verifications', function () {
                    Route::get('/types', [VerificationController::class, 'types']);
                    Route::post('/types', [VerificationController::class, 'storeType']);
                    Route::put('/types/{id}', [VerificationController::class, 'updateType']);
                    Route::delete('/types/{id}', [VerificationController::class, 'destroyType']);
                    Route::get('/applications', [VerificationController::class, 'applications']);
                    Route::put('/applications/{id}/review', [VerificationController::class, 'review']);
                })->middleware(new AdminCapabilityMiddleware('user.manage'));

                Route::group('/membership-levels', function () {
                    Route::get('', [MembershipLevelController::class, 'index']);
                    Route::post('', [MembershipLevelController::class, 'store']);
                    Route::get('/{id}', [MembershipLevelController::class, 'show']);
                    Route::put('/{id}', [MembershipLevelController::class, 'update']);
                    Route::patch('/{id}/status', [MembershipLevelController::class, 'updateStatus']);
                    Route::delete('/{id}', [MembershipLevelController::class, 'destroy']);
                })->middleware(new AdminCapabilityMiddleware('membership.manage'));

                Route::group('/user-levels', function () {
                    Route::get('', [UserLevelController::class, 'index']);
                    Route::post('', [UserLevelController::class, 'store']);
                    Route::get('/{id}', [UserLevelController::class, 'show']);
                    Route::put('/{id}', [UserLevelController::class, 'update']);
                    Route::patch('/{id}/status', [UserLevelController::class, 'updateStatus']);
                    Route::delete('/{id}', [UserLevelController::class, 'destroy']);
                })->middleware(new AdminCapabilityMiddleware('membership.manage'));

                Route::group('/categories', function () {
                    Route::get('', [CategoryController::class, 'index']);
                    Route::get('/tree', [CategoryController::class, 'tree']);
                    Route::post('', [CategoryController::class, 'store']);
                    // 静态路径放在 {id} 之前
                    Route::get('/{id}/page-config', [CategoryController::class, 'pageConfig']);
                    Route::put('/{id}/page-config', [CategoryController::class, 'savePageConfig']);
                    Route::get('/{id}', [CategoryController::class, 'show']);
                    Route::put('/{id}', [CategoryController::class, 'update']);
                    Route::delete('/{id}', [CategoryController::class, 'destroy']);
                })->middleware(new AdminCapabilityMiddleware('category.manage'));

                Route::group('/uploads', function () {
                    Route::post('/token', [UploadController::class, 'token']);
                    Route::post('', [UploadController::class, 'upload']);
                    Route::post('/complete', [UploadController::class, 'complete']);
                })->middleware(new AdminCapabilityMiddleware('file.manage'));

                Route::group('/files', function () {
                    Route::get('', [FileController::class, 'index']);
                    Route::post('/upload', [FileController::class, 'upload']);
                    Route::get('/{id}', [FileController::class, 'show']);
                    Route::post('/{id}/download-url', [FileController::class, 'downloadUrl']);
                    Route::delete('/{id}', [FileController::class, 'destroy']);
                })->middleware(new AdminCapabilityMiddleware('file.manage'));

                Route::group('/resources', function () {
                    Route::get('', [ResourceController::class, 'index'])->middleware(new AdminCapabilityMiddleware('resource.view'));
                    Route::post('', [ResourceController::class, 'store'])->middleware(new AdminCapabilityMiddleware('resource.create'));
                    Route::get('/{id}/chapters', [SerialChapterController::class, 'index'])->middleware(new AdminCapabilityMiddleware('resource.chapter.manage'));
                    Route::post('/{id}/chapters/import', [SerialChapterController::class, 'import'])->middleware(new AdminCapabilityMiddleware('resource.chapter.manage'));
                    Route::post('/{id}/file-tree/rebuild', [ResourceController::class, 'rebuildFileTree'])->middleware(new AdminCapabilityMiddleware('resource.edit'));
                    Route::put('/{id}/chapters/access', [SerialChapterController::class, 'batchAccess'])->middleware(new AdminCapabilityMiddleware('resource.chapter.manage'));
                    Route::post('/{id}/chapters', [SerialChapterController::class, 'store'])->middleware(new AdminCapabilityMiddleware('resource.chapter.manage'));
                    Route::delete('/{id}/chapters/{chapterId}', [SerialChapterController::class, 'destroy'])->middleware(new AdminCapabilityMiddleware('resource.chapter.manage'));
                    Route::get('/{id}', [ResourceController::class, 'show'])->middleware(new AdminCapabilityMiddleware('resource.view'));
                    Route::put('/{id}', [ResourceController::class, 'update'])->middleware(new AdminCapabilityMiddleware('resource.edit'));
                    Route::delete('/{id}', [ResourceController::class, 'destroy'])->middleware(new AdminCapabilityMiddleware('resource.delete'));
                    Route::post('/{id}/approve', [ResourceController::class, 'approve'])->middleware(new AdminCapabilityMiddleware('resource.review'));
                    Route::post('/{id}/reject', [ResourceController::class, 'reject'])->middleware(new AdminCapabilityMiddleware('resource.review'));
                    Route::post('/{id}/offline', [ResourceController::class, 'offline'])->middleware(new AdminCapabilityMiddleware('resource.review'));
                });

                Route::group('/navigations', function () {
                    Route::get('', [NavigationController::class, 'index']);
                    Route::post('', [NavigationController::class, 'store']);
                    Route::put('/reorder', [NavigationController::class, 'reorder']);
                    Route::post('/from-categories', [NavigationController::class, 'fromCategories']);
                    Route::post('/copy-from', [NavigationController::class, 'copyFrom']);
                    Route::put('/{id}', [NavigationController::class, 'update']);
                    Route::delete('/{id}', [NavigationController::class, 'destroy']);
                })->middleware(new AdminCapabilityMiddleware('navigation.manage'));

                Route::group('/orders', function () {
                    Route::get('', [OrderController::class, 'index'])->middleware(new AdminCapabilityMiddleware('order.view'));
                    Route::get('/{id}', [OrderController::class, 'show'])->middleware(new AdminCapabilityMiddleware('order.view'));
                    Route::post('/{id}/close', [OrderController::class, 'close'])->middleware(new AdminCapabilityMiddleware('order.refund'));
                    Route::post('/{id}/refund', [OrderController::class, 'refund'])->middleware(new AdminCapabilityMiddleware('order.refund'));
                });

                Route::group('/comments', function () {
                    Route::get('', [CommentController::class, 'index']);
                    Route::get('/risk-config', [CommentController::class, 'riskConfig']);
                    Route::post('/batch-status', [CommentController::class, 'batchStatus']);
                    Route::get('/{id}', [CommentController::class, 'show']);
                    Route::post('/{id}/approve', [CommentController::class, 'approve']);
                    Route::post('/{id}/hide', [CommentController::class, 'hide']);
                    Route::post('/{id}/reject', [CommentController::class, 'reject']);
                    Route::patch('/{id}/status', [CommentController::class, 'updateStatus']);
                    Route::delete('/{id}', [CommentController::class, 'destroy']);
                })->middleware(new AdminCapabilityMiddleware('comment.manage'));

                Route::group('/banners', function () {
                    Route::get('', [BannerController::class, 'index']);
                    Route::post('', [BannerController::class, 'store']);
                    Route::get('/{id}', [BannerController::class, 'show']);
                    Route::put('/{id}', [BannerController::class, 'update']);
                    Route::patch('/{id}/status', [BannerController::class, 'updateStatus']);
                    Route::delete('/{id}', [BannerController::class, 'destroy']);
                })->middleware(new AdminCapabilityMiddleware('banner.manage'));

                Route::group('/notices', function () {
                    Route::get('', [NoticeController::class, 'index']);
                    Route::post('', [NoticeController::class, 'store']);
                    Route::put('/{id}', [NoticeController::class, 'update']);
                    Route::patch('/{id}/status', [NoticeController::class, 'updateStatus']);
                    Route::delete('/{id}', [NoticeController::class, 'destroy']);
                })->middleware(new AdminCapabilityMiddleware('home.manage'));

                Route::group('/friend-links', function () {
                    Route::get('', [FriendLinkController::class, 'index']);
                    Route::post('', [FriendLinkController::class, 'store']);
                    Route::put('/{id}', [FriendLinkController::class, 'update']);
                    Route::patch('/{id}/status', [FriendLinkController::class, 'updateStatus']);
                    Route::delete('/{id}', [FriendLinkController::class, 'destroy']);
                })->middleware(new AdminCapabilityMiddleware('home.manage'));

                Route::group('/home-sections', function () {
                    Route::get('', [HomeSectionController::class, 'index']);
                    Route::post('', [HomeSectionController::class, 'store']);
                    Route::put('/reorder', [HomeSectionController::class, 'reorder']);
                    Route::get('/{id}', [HomeSectionController::class, 'show']);
                    Route::put('/{id}', [HomeSectionController::class, 'update']);
                    Route::put('/{id}/items', [HomeSectionController::class, 'saveItems']);
                    Route::patch('/{id}/status', [HomeSectionController::class, 'updateStatus']);
                    Route::delete('/{id}', [HomeSectionController::class, 'destroy']);
                })->middleware(new AdminCapabilityMiddleware('home.manage'));

                Route::group('/settings', function () {
                    Route::get('/groups', [ConfigController::class, 'groups']);
                    Route::post('/groups', [ConfigController::class, 'storeGroup']);
                    Route::put('/groups/{id}', [ConfigController::class, 'updateGroup']);
                    Route::delete('/groups/{id}', [ConfigController::class, 'destroyGroup']);
                    Route::get('/items', [ConfigController::class, 'items']);
                    Route::post('/items', [ConfigController::class, 'storeItem']);
                    Route::put('/items/{id}', [ConfigController::class, 'updateItem']);
                    Route::delete('/items/{id}', [ConfigController::class, 'destroyItem']);
                    Route::get('/{group}', [ConfigController::class, 'index']);
                    Route::put('/{group}', [ConfigController::class, 'update']);
                })->middleware(new AdminCapabilityMiddleware('setting.system'));

                Route::group('/test-data', function () {
                    Route::get('', [TestDataController::class, 'summary']);
                    Route::post('/generate', [TestDataController::class, 'generate']);
                    Route::post('/cleanup', [TestDataController::class, 'cleanup']);
                })->middleware(new AdminCapabilityMiddleware('setting.system'));
            })->middleware([AdminAuthMiddleware::class, AdminOperationLogMiddleware::class]);
        });
    }
}
