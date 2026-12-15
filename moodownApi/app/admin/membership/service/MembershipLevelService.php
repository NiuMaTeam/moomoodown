<?php

namespace app\admin\membership\service;

use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\MembershipLevel;
use app\common\model\MembershipOrder;
use app\common\model\ResourceMembershipRule;
use app\common\model\UserMembership;

class MembershipLevelService extends BasicService
{
    protected ?string $modelClass = MembershipLevel::class;

    /**
     * @return list<array<string, mixed>>
     */
    public function listLevels(?int $status = null): array
    {
        $query = MembershipLevel::query()
            ->with(['iconFile:id,url'])
            ->orderBy('sort')
            ->orderBy('id');

        if ($status !== null) {
            $query->where('status', $status);
        }

        return $query->get()->map(fn (MembershipLevel $level) => $this->format($level))->all();
    }

    public function detail(int $id): array
    {
        /** @var MembershipLevel|null $level */
        $level = MembershipLevel::query()->with(['iconFile:id,url'])->find($id);
        if (!$level) {
            throw new BusinessException('会员档位不存在', 40440);
        }

        return $this->format($level);
    }

    public function create(array $data): array
    {
        $payload = $this->normalize($data);
        $this->assertUniqueCode($payload['code']);

        /** @var MembershipLevel $level */
        $level = MembershipLevel::query()->create($payload);

        return $this->detail((int)$level->id);
    }

    public function update(int $id, array $data): array
    {
        /** @var MembershipLevel|null $level */
        $level = MembershipLevel::query()->find($id);
        if (!$level) {
            throw new BusinessException('会员档位不存在', 40440);
        }

        $payload = $this->normalize($data, true);
        if (isset($payload['code'])) {
            $this->assertUniqueCode($payload['code'], $id);
        }

        $level->fill($payload)->save();

        return $this->detail($id);
    }

    public function updateStatus(int $id, int $status): array
    {
        return $this->update($id, ['status' => $status]);
    }

    public function destroy(int $id): void
    {
        /** @var MembershipLevel|null $level */
        $level = MembershipLevel::query()->find($id);
        if (!$level) {
            throw new BusinessException('会员档位不存在', 40440);
        }

        $activeCount = UserMembership::query()
            ->where('membership_level_id', $id)
            ->where('status', 1)
            ->count();
        if ($activeCount > 0) {
            throw new BusinessException("仍有 {$activeCount} 位生效中会员使用该档位，无法删除，请改为停用", 42240);
        }

        $memberCount = UserMembership::query()
            ->where('membership_level_id', $id)
            ->count();
        if ($memberCount > 0) {
            throw new BusinessException("仍有 {$memberCount} 条会员记录关联该档位，无法删除，请改为停用", 42240);
        }

        $orderCount = MembershipOrder::query()
            ->where('membership_level_id', $id)
            ->count();
        if ($orderCount > 0) {
            throw new BusinessException("该档位已有 {$orderCount} 笔订单记录，无法删除，请改为停用", 42240);
        }

        $ruleCount = ResourceMembershipRule::query()
            ->where('membership_level_id', $id)
            ->count();
        if ($ruleCount > 0) {
            throw new BusinessException("仍有 {$ruleCount} 条资源会员规则关联该档位，无法删除，请改为停用", 42240);
        }

        try {
            $level->delete();
        } catch (\Illuminate\Database\QueryException $e) {
            // 兜底：有历史订单/外键关联时返回可读提示，避免直接抛出 SQL 1451
            if (str_contains($e->getMessage(), '1451') || str_contains($e->getMessage(), 'foreign key')) {
                throw new BusinessException('该档位仍有关联订单或会员记录，无法删除，请改为停用', 42240);
            }
            throw $e;
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function normalize(array $data, bool $partial = false): array
    {
        $fields = [
            'code', 'name', 'icon_file_id', 'color', 'price', 'original_price',
            'duration_days', 'discount_rate', 'daily_points', 'daily_download_limit',
            'benefits', 'description', 'status', 'sort',
        ];

        $out = [];
        foreach ($fields as $field) {
            if (!array_key_exists($field, $data)) {
                if ($partial) {
                    continue;
                }
                continue;
            }

            $value = $data[$field];
            if (in_array($field, ['icon_file_id'], true)) {
                $out[$field] = ($value === null || $value === '' || (int)$value <= 0) ? null : (int)$value;
                continue;
            }
            if (in_array($field, ['duration_days', 'daily_points', 'daily_download_limit', 'status', 'sort'], true)) {
                $out[$field] = (int)$value;
                continue;
            }
            if (in_array($field, ['price', 'original_price', 'discount_rate'], true)) {
                $out[$field] = $value === null || $value === '' ? 0 : $value;
                continue;
            }
            if ($field === 'benefits') {
                if (is_string($value) && $value !== '') {
                    $decoded = json_decode($value, true);
                    $out[$field] = json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
                } else {
                    $out[$field] = $value;
                }
                continue;
            }
            $out[$field] = $value;
        }

        if (!$partial) {
            $out['status'] = (int)($out['status'] ?? 1);
            $out['sort'] = (int)($out['sort'] ?? 0);
            $out['duration_days'] = (int)($out['duration_days'] ?? 30);
            $out['daily_points'] = (int)($out['daily_points'] ?? 0);
            $out['daily_download_limit'] = (int)($out['daily_download_limit'] ?? 0);
            $out['price'] = $out['price'] ?? 0;
            $out['original_price'] = $out['original_price'] ?? 0;
            $out['discount_rate'] = $out['discount_rate'] ?? 100;
            $out['color'] = (string)($out['color'] ?? '#64748b');
        }

        return $out;
    }

    protected function assertUniqueCode(string $code, ?int $ignoreId = null): void
    {
        $query = MembershipLevel::query()->where('code', $code);
        if ($ignoreId) {
            $query->where('id', '<>', $ignoreId);
        }
        if ($query->exists()) {
            throw new BusinessException('会员代码已存在', 42241);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function format(MembershipLevel $level): array
    {
        return [
            'id' => (int)$level->id,
            'code' => (string)$level->code,
            'name' => (string)$level->name,
            'icon_file_id' => $level->icon_file_id ? (int)$level->icon_file_id : null,
            'icon_url' => (string)($level->iconFile?->url ?? ''),
            'color' => (string)($level->color ?? ''),
            'price' => (string)$level->price,
            'original_price' => (string)$level->original_price,
            'duration_days' => (int)$level->duration_days,
            'discount_rate' => (string)$level->discount_rate,
            'daily_points' => (int)$level->daily_points,
            'daily_download_limit' => (int)$level->daily_download_limit,
            'benefits' => $level->benefits ?? [],
            'description' => (string)($level->description ?? ''),
            'status' => (int)$level->status,
            'sort' => (int)$level->sort,
            'created_at' => (string)($level->created_at ?? ''),
            'updated_at' => (string)($level->updated_at ?? ''),
        ];
    }
}
