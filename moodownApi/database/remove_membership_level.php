<?php

declare(strict_types=1);

use app\common\model\MembershipLevel;
use app\common\model\MembershipOrder;
use app\common\model\ResourceMembershipRule;
use app\common\model\UserMembership;
use support\Db;

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/support/bootstrap.php';

$sourceName = trim((string)($argv[1] ?? '白银会员'));
$targetName = trim((string)($argv[2] ?? '黄金VIP'));

$result = Db::transaction(static function () use ($sourceName, $targetName): array {
    /** @var MembershipLevel|null $source */
    $source = MembershipLevel::query()->where('name', $sourceName)->lockForUpdate()->first();
    /** @var MembershipLevel|null $target */
    $target = MembershipLevel::query()->where('name', $targetName)->lockForUpdate()->first();

    if (!$source) {
        return ['deleted' => false, 'message' => "{$sourceName}不存在或已经删除"];
    }
    if (!$target) {
        throw new RuntimeException("迁移目标{$targetName}不存在");
    }

    $active = UserMembership::query()
        ->where('membership_level_id', $source->id)
        ->where('status', 1)
        ->count();
    if ($active > 0) {
        throw new RuntimeException("{$sourceName}仍有{$active}位生效会员，不能自动删除");
    }

    $memberRecords = UserMembership::query()
        ->where('membership_level_id', $source->id)
        ->update(['membership_level_id' => $target->id]);
    $orders = MembershipOrder::query()
        ->where('membership_level_id', $source->id)
        ->update(['membership_level_id' => $target->id]);

    $rules = ResourceMembershipRule::query()
        ->where('membership_level_id', $source->id)
        ->get();
    $migratedRules = 0;
    $removedDuplicates = 0;
    foreach ($rules as $rule) {
        $duplicate = ResourceMembershipRule::query()
            ->where('resource_id', $rule->resource_id)
            ->where('membership_level_id', $target->id)
            ->first();
        if ($duplicate) {
            $rule->delete();
            $removedDuplicates++;
            continue;
        }
        $rule->membership_level_id = $target->id;
        $rule->save();
        $migratedRules++;
    }

    $sourceId = (int)$source->id;
    $targetId = (int)$target->id;
    $source->delete();

    return [
        'deleted' => true,
        'source' => ['id' => $sourceId, 'name' => $sourceName],
        'target' => ['id' => $targetId, 'name' => $targetName],
        'migrated_member_records' => $memberRecords,
        'migrated_orders' => $orders,
        'migrated_resource_rules' => $migratedRules,
        'removed_duplicate_rules' => $removedDuplicates,
    ];
});

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
