<?php

namespace App\Actions\Address;

use App\Models\Address;
use Illuminate\Support\Facades\DB;

class DeleteAddress
{
    /**
     * Varsayılan adres silinirse kalan en yeni adres varsayılan olur.
     */
    public function handle(Address $address): void
    {
        DB::transaction(function () use ($address): void {
            $address->delete();

            if ($address->is_default) {
                Address::query()->where('user_id', $address->user_id)->latest('id')->first()?->update(['is_default' => true]);
            }
        });
    }
}
