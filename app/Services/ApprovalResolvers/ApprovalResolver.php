<?php

namespace App\Services\ApprovalResolvers;

use App\Models\ApprovalRequest;

interface ApprovalResolver
{
    public function resolve(ApprovalRequest $request): void;
}
