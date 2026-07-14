<?php

namespace App\Services\ApprovalResolvers;

use App\Models\ApprovalRequest;

/**
 * Placeholder for approval types wired in later prompts.
 */
class NullApprovalResolver implements ApprovalResolver
{
    public function resolve(ApprovalRequest $request): void
    {
        // Domain side-effects land here when the type is implemented.
    }
}
