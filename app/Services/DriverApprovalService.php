<?php

namespace App\Services;

use App\Models\DriverProfile;
use App\Notifications\DriverStatusNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DriverApprovalService
{
    public function approve(int $driverProfileId): DriverProfile
    {
        return $this->changeStatus($driverProfileId, 'approved');
    }

    public function reject(int $driverProfileId, string $reason): DriverProfile
    {
        return $this->changeStatus($driverProfileId, 'rejected', trim($reason));
    }

    private function changeStatus(int $driverProfileId, string $status, ?string $reason = null): DriverProfile
    {
        return DB::transaction(function () use ($driverProfileId, $status, $reason): DriverProfile {
            $profile = DriverProfile::query()
                ->with('user')
                ->lockForUpdate()
                ->findOrFail($driverProfileId);

            if ($profile->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Persetujuan hanya dapat diproses untuk pendaftaran yang masih menunggu.',
                ]);
            }

            $profile->update([
                'status' => $status,
                'rejection_reason' => $status === 'rejected' ? $reason : null,
            ]);

            $profile->user->notify(new DriverStatusNotification($status, $profile->id, $reason));

            return $profile;
        });
    }
}
