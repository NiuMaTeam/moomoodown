<?php

namespace app\common\service;

use app\common\exception\BusinessException;
use app\common\model\Resource;
use app\common\model\ResourceMembershipRule;
use app\common\model\UserMembership;

class ResourcePricingService
{
    /**
     * Calculate a trusted price on the server. Client supplied prices are never accepted.
     *
     * @return array<string, mixed>
     */
    public function quote(Resource $resource, int $userId): array
    {
        if ((int)$resource->status !== 2) {
            throw new BusinessException('资源不存在或未发布', 40443);
        }
        if ((string)$resource->access_type !== 'paid') {
            throw new BusinessException('该资源不需要购买', 42280);
        }

        $original = round(max(0, (float)$resource->price), 2);
        if ($original <= 0) {
            throw new BusinessException('资源价格配置无效', 42281);
        }

        $membership = $this->activeMembership($userId);
        $rule = $membership ? $this->activeRule((int)$resource->id, (int)$membership->membership_level_id) : null;
        $rate = 100.0;
        $ruleType = 'normal';
        $payAmount = $original;

        if ($rule) {
            $ruleType = (string)$rule->access_type;
            if ($ruleType === 'deny') {
                throw new BusinessException('当前会员等级不能购买该资源', 40312);
            }
            if ($ruleType === 'free') {
                $payAmount = 0.0;
                $rate = 0.0;
            } elseif ($ruleType === 'fixed_price') {
                $payAmount = round(max(0, (float)$rule->fixed_price), 2);
                $rate = $original > 0 ? round($payAmount / $original * 100, 2) : 100.0;
            } elseif ($ruleType === 'discount') {
                $rate = $rule->discount_rate !== null
                    ? (float)$rule->discount_rate
                    : (float)($membership->membershipLevel?->discount_rate ?? 100);
                $rate = min(100, max(0, $rate));
                $payAmount = round($original * $rate / 100, 2);
            }
        } elseif ($membership && $membership->membershipLevel) {
            $rate = min(100, max(0, (float)$membership->membershipLevel->discount_rate));
            $payAmount = round($original * $rate / 100, 2);
            $ruleType = $rate < 100 ? 'membership_discount' : 'normal';
        }

        return [
            'resource_id' => (int)$resource->id,
            'original_amount' => $original,
            'discount_amount' => round(max(0, $original - $payAmount), 2),
            'pay_amount' => $payAmount,
            'discount_rate' => $rate,
            'rule_type' => $ruleType,
            'membership_level_id' => $membership?->membership_level_id,
            'membership_name' => $membership?->membershipLevel?->name,
        ];
    }

    protected function activeMembership(int $userId): ?UserMembership
    {
        $now = date('Y-m-d H:i:s');
        return UserMembership::query()
            ->with('membershipLevel')
            ->where('user_id', $userId)
            ->where('status', 1)
            ->where(function ($query) use ($now) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', $now);
            })
            ->latest('id')
            ->first();
    }

    protected function activeRule(int $resourceId, int $levelId): ?ResourceMembershipRule
    {
        $now = date('Y-m-d H:i:s');
        return ResourceMembershipRule::query()
            ->where('resource_id', $resourceId)
            ->where('membership_level_id', $levelId)
            ->where('status', 1)
            ->where(function ($query) use ($now) {
                $query->whereNull('valid_from')->orWhere('valid_from', '<=', $now);
            })
            ->where(function ($query) use ($now) {
                $query->whereNull('valid_until')->orWhere('valid_until', '>', $now);
            })
            ->orderByDesc('priority')
            ->latest('id')
            ->first();
    }
}

