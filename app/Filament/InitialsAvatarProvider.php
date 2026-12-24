<?php

namespace App\Filament;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Baş harflerden avatar çizer. Varsayılan sağlayıcı kullanıcı adını başka bir siteye gönderir.
 */
class InitialsAvatarProvider implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $initials = e(Str::of(Filament::getNameForDefaultAvatar($record))->squish()->explode(' ')
            ->take(2)->map(fn (string $word): string => Str::upper(Str::substr($word, 0, 1)))->join(''));

        return 'data:image/svg+xml;base64,'.base64_encode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40"><rect width="40" height="40" fill="#15803d"/>'
            ."<text x=\"20\" y=\"26\" text-anchor=\"middle\" font-family=\"sans-serif\" font-size=\"16\" fill=\"#fff\">{$initials}</text></svg>"
        );
    }
}
