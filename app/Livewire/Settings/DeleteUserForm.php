<?php

namespace App\Livewire\Settings;

use App\Concerns\PasswordValidationRules;
use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class DeleteUserForm extends Component
{
    use PasswordValidationRules;

    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => $this->currentPasswordRules(),
        ]);

        // Mağazanın ürünleri ve siparişleri kayıtlarda kalmalıdır.
        if (Auth::user()->seller()->exists()) {
            $this->addError('password', 'Mağazanız olduğu için hesabınızı buradan silemezsiniz. Lütfen bizimle iletişime geçin.');

            return;
        }

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}
