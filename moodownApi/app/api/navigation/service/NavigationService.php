<?php

namespace app\api\navigation\service;

use app\api\support\ApiPresenter;
use app\common\BasicService;
use app\common\exception\BusinessException;
use app\common\model\NavigationItem;

class NavigationService extends BasicService
{
    private const LOCATIONS = ['header', 'footer'];

    /**
     * @return array{location:string,items:list<array>}
     */
    public function tree(string $location, ?int $userId = null, bool $isMember = false): array
    {
        $location = trim($location);
        if (!in_array($location, self::LOCATIONS, true)) {
            throw new BusinessException('无效的导航位置', 42201);
        }

        $rows = NavigationItem::query()
            ->with(['iconFile:id,url,path,original_name,file_type,extension', 'targetCategory:id,name,slug', 'targetResource:id,title,slug,status'])
            ->where('location', $location)
            ->where('status', 1)
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        $byParent = [];
        foreach ($rows as $row) {
            if (!$this->visibleFor($row, $userId, $isMember)) {
                continue;
            }
            $pid = $row->parent_id === null ? 0 : (int)$row->parent_id;
            $byParent[$pid][] = $row;
        }

        return [
            'location' => $location,
            'items' => $this->buildTree($byParent, 0),
        ];
    }

    protected function visibleFor(NavigationItem $item, ?int $userId, bool $isMember): bool
    {
        $permission = trim((string)($item->permission ?? ''));
        if ($permission === '' || $permission === 'guest' || $permission === 'public') {
            return true;
        }
        if ($permission === 'user') {
            return $userId !== null;
        }
        if ($permission === 'member') {
            return $userId !== null && $isMember;
        }
        // admin 对 C 端隐藏
        return false;
    }

    /**
     * @param array<int, list<NavigationItem>> $byParent
     * @return list<array<string, mixed>>
     */
    protected function buildTree(array $byParent, int $parentId): array
    {
        $nodes = $byParent[$parentId] ?? [];
        $out = [];
        foreach ($nodes as $item) {
            $children = $this->buildTree($byParent, (int)$item->id);
            $targetResource = null;
            if ($item->targetResource && (int)$item->targetResource->status === 2) {
                $targetResource = [
                    'id' => (int)$item->targetResource->id,
                    'title' => (string)$item->targetResource->title,
                    'slug' => (string)$item->targetResource->slug,
                ];
            }

            $out[] = [
                'id' => (int)$item->id,
                'parent_id' => $item->parent_id !== null ? (int)$item->parent_id : null,
                'title' => (string)$item->title,
                'icon_name' => (string)($item->icon_name ?? ''),
                'icon' => ApiPresenter::fileStub($item->iconFile),
                'icon_color' => (string)($item->icon_color ?? ''),
                'badge_text' => (string)($item->badge_text ?? ''),
                'badge_color' => (string)($item->badge_color ?? '#ff5b70'),
                'badge_text_color' => (string)($item->badge_text_color ?? '#ffffff'),
                'text_effect' => (string)($item->text_effect ?? 'default'),
                'text_color' => (string)($item->text_color ?? ''),
                'text_gradient_color' => (string)($item->text_gradient_color ?? '#8b5cf6'),
                'badge_effect' => (string)($item->badge_effect ?? 'solid'),
                'badge_gradient_color' => (string)($item->badge_gradient_color ?? '#ff9f43'),
                'target_type' => (string)$item->target_type,
                'target_url' => (string)($item->target_url ?? ''),
                'open_target' => (string)($item->open_target ?? '_self'),
                'target_category' => $item->targetCategory ? [
                    'id' => (int)$item->targetCategory->id,
                    'name' => (string)$item->targetCategory->name,
                    'slug' => (string)$item->targetCategory->slug,
                ] : null,
                'target_resource' => $targetResource,
                'children' => $children,
            ];
        }

        return $out;
    }
}
