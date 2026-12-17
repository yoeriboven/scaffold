<?php

declare(strict_types=1);

namespace App\Support;

use Spatie\SecurityAdvisoriesHealthCheck\SecurityAdvisoriesCheck as BaseSecurityAdvisoriesCheck;

class SecurityAdvisoriesCheck extends BaseSecurityAdvisoriesCheck
{
    protected array $advisoryFieldsInMeta = [
        'advisoryId',
        'title',
        'link',
        'cve',
        'severity',
        'affectedVersions',
        'reportedAt',
    ];
}
