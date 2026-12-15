<?php

namespace app\common\service;

use app\common\exception\BusinessException;
use app\common\model\EmailSendLog;
use PHPMailer\PHPMailer\Exception as MailerException;
use PHPMailer\PHPMailer\PHPMailer;
use support\Log;

class MailService
{
    public function __construct(
        protected ConfigService $configService = new ConfigService()
    ) {
    }

    /**
     * @param array{user_id?:int|null,mail_type?:string,content_summary?:string,is_html?:bool} $context
     */
    public function send(string $to, string $subject, string $body, array $context = []): bool
    {
        if (!$this->configService->getBool('mail.enabled', true)) {
            throw new BusinessException('邮件发送已关闭', 42210);
        }

        $mailType = (string)($context['mail_type'] ?? 'notice');
        $isHtml = (bool)($context['is_html'] ?? false);
        $summary = (string)($context['content_summary'] ?? mb_substr(trim(strip_tags($body)), 0, 200));
        $userId = $context['user_id'] ?? null;

        /** @var EmailSendLog $log */
        $log = EmailSendLog::query()->create([
            'user_id' => $userId,
            'email' => $to,
            'mail_type' => $mailType,
            'subject' => $subject,
            'content_summary' => $summary,
            'status' => 0,
            'provider_message_id' => null,
            'failure_reason' => '',
            'attempt_count' => 1,
            'sent_at' => null,
        ]);

        try {
            $mailer = strtolower((string)config('mail.mailer', 'log'));
            if ($mailer === 'log') {
                Log::info('mail.log_driver', [
                    'to' => $to,
                    'subject' => $subject,
                    'body' => $body,
                    'is_html' => $isHtml,
                    'mail_type' => $mailType,
                ]);
            } else {
                $this->sendViaSmtp($to, $subject, $body, $isHtml);
            }

            $log->status = 1;
            $log->sent_at = date('Y-m-d H:i:s');
            $log->save();
            return true;
        } catch (\Throwable $e) {
            $log->status = 2;
            $log->failure_reason = mb_substr($e->getMessage(), 0, 1000);
            $log->save();
            Log::error('mail.send_failed', [
                'to' => $to,
                'subject' => $subject,
                'error' => $e->getMessage(),
            ]);
            throw new BusinessException('邮件发送失败，请稍后重试', 42211);
        }
    }

    /**
     * 渲染邮件视图模板（app/common/view/mail/*.html）
     */
    public function renderTemplate(string $template, array $vars = []): string
    {
        $path = app_path() . '/common/view/mail/' . ltrim($template, '/') . '.html';
        if (!is_file($path)) {
            throw new BusinessException("邮件模板不存在：{$template}", 42219);
        }

        extract($vars, EXTR_SKIP);
        ob_start();
        include $path;
        return (string)ob_get_clean();
    }

    protected function sendViaSmtp(string $to, string $subject, string $body, bool $isHtml = false): void
    {
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = (string)config('mail.host');
            $mail->Port = (int)config('mail.port', 465);
            $mail->SMTPAuth = true;
            $mail->Username = (string)config('mail.username');
            $mail->Password = (string)config('mail.password');

            $encryption = strtolower((string)config('mail.encryption', 'ssl'));
            if ($encryption === 'ssl') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($encryption === 'tls') {
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            } else {
                $mail->SMTPSecure = '';
                $mail->SMTPAutoTLS = false;
            }

            $fromAddress = $this->configService->getString('mail.from_address') ?: (string)config('mail.from_address');
            $fromName = $this->configService->getString('mail.from_name') ?: (string)config('mail.from_name');

            $mail->CharSet = 'UTF-8';
            $mail->setFrom($fromAddress, $fromName);
            $mail->addAddress($to);
            $mail->Subject = $subject;
            if ($isHtml) {
                $mail->isHTML(true);
                $mail->Body = $body;
                $mail->AltBody = trim(preg_replace('/\s+/', ' ', strip_tags($body)) ?? '');
            } else {
                $mail->Body = $body;
                $mail->AltBody = $body;
            }
            $mail->send();
        } catch (MailerException $e) {
            throw new BusinessException($mail->ErrorInfo ?: $e->getMessage(), 42211);
        }
    }
}
