<?php

namespace App\Actions\Seller;

use App\Enums\SellerStatus;
use App\Enums\UserRole;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SubmitSellerApplication
{
    /**
     * Yeni başvuru oluşturur veya reddedilen başvuruyu yeniden gönderir.
     *
     * @param  array{store_name: string, tax_number: string, iban: string}  $data
     */
    public function handle(User $user, array $data): Seller
    {
        return DB::transaction(function () use ($user, $data): Seller {
            $seller = $user->seller()->firstOrNew();

            $seller->fill([...$data, 'slug' => $this->uniqueSlug($data['store_name'], $seller)]);
            $seller->status = SellerStatus::Pending;
            $seller->save();

            $user->assignRole(UserRole::Seller);

            return $seller;
        });
    }

    private function uniqueSlug(string $name, Seller $seller): string
    {
        $base = Str::slug($name) ?: 'magaza';
        $slug = $base;

        for ($number = 2; Seller::query()->where('slug', $slug)->whereKeyNot($seller->id)->exists(); $number++) {
            $slug = "{$base}-{$number}";
        }

        return $slug;
    }
}
