<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\Package;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

#[Signature('vendor:create')]
#[Description('Create a vendor account and assign unowned packages')]
class CreateVendorAccount extends Command
{
    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            $this->error('Jalankan perintah ini secara interaktif agar kata sandi tidak tampil di riwayat terminal.');

            return self::FAILURE;
        }

        $availablePackages = Package::query()
            ->whereNull('vendor_id')
            ->orderBy('name')
            ->get(['slug', 'name']);

        if ($availablePackages->isEmpty()) {
            $this->error('Tidak ada paket yang belum ditugaskan kepada vendor.');

            return self::FAILURE;
        }

        $this->line('Paket yang belum memiliki vendor: '.$availablePackages->pluck('slug')->join(', '));

        $attributes = [
            'name' => $this->ask('Nama vendor'),
            'email' => $this->ask('Email vendor'),
            'phone' => $this->ask('Nomor telepon vendor'),
            'password' => $this->secret('Kata sandi (minimal 8 karakter)'),
            'password_confirmation' => $this->secret('Ulangi kata sandi'),
            'package_slugs' => collect(explode(',', (string) $this->ask('Slug paket yang ditugaskan (pisahkan dengan koma)')))
                ->map(fn (string $slug): string => trim($slug))
                ->filter()
                ->unique()
                ->values()
                ->all(),
        ];

        $validator = Validator::make($attributes, [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8', 'same:password_confirmation'],
            'password_confirmation' => ['required', 'string'],
            'package_slugs' => ['required', 'array', 'min:1'],
            'package_slugs.*' => [
                'required',
                'string',
                'distinct',
                Rule::exists('packages', 'slug')->whereNull('vendor_id'),
            ],
        ]);

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        $validated = $validator->validated();
        $vendor = DB::transaction(function () use ($validated): User {
            $packages = Package::query()
                ->whereIn('slug', $validated['package_slugs'])
                ->whereNull('vendor_id')
                ->lockForUpdate()
                ->get();

            if ($packages->count() !== count($validated['package_slugs'])) {
                throw new \RuntimeException('Sebagian paket baru saja ditugaskan ke vendor lain. Jalankan kembali perintah.');
            }

            $vendor = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'],
                'password' => $validated['password'],
                'role' => 'vendor',
            ]);

            Package::query()
                ->whereKey($packages->modelKeys())
                ->update(['vendor_id' => $vendor->id]);

            Booking::query()
                ->whereIn('package_id', $packages->modelKeys())
                ->whereNull('vendor_id')
                ->update(['vendor_id' => $vendor->id]);

            return $vendor;
        });

        $this->info('Akun vendor '.$vendor->email.' berhasil dibuat dan ditugaskan ke '.implode(', ', $validated['package_slugs']).'.');

        return self::SUCCESS;
    }
}
