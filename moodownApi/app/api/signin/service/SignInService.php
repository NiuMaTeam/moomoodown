<?php

namespace app\api\signin\service;

use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\UserGrowthAccount;
use app\common\model\UserGrowthLog;
use app\common\model\UserLevel;
use app\common\model\UserMembership;
use app\common\model\UserPointAccount;
use app\common\model\UserPointLog;
use app\common\model\UserSignIn;
use app\common\service\ConfigService;
use support\Db;
use support\Request;

class SignInService extends BasicService
{
    protected ?string $modelClass = UserSignIn::class;

    public function __construct(
        protected ConfigService $configService = new ConfigService()
    ) {
        parent::__construct();
    }

    /**
     * @return array<string, mixed>
     */
    public function status(int $userId): array
    {
        $rules = $this->rules();
        $today = date('Y-m-d');
        $todayRecord = $this->findByDate($userId, $today);
        $consecutive = $todayRecord
            ? (int)$todayRecord->consecutive_days
            : $this->previewConsecutiveDays($userId, $today, $rules['reset_on_break']);

        $membershipPoints = $this->membershipDailyPoints($userId);
        $bonusEligible = $consecutive >= $rules['consecutive_days'];
        // 若今日未签，预览用「签到后」的连续天数判断奖励
        if (!$todayRecord) {
            $bonusEligible = $this->previewConsecutiveDays($userId, $today, $rules['reset_on_break']) >= $rules['consecutive_days'];
        }
        $bonusPoints = $bonusEligible ? $rules['bonus_points'] : 0;
        $estimated = $rules['base_points'] + $bonusPoints + $membershipPoints;
        $completedDays = $todayRecord
            ? (int)$todayRecord->consecutive_days
            : max(0, $this->lastConsecutiveDays($userId));
        $rewardSchedule = [];
        for ($day = 1; $day <= 7; $day++) {
            $dayBonus = $day === $rules['consecutive_days'] ? $rules['bonus_points'] : 0;
            $rewardSchedule[] = [
                'day' => $day,
                'base_points' => $rules['base_points'],
                'bonus_points' => $dayBonus,
                'membership_points' => $membershipPoints,
                'total_points' => $rules['base_points'] + $dayBonus + $membershipPoints,
                'experience' => $rules['experience'],
                'completed' => $day <= $completedDays,
            ];
        }
        $growthAccount = UserGrowthAccount::query()
            ->with('level:id,level,name,min_experience,max_experience')
            ->where('user_id', $userId)
            ->first();
        $currentLevel = $growthAccount?->level;
        $currentExperience = (int)($growthAccount?->experience ?? 0);
        $levelMinimum = (int)($currentLevel?->min_experience ?? 0);
        $nextLevel = UserLevel::query()
            ->where('status', 1)
            ->where('min_experience', '>', $levelMinimum)
            ->orderBy('min_experience')
            ->first(['level', 'name', 'min_experience']);
        $nextExperience = $nextLevel ? (int)$nextLevel->min_experience : null;
        $levelSpan = $nextExperience !== null ? max(1, $nextExperience - $levelMinimum) : 0;
        $levelProgress = $nextExperience !== null
            ? min(100, max(0, (int)round((($currentExperience - $levelMinimum) / $levelSpan) * 100)))
            : 100;

        return [
            'enabled' => $rules['enabled'],
            'signed_today' => (bool)$todayRecord,
            'sign_date' => $today,
            'consecutive_days' => $todayRecord
                ? (int)$todayRecord->consecutive_days
                : max(0, $this->lastConsecutiveDays($userId)),
            'preview_consecutive_days' => $todayRecord
                ? (int)$todayRecord->consecutive_days
                : $this->previewConsecutiveDays($userId, $today, $rules['reset_on_break']),
            'base_points' => $rules['base_points'],
            'bonus_points' => $bonusPoints,
            'membership_points' => $membershipPoints,
            'estimated_points' => $estimated,
            'experience' => $rules['experience'],
            'consecutive_threshold' => $rules['consecutive_days'],
            'reward_schedule' => $rewardSchedule,
            'growth_progress' => [
                'level' => (int)($currentLevel?->level ?? 1),
                'level_name' => (string)($currentLevel?->name ?? '新用户'),
                'experience' => $currentExperience,
                'level_min_experience' => $levelMinimum,
                'next_level' => $nextLevel ? (int)$nextLevel->level : null,
                'next_level_name' => $nextLevel ? (string)$nextLevel->name : null,
                'next_level_experience' => $nextExperience,
                'remaining_experience' => $nextExperience !== null ? max(0, $nextExperience - $currentExperience) : 0,
                'progress_percent' => $levelProgress,
                'is_max_level' => $nextLevel === null,
            ],
            'today_reward' => $todayRecord ? [
                'total_points' => (int)$todayRecord->total_points,
                'base_points' => (int)$todayRecord->base_points,
                'bonus_points' => (int)$todayRecord->bonus_points,
                'membership_points' => (int)$todayRecord->membership_points,
                'experience' => (int)$todayRecord->experience,
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function calendar(int $userId, int $year, int $month): array
    {
        if ($year < 2000 || $year > 2100 || $month < 1 || $month > 12) {
            throw new BusinessException('月份参数无效', 42271);
        }

        $start = sprintf('%04d-%02d-01', $year, $month);
        $end = date('Y-m-t', strtotime($start));

        $dates = UserSignIn::query()
            ->where('user_id', $userId)
            ->whereBetween('sign_date', [$start, $end])
            ->orderBy('sign_date')
            ->pluck('sign_date')
            ->map(function ($date) {
                if ($date instanceof \DateTimeInterface) {
                    return $date->format('Y-m-d');
                }
                return substr((string)$date, 0, 10);
            })
            ->values()
            ->all();

        $status = $this->status($userId);

        return [
            'year' => $year,
            'month' => $month,
            'signed_dates' => $dates,
            'signed_today' => $status['signed_today'],
            'consecutive_days' => $status['consecutive_days'],
            'enabled' => $status['enabled'],
            'estimated_points' => $status['estimated_points'],
            'experience' => $status['experience'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function checkIn(int $userId, Request $request): array
    {
        $rules = $this->rules();
        if (!$rules['enabled']) {
            throw new BusinessException('签到功能暂未开放', 42272);
        }

        $today = date('Y-m-d');
        if ($this->findByDate($userId, $today)) {
            throw new BusinessException('今日已签到', 42273);
        }

        return Db::transaction(function () use ($userId, $today, $rules, $request) {
            $consecutive = $this->previewConsecutiveDays($userId, $today, $rules['reset_on_break']);
            $membershipPoints = $this->membershipDailyPoints($userId);
            $bonusPoints = $consecutive >= $rules['consecutive_days'] ? $rules['bonus_points'] : 0;
            $basePoints = $rules['base_points'];
            $totalPoints = $basePoints + $bonusPoints + $membershipPoints;
            $experience = $rules['experience'];

            /** @var UserSignIn $record */
            $record = UserSignIn::query()->create([
                'user_id' => $userId,
                'sign_date' => $today,
                'consecutive_days' => $consecutive,
                'base_points' => $basePoints,
                'bonus_points' => $bonusPoints,
                'membership_points' => $membershipPoints,
                'total_points' => $totalPoints,
                'experience' => $experience,
                'ip_address' => (string)$request->getRealIp(),
            ]);

            $pointsBalance = $this->creditPoints($userId, $totalPoints, (int)$record->id);
            $growth = $this->creditExperience($userId, $experience, (int)$record->id);

            return [
                'signed_today' => true,
                'sign_date' => $today,
                'consecutive_days' => $consecutive,
                'base_points' => $basePoints,
                'bonus_points' => $bonusPoints,
                'membership_points' => $membershipPoints,
                'total_points' => $totalPoints,
                'experience' => $experience,
                'points' => $pointsBalance,
                'level' => $growth['level'],
                'level_name' => $growth['level_name'],
            ];
        });
    }

    /**
     * @return array{enabled:bool,base_points:int,experience:int,bonus_points:int,consecutive_days:int,reset_on_break:bool}
     */
    protected function rules(): array
    {
        return [
            'enabled' => $this->configService->getBool('sign_in.enabled', true),
            'base_points' => max(0, $this->configService->getInt('sign_in.base_points', 5)),
            'experience' => max(0, $this->configService->getInt('sign_in.experience', 10)),
            'bonus_points' => max(0, $this->configService->getInt('sign_in.bonus_points', 2)),
            'consecutive_days' => max(1, $this->configService->getInt('sign_in.consecutive_days', 7)),
            'reset_on_break' => $this->configService->getBool('sign_in.reset_on_break', true),
        ];
    }

    protected function findByDate(int $userId, string $date): ?UserSignIn
    {
        /** @var UserSignIn|null $record */
        $record = UserSignIn::query()
            ->where('user_id', $userId)
            ->whereDate('sign_date', $date)
            ->first();

        return $record;
    }

    protected function lastConsecutiveDays(int $userId): int
    {
        $latest = UserSignIn::query()
            ->where('user_id', $userId)
            ->orderByDesc('sign_date')
            ->orderByDesc('id')
            ->first(['consecutive_days', 'sign_date']);

        return $latest ? (int)$latest->consecutive_days : 0;
    }

    protected function previewConsecutiveDays(int $userId, string $today, bool $resetOnBreak): int
    {
        $yesterday = date('Y-m-d', strtotime($today . ' -1 day'));
        $yesterdayRecord = $this->findByDate($userId, $yesterday);

        if ($yesterdayRecord) {
            return (int)$yesterdayRecord->consecutive_days + 1;
        }

        if (!$resetOnBreak) {
            return $this->lastConsecutiveDays($userId) + 1;
        }

        return 1;
    }

    protected function membershipDailyPoints(int $userId): int
    {
        $now = date('Y-m-d H:i:s');
        /** @var UserMembership|null $membership */
        $membership = UserMembership::query()
            ->with('membershipLevel:id,daily_points,status')
            ->where('user_id', $userId)
            ->where('status', 1)
            ->where(function ($q) use ($now) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', $now);
            })
            ->first();

        if (!$membership?->membershipLevel || (int)$membership->membershipLevel->status !== 1) {
            return 0;
        }

        return max(0, (int)$membership->membershipLevel->daily_points);
    }

    protected function creditPoints(int $userId, int $points, int $signInId): int
    {
        if ($points <= 0) {
            $account = $this->ensurePointAccount($userId);
            return (int)$account->points;
        }

        $account = $this->ensurePointAccount($userId);
        $before = (int)$account->points;
        $after = $before + $points;

        UserPointAccount::query()->where('id', (int)$account->id)->update([
            'points' => $after,
            'total_earned' => (int)$account->total_earned + $points,
            'version' => (int)$account->version + 1,
        ]);

        UserPointLog::query()->create([
            'user_id' => $userId,
            'account_id' => (int)$account->id,
            'transaction_no' => 'PT' . date('ymdHis') . random_int(1000, 9999),
            'business_type' => 'signin',
            'business_id' => (string)$signInId,
            'change_type' => 1,
            'points' => $points,
            'points_before' => $before,
            'points_after' => $after,
            'frozen_before' => (int)$account->frozen_points,
            'frozen_after' => (int)$account->frozen_points,
            'remark' => '每日签到奖励',
            'operator_type' => 'system',
            'operator_id' => null,
        ]);

        return $after;
    }

    /**
     * @return array{level:int,level_name:string}
     */
    protected function creditExperience(int $userId, int $experience, int $signInId): array
    {
        $account = $this->ensureGrowthAccount($userId);
        $before = (int)$account->experience;
        $after = $before + max(0, $experience);

        if ($experience > 0) {
            UserGrowthLog::query()->create([
                'user_id' => $userId,
                'transaction_no' => 'EX' . date('ymdHis') . random_int(1000, 9999),
                'business_type' => 'signin',
                'business_id' => (string)$signInId,
                'change_type' => 1,
                'experience' => $experience,
                'experience_before' => $before,
                'experience_after' => $after,
                'remark' => '每日签到经验',
            ]);
        }

        $level = $this->resolveLevelByExperience($after);
        UserGrowthAccount::query()->where('id', (int)$account->id)->update([
            'experience' => $after,
            'total_earned' => (int)$account->total_earned + max(0, $experience),
            'level_id' => $level?->id,
            'version' => (int)$account->version + 1,
        ]);

        return [
            'level' => (int)($level?->level ?? 1),
            'level_name' => (string)($level?->name ?? '新用户'),
        ];
    }

    protected function ensurePointAccount(int $userId): UserPointAccount
    {
        return UserPointAccount::query()->firstOrCreate(
            ['user_id' => $userId],
            [
                'points' => 0,
                'frozen_points' => 0,
                'total_earned' => 0,
                'total_spent' => 0,
                'status' => 1,
                'version' => 0,
            ]
        );
    }

    protected function ensureGrowthAccount(int $userId): UserGrowthAccount
    {
        $level = $this->resolveLevelByExperience(0);

        return UserGrowthAccount::query()->firstOrCreate(
            ['user_id' => $userId],
            [
                'level_id' => $level?->id,
                'experience' => 0,
                'total_earned' => 0,
                'version' => 0,
            ]
        );
    }

    protected function resolveLevelByExperience(int $experience): ?UserLevel
    {
        /** @var UserLevel|null $level */
        $level = UserLevel::query()
            ->where('status', 1)
            ->where('min_experience', '<=', $experience)
            ->where(function ($q) use ($experience) {
                $q->whereNull('max_experience')->orWhere('max_experience', '>=', $experience);
            })
            ->orderByDesc('level')
            ->first();

        if ($level) {
            return $level;
        }

        return UserLevel::query()->where('status', 1)->orderBy('level')->first();
    }
}
