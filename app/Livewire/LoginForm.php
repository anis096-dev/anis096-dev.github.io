<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Support\DemoAdmin;
use App\Support\StaticExport;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

#[Title('Admin Login')]
#[Layout('layouts.auth')]
class LoginForm extends Component
{
    #[Validate('required|email')]
    public string $email = '';

    #[Validate('required|string')]
    public string $password = '';

    public bool $remember = false;

    public function authenticate(): ?RedirectResponse
    {
        $this->validate();

        if (! Auth::attempt(['email' => $this->email, 'password' => $this->password], $this->remember)) {
            $this->addError('email', 'These credentials do not match our records.');

            return null;
        }

        session()->regenerate();

        if (DemoAdmin::isDemoEmail($this->email)) {
            // The sandbox reads this on its first render to start the 10-minute
            // timer from the moment the recruiter actually signs in.
            session()->flash('demo_login', true);
        }

        return redirect()->intended(route('admin.dashboard'));
    }

    public function fillDemo(): ?RedirectResponse
    {
        $this->resetErrorBag();
        $this->email = DemoAdmin::EMAIL;
        $this->password = DemoAdmin::PASSWORD;

        return $this->authenticate();
    }

    public function render(): View
    {
        return view('livewire.login-form', [
            'isStaticExport' => StaticExport::active(),
            'demoConfig' => [
                'email' => DemoAdmin::EMAIL,
                'password' => DemoAdmin::PASSWORD,
                'adminUrl' => route('admin.dashboard'),
                'isStatic' => false,
            ],
        ]);
    }
}
