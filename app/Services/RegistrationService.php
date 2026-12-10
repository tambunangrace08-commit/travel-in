<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class RegistrationService
{
    public function registerPassenger(array $data): User
    {
        return DB::transaction(fn () => User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => $data['password'],
            'role' => 'passenger',
        ]));
    }

    public function registerDriver(array $data): User
    {
        $storedFiles = [];

        try {
            $carPhotos = [];

            foreach ($data['car_photos'] as $photo) {
                $carPhotos[] = $this->storeFile($photo, 'cars', 'public', $storedFiles);
            }

            $driverPhoto = $this->storeFile($data['driver_photo'], 'drivers', 'public', $storedFiles);
            $licensePhoto = $this->storeFile($data['license_photo'], 'documents/sim', 'local', $storedFiles);
            $nationalIdPhoto = isset($data['national_id_photo'])
                ? $this->storeFile($data['national_id_photo'], 'documents/ktp', 'local', $storedFiles)
                : null;

            return DB::transaction(function () use ($data, $carPhotos, $driverPhoto, $licensePhoto, $nationalIdPhoto): User {
                $user = User::create([
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'phone' => $data['phone'],
                    'password' => $data['password'],
                    'role' => 'driver',
                ]);

                $user->driverProfile()->create([
                    'vehicle_type' => $data['vehicle_type'],
                    'vehicle_model' => $data['vehicle_model'],
                    'vehicle_year' => $data['vehicle_year'],
                    'vehicle_color' => $data['vehicle_color'],
                    'license_plate' => $data['license_plate'],
                    'passenger_seats' => $data['passenger_seats'],
                    'car_photos' => $carPhotos,
                    'driver_photo' => $driverPhoto,
                    'license_number' => $data['license_number'],
                    'license_photo' => $licensePhoto,
                    'national_id' => $data['national_id'] ?? null,
                    'national_id_photo' => $nationalIdPhoto,
                    'emergency_contact_name' => $data['emergency_contact_name'],
                    'emergency_contact_phone' => $data['emergency_contact_phone'],
                    'status' => 'pending',
                ]);

                return $user;
            });
        } catch (Throwable $exception) {
            $failedCleanup = [];

            foreach (array_reverse($storedFiles) as [$diskName, $path]) {
                $disk = Storage::disk($diskName);

                if ($disk->exists($path) && ! $disk->delete($path)) {
                    $failedCleanup[] = $path;
                }
            }

            if ($failedCleanup !== []) {
                throw new RuntimeException(
                    'Pendaftaran gagal dan sebagian file sementara tidak dapat dibersihkan: '.implode(', ', $failedCleanup),
                    0,
                    $exception,
                );
            }

            throw $exception;
        }
    }

    /**
     * Simpan file dan catat lokasinya agar dapat dibersihkan jika transaksi gagal.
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
}
