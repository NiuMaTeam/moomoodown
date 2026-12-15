<?php

namespace app\common\process;

/**
 * 业务自定义进程约定：放在 app/{模块}/process/{类名}.php，
 * 由 ProcessDiscover 扫描并合并进 config/process.php。
 *
 * app/common/process 下的 Http、Monitor 等不需实现本接口。
 */
interface RegistersAsCustomProcess
{
    /** 进程唯一标识，对应 config 数组 key（勿与 webman、monitor 重复） */
    public static function processName(): string;

    /**
     * Webman 进程配置（不含 handler，扫描器会自动补上）
     *
     * @return array<string, mixed>
     */
    public static function processConfig(): array;
}
