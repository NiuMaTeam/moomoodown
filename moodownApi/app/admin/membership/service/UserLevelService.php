<?php

namespace app\admin\membership\service;

use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\UserGrowthAccount;
use app\common\model\UserLevel;

class UserLevelService extends BasicService
{
    protected ?string $modelClass = UserLevel::class;

    /**
     * @return list<array<string, mixed>>
     */
    public function listLevels(?int $status = null): array
    {
        $query = UserLevel::query()
            ->with(['iconFile:id,url'])
            ->orderBy('sort')
            ->orderBy('level')
            ->orderBy('id');

        if ($status !== null) {
            $query->where('status', $status);
        }

        return $query->get()->map(fn (UserLevel $level) => $this->format($level))->all();
    }

    public function detail(int $id): array
    {
        /** @var UserLevel|null $level */
        $level = UserLevel::query()->with(['iconFile:id,url'])->find($id);
        if (!$level) {
            throw new BusinessException('用户等级不存在', 40441);
        }

        return $this->format($level);
    }

    public function create(array $data): array
    {
        $payload = $this->normalize($data);
        $this->assertUniqueLevel($payload['level']);

        /** @var UserLevel $level */
        $level = UserLevel::query()->create($payload);

        return $this->detail((int)$level->id);
    }

    public function update(int $id, array $data): array
    {
        /** @var UserLevel|null $level */
        $level = UserLevel::query()->find($id);
        if (!$level) {
            throw new BusinessException('用户等级不存在', 40441);
        }

        $payload = $this->normalize($data, true);
        if (isset($payload['level'])) {
            $this->assertUniqueLevel($payload['level'], $id);
        }
        if (isset($payload['min_experience'], $payload['max_experience'])
            && $payload['max_experience'] !== null
            && $payload['max_experience'] < $payload['min_experience']
        ) {
            throw new BusinessException('最高经验不能小于最低经验', 42243);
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
        /** @var UserLevel|null $level */
        $level = UserLevel::query()->find($id);
        if (!$level) {
            throw new BusinessException('用户等级不存在', 40441);
        }

        $used = UserGrowthAccount::query()->where('level_id', $id)->count();
        if ($used > 0) {
            throw new BusinessException("仍有 {$used} 位用户处于该等级，无法删除", 42242);
        }

        $level->delete();
    }

    /**
     * @return array<string, mixed>
     */
    protected function normalize(array $data, bool $partial = false): array
    {
        $fields = [
            'level', 'name', 'icon_file_id', 'color', 'min_experience', 'max_experience',
            'benefits', 'description', 'status', 'sort',
        ];

        $out = [];
        foreach ($fields as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }
            $value = $data[$field];
            if ($field === 'icon_file_id') {
                $out[$field] = ($value === null || $value === '' || (int)$value <= 0) ? null : (int)$value;
                continue;
            }
            if (in_array($field, ['level', 'min_experience', 'status', 'sort'], true)) {
                $out[$field] = (int)$value;
                continue;
            }
            if ($field === 'max_experience') {
                $out[$field] = ($value === null || $value === '') ? null : (int)$value;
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
            $out['min_experience'] = (int)($out['min_experience'] ?? 0);
            $out['color'] = (string)($out['color'] ?? '#94a3b8');
        }

        return $out;
    }

    protected function assertUniqueLevel(int $level, ?int $ignoreId = null): void
    {
        $query = UserLevel::query()->where('level', $level);
        if ($ignoreId) {
            $query->where('id', '<>', $ignoreId);
        }
        if ($query->exists()) {
            throw new BusinessException('等级数值已存在', 42244);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function format(UserLevel $level): array
    {
        return [
            'id' => (int)$level->id,
            'level' => (int)$level->level,
            'name' => (string)$level->name,
            'icon_file_id' => $level->icon_file_id ? (int)$level->icon_file_id : null,
            'icon_url' => (string)($level->iconFile?->url ?? ''),
            'color' => (string)($level->color ?? ''),
            'min_experience' => (int)$level->min_experience,
            'max_experience' => $level->max_experience !== null ? (int)$level->max_experience : null,
            'benefits' => $level->benefits ?? [],
            'description' => (string)($level->description ?? ''),
            'status' => (int)$level->status,
            'sort' => (int)$level->sort,
            'created_at' => (string)($level->created_at ?? ''),
            'updated_at' => (string)($level->updated_at ?? ''),
        ];
    }
}
