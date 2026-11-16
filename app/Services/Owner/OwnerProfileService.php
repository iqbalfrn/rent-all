<?php

namespace App\Services\Owner;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\WhatsAppNormalizer;
use Illuminate\Support\Facades\DB;

class OwnerProfileService
{
    public function __construct(private readonly WhatsAppNormalizer $whatsapp) {}

    /**
     * Update the authenticated owner's own contact profile. No-op updates
     * write nothing; real changes are audited with masked contact values.
     *
     * @param  array{address?: string|null, whatsapp_number: string}  $data
     */
    public function update(User $owner, array $data): User
    {
        $address = trim((string) ($data['address'] ?? ''));
        $number = $this->whatsapp->normalize((string) $data['whatsapp_number']);

        $old = [
            'address' => $owner->address,
            'whatsapp_number' => $owner->whatsapp_number,
        ];
        $new = [
            'address' => $address === '' ? null : $address,
            'whatsapp_number' => $number,
        ];

        $changedOld = [];
        $changedNew = [];

        foreach ($new as $field => $value) {
            if ($old[$field] !== $value) {
                $changedOld[$field] = $this->masked($field, $old[$field]);
                $changedNew[$field] = $this->masked($field, $value);
            }
        }

        if ($changedNew === []) {
            return $owner;
        }

        return DB::transaction(function () use ($owner, $new, $changedOld, $changedNew): User {
            $owner->fill($new)->save();

            AuditLog::create([
                'actor_id' => $owner->id,
                'actor_username' => (string) ($owner->username ?? ''),
                'actor_role' => $owner->role,
                'action' => 'owner.profile_updated',
                'target_type' => User::class,
                'target_id' => $owner->id,
                'old_values' => $changedOld,
                'new_values' => $changedNew,
            ]);

            return $owner;
        });
    }

    private function masked(string $field, ?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($field === 'whatsapp_number') {
            return $this->whatsapp->mask($value);
        }

        return mb_strlen($value) > 6 ? mb_substr($value, 0, 6).'…' : '******';
    }
}
