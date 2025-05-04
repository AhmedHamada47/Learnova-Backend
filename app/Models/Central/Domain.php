<?php

namespace App\Models\Central;

use Stancl\Tenancy\Database\Concerns\CentralConnection;
use Stancl\Tenancy\Database\Models\Domain as TenancyDomain;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Domain extends TenancyDomain
{
    use CentralConnection;
    protected $fillable = [
        'domain',
        'tenant_id',
        'type',
    ];
    public const TYPE_FRONTEND = 'frontend';
    public const TYPE_BACKEND = 'backend';

    /**
     * Get the available types for the domain.
     *
     * @return array
     */
    public static function getTypes(): array
    {
        return [
            self::TYPE_FRONTEND,
            self::TYPE_BACKEND,
        ];
    }

    /**
     * Ensure the type has a default value of 'frontend' when not specified
     */
    protected function type(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => $value ?? self::TYPE_FRONTEND,
            set: fn ($value) => $value ?? self::TYPE_FRONTEND,
        );
    }
}
