<?php

namespace app\common\model;

use support\Model;

/**
 * mo_security_risk_logs
 *
 * @property int|null $id
 * @property string|null $event_type
 * @property string|null $email
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $reason
 * @property array|null $meta
 * @property string|null $created_at
 */
class SecurityRiskLog extends Model
{
    protected $table = 'security_risk_logs';
    protected $primaryKey = 'id';
    public $timestamps = true;
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected $casts = [
        'meta' => 'array',
    ];
}
