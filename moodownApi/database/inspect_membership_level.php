<?php

declare(strict_types=1);

use app\common\model\MembershipLevel;
use app\common\model\MembershipOrder;
use app\common\model\ResourceMembershipRule;
use app\common\model\UserMembership;

require dirname(__DIR__) . '/vendor/autoload.php';
require dirname(__DIR__) . '/support/bootstrap.php';

$name = trim((string)($argv[1] ?? '白银会员'));
$levels = MembershipLevel::query()
    ->where('name', 'like', '%' . $name . '%')
    ->get();

$result = $levels->map(static function (MembershipLevel $level): array {
    return [
        'id' => (int)$level->id,
        'code' => (string)$level->code,
        'name' => (string)$level->name,
        'status' => (int)$level->status,
        'active_members' => UserMembership::query()
            ->where('membership_level_id', $level->id)
            ->where('status', 1)
            ->count(),
        'member_records' => UserMembership::query()
            ->where('membership_level_id', $level->id)
            ->count(),
        'orders' => MembershipOrder::query()
            ->where('membership_level_id', $level->id)
            ->count(),
        'resource_rules' => ResourceMembershipRule::query()
            ->where('membership_level_id', $level->id)
            ->count(),
        'member_record_details' => UserMembership::query()
            ->where('membership_level_id', $level->id)
            ->get(['id', 'user_id', 'source', 'source_id', 'status', 'started_at', 'expires_at'])
            ->toArray(),
        'order_details' => MembershipOrder::query()
            ->where('membership_level_id', $level->id)
            ->get(['id', 'order_no', 'user_id', 'membership_name', 'pay_status', 'pay_amount', 'created_at'])
            ->toArray(),
        'resource_rule_details' => ResourceMembershipRule::query()
            ->where('membership_level_id', $level->id)
            ->get(['id', 'resource_id', 'access_type', 'status'])
            ->toArray(),
    ];
})->values()->all();

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . PHP_EOL;
