<?php

namespace app\admin\auth\middleware;

use app\common\service\AdminAuditService;
use support\Log;
use Throwable;
use Webman\Http\Request;
use Webman\Http\Response;
use Webman\MiddlewareInterface;

/**
 * 记录后台写操作到 mo_admin_operation_logs（跳过 GET/OPTIONS）。
 */
class AdminOperationLogMiddleware implements MiddlewareInterface
{
    protected AdminAuditService $audit;

    public function __construct()
    {
        $this->audit = new AdminAuditService();
    }

    public function process(Request $request, callable $handler): Response
    {
        $method = strtoupper($request->method());
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $handler($request);
        }

        try {
            $response = $handler($request);
            $this->write($request, $response, null);
            return $response;
        } catch (Throwable $e) {
            $this->write($request, null, $e);
            throw $e;
        }
    }

    protected function write(Request $request, ?Response $response, ?Throwable $exception): void
    {
        try {
            $path = '/' . ltrim((string)$request->path(), '/');
            [$module, $action, $targetType, $targetId, $description] = $this->resolveMeta($request, $path);

            $body = null;
            $responseCode = 0;
            $success = false;
            $errorMessage = '';

            if ($exception) {
                $errorMessage = $exception->getMessage();
                $responseCode = method_exists($exception, 'getCode') ? (int)$exception->getCode() : 500;
                if ($responseCode === 0) {
                    $responseCode = 500;
                }
            } elseif ($response) {
                $raw = (string)$response->rawBody();
                $json = json_decode($raw, true);
                if (is_array($json)) {
                    $responseCode = (int)($json['code'] ?? 0);
                    $success = $responseCode === 0;
                    if (!$success) {
                        $errorMessage = (string)($json['message'] ?? '');
                    }
                } else {
                    $responseCode = $response->getStatusCode();
                    $success = $responseCode >= 200 && $responseCode < 400;
                }
            }

            $post = $request->post();
            if (!is_array($post) || $post === []) {
                $decoded = json_decode((string)$request->rawBody(), true);
                $post = is_array($decoded) ? $decoded : [];
            }

            $this->audit->writeOperationLog(
                isset($request->admin_id) ? (int)$request->admin_id : null,
                $module,
                $action,
                $description,
                $targetType,
                $targetId,
                $request->method(),
                $path,
                $this->audit->sanitizeRequestData($post) ?: null,
                $responseCode,
                $success,
                $errorMessage,
                $request
            );
        } catch (Throwable $e) {
            Log::error('admin.operation_log.middleware_failed', ['message' => $e->getMessage()]);
        }
    }

    /**
     * @return array{0:string,1:string,2:string,3:string,4:string}
     */
    protected function resolveMeta(Request $request, string $path): array
    {
        $method = strtoupper($request->method());
        $prefix = trim((string)env('APP_ADMIN_PREFIX', 'admin'), '/');
        $relative = $path;
        if ($prefix !== '' && str_starts_with($relative, '/' . $prefix)) {
            $relative = substr($relative, strlen($prefix) + 1) ?: '/';
        }
        $relative = '/' . ltrim($relative, '/');
        $parts = array_values(array_filter(explode('/', trim($relative, '/'))));

        $module = $parts[0] ?? 'admin';
        $targetType = $module;
        $targetId = '';
        $action = match ($method) {
            'POST' => 'create',
            'PUT', 'PATCH' => 'update',
            'DELETE' => 'delete',
            default => strtolower($method),
        };

        // /auth/logout
        if (($parts[0] ?? '') === 'auth') {
            $module = 'auth';
            $targetType = 'admin_session';
            $action = $parts[1] ?? $action;
            return [$module, $action, $targetType, $targetId, '管理员' . $action];
        }

        // /categories/{id}/page-config
        if (($parts[0] ?? '') === 'categories') {
            $module = 'category';
            $targetType = 'category';
            if (isset($parts[1]) && ctype_digit($parts[1])) {
                $targetId = $parts[1];
            }
            if (($parts[2] ?? '') === 'page-config') {
                $action = $method === 'PUT' ? 'save_page_config' : 'page_config';
                return [$module, $action, $targetType, $targetId, '分类页面配置'];
            }
            if ($method === 'POST' && !isset($parts[1])) {
                $action = 'create';
            } elseif ($method === 'DELETE') {
                $action = 'delete';
            } elseif (in_array($method, ['PUT', 'PATCH'], true)) {
                $action = 'update';
            }
            return [$module, $action, $targetType, $targetId, '分类' . $action];
        }

        // /uploads/*
        if (($parts[0] ?? '') === 'uploads') {
            $module = 'upload';
            $targetType = 'file';
            $action = $parts[1] ?? 'upload';
            return [$module, $action, $targetType, $targetId, '上传' . $action];
        }

        // /files/*
        if (($parts[0] ?? '') === 'files') {
            $module = 'file';
            $targetType = 'file';
            if (isset($parts[1]) && ctype_digit($parts[1])) {
                $targetId = $parts[1];
            }
            if (($parts[1] ?? '') === 'upload') {
                $action = 'upload';
            }
            $label = match ($action) {
                'upload' => '文件上传',
                'delete' => '文件删除',
                default => '文件' . $action,
            };
            return [$module, $action, $targetType, $targetId, $label];
        }

        if (isset($parts[1]) && (ctype_digit($parts[1]) || preg_match('/^\d+$/', $parts[1]))) {
            $targetId = $parts[1];
        }

        return [$module, $action, $targetType, $targetId, $module . ' ' . $action];
    }
}
