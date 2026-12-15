<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Facades\DB;

class StatusMachine
{
    public function allowedTransitions(string $entityType, string $fromStatus, array $roles): array
    {
        $rows = DB::table('status_transitions')
            ->where('entity_type', $entityType)
            ->where('from_status', $fromStatus)
            ->get();

        $result = [];
        foreach ($rows as $row) {
            $allowedRoles = $row->allowed_roles ?? [];
            if (! $this->roleMatches($allowedRoles, $roles)) {
                continue;
            }
            $result[] = [
                'to_status' => $row->to_status,
                'requires_reason' => (bool) $row->requires_reason,
            ];
        }

        return $result;
    }

    public function transitionRequiresReason(string $entityType, string $fromStatus, string $toStatus): bool
    {
        $row = DB::table('status_transitions')
            ->where('entity_type', $entityType)
            ->where('from_status', $fromStatus)
            ->where('to_status', $toStatus)
            ->first();

        return $row ? (bool) ($row->requires_reason ?? false) : false;
    }

    public function isValidTransition(string $entityType, string $fromStatus, string $toStatus, array $roles): bool
    {
        $row = DB::table('status_transitions')
            ->where('entity_type', $entityType)
            ->where('from_status', $fromStatus)
            ->where('to_status', $toStatus)
            ->first();

        if (! $row) {
            return false;
        }

        return $this->roleMatches($row->allowed_roles ?? [], $roles);
    }

    protected function roleMatches(array $allowedRoles, array $userRoles): bool
    {
        if (empty($allowedRoles)) {
            return false;
        }

        foreach ($userRoles as $role) {
            if (in_array($role, $allowedRoles, true) || in_array('SYS', $allowedRoles, true)) {
                return true;
            }
        }

        return false;
    }
}
