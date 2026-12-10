<?php

namespace App\Services;

use App\Models\DriverProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class DriverProfileResubmissionService
{
    public function resubmit(DriverProfile $driverProfile, array $data): DriverProfile
    {
        $newFiles = [];
        $oldFiles = [];

        try {
            $replacements = [];

            if (isset($data['car_photos'])) {
                $replacements['car_photos'] = [];

                foreach ($data['car_photos'] as $photo) {
                    $replacements['car_photos'][] = $this->storeFile($photo, 'cars', 'public', $newFiles);
                }
            }

            foreach ([
                'driver_photo' => ['drivers', 'public'],
                'license_photo' => ['documents/sim', 'local'],
                'national_id_photo' => ['documents/ktp', 'local'],
            ] as $field => [$directory, $disk]) {
                if (($data[$field] ?? null) instanceof UploadedFile) {
                    $replacements[$field] = $this->storeFile($data[$field], $directory, $disk, $newFiles);
                }
            }

            $updatedProfile = DB::transaction(function () use (
                $driverProfile,
                $data,
                $replacements,
                &$oldFiles,
            ): DriverProfile {
                $profile = DriverProfile::query()
                    ->with('user')
                    ->lockForUpdate()
                    ->findOrFail($driverProfile->id);

                if ($profile->status !== 'rejected') {
                    throw ValidationException::withMessages([
                        'status' => 'Hanya pendaftaran yang ditolak dapat diajukan ulang.',
                    ]);
                }

                if (isset($replacements['car_photos'])) {
                    foreach ($profile->car_photos as $path) {
                        $oldFiles[] = ['public', $path];
                    }
                }

                foreach ([
                    'driver_photo' => 'public',
                    'license_photo' => 'local',
                    'national_id_photo' => 'local',
                ] as $field => $disk) {
                    if (isset($replacements[$field]) && $profile->{$field}) {
                        $oldFiles[] = [$disk, $profile->{$field}];
                    }
                }

                $profile->fill(Arr::only($data, [
                    'vehicle_type',
                    'vehicle_model',
                    'vehicle_year',
                    'vehicle_color',
                    'license_plate',
                    'passenger_seats',
                    'license_number',
                    'national_id',
                    'emergency_contact_name',
                    'emergency_contact_phone',
                ]));
                $profile->fill($replacements);
                $profile->status = 'pending';
                $profile->rejection_reason = null;
                $profile->save();

                $accountChanges = Arr::only($data, ['name', 'email', 'phone']);

                if (filled($data['password'] ?? null)) {
                    $accountChanges['password'] = $data['password'];
                }

                $profile->user->update($accountChanges);

                return $profile;
            });
        } catch (Throwable $exception) {
            $this->deleteFiles($newFiles, $exception);

            throw $exception;
        }

        $this->deleteFiles($oldFiles);

        return $updatedProfile;
    }

    /**
     * Simpan file dan catat lokasinya untuk pembersihan jika transaksi gagal.
     *
     * @param  array<int, array{0: string, 1: string}>  $storedFiles
     */
    private function storeFile(UploadedFile $file, string $directory, string $disk, array &$storedFiles): string
    {
        $path = $file->store($directory, $disk);

        if (! is_string($path) || $path === '') {
            throw new RuntimeException('Gagal menyimpan file pendaftaran. Silakan coba kembali.');
        }

        $storedFiles[] = [$disk, $path];

        return $path;
    }

    /**
     * @param  array<int, array{0: string, 1: string}>  $files
     */
    private function deleteFiles(array $files, ?Throwable $cause = null): void
    {
        $failedFiles = [];

        foreach (array_reverse($files) as [$diskName, $path]) {
            $disk = Storage::disk($diskName);

            if ($disk->exists($path) && ! $disk->delete($path)) {
                $failedFiles[] = $path;
            }
        }

        if ($failedFiles !== []) {
            throw new RuntimeException(
                'Sebagian file lama tidak dapat dibersihkan: '.implode(', ', $failedFiles),
                0,
                $cause,
            );
        }
    }
}
