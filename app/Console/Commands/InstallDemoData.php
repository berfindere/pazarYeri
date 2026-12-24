<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('demo:install')]
#[Description('Site ilk kez açılıyorsa örnek ürünleri, siparişleri ve demo hesapları yükler')]
class InstallDemoData extends Command
{
    public function handle(): int
    {
        if (User::query()->exists()) {
            $this->info('Veritabanında kayıt var, örnek veri yüklenmedi.');

            return self::SUCCESS;
        }

        if ($this->laravel->isProduction() && blank(config('shop.demo_password'))) {
            $this->error('DEMO_PASSWORD değişkenini girin. Admin, satıcı ve müşteri demo hesapları bu şifreyle açılır.');

            return self::FAILURE;
        }

        return $this->call('db:seed', ['--force' => true]);
    }
}
