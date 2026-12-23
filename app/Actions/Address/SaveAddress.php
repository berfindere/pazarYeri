<?php

namespace App\Actions\Address;

use App\Models\Address;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaveAddress
{
    /**
     * İlk adres her zaman varsayılandır; varsayılan adres tektir.
     *
     * @param  array{title: string, city: string, district: string, full_address: string, is_default: bool}  $data
     */
    public function handle(User $user, ?Address $address, array $data): Address
    {
        return DB::transaction(function () use ($user, $address, $data): Address {
            $address ??= $user->addresses()->make();

            $data['is_default'] = $data['is_default']
                || $address->is_default
                || $user->addresses()->whereKeyNot($address->id)->doesntExist();

            if ($data['is_default']) {
                $user->addresses()->whereKeyNot($address->id)->update(['is_default' => false]);
            }

            $address->fill($data)->save();

            return $address;
        });
    }
}
