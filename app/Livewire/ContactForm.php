<?php

declare(strict_types=1);

namespace App\Livewire;

use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Validate;
use Livewire\Component;

class ContactForm extends Component
{
    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('required|email:rfc|max:255')]
    public string $email = '';

    #[Validate('required|string|max:255')]
    public string $subject = '';

    #[Validate('required|string|min:10|max:5000')]
    public string $message = '';

    public string $website = '';

    public bool $sent = false;

    public function submit(): void
    {
        $this->validate();

        $key = $this->rateLimitKey();

        if (RateLimiter::tooManyAttempts($key, 3)) {
            $this->addError('message', 'Too many messages sent. Please try again in a minute.');

            return;
        }

        RateLimiter::hit($key, 60);

        // Honeypot: silently discard automated submissions.
        if ($this->website !== '') {
            $this->resetForm();

            return;
        }

        $contactMessage = ContactMessage::create([
            'name' => $this->name,
            'email' => $this->email,
            'subject' => $this->subject,
            'message' => $this->message,
            'ip_address' => request()->ip(),
        ]);

        Mail::to(config('mail.from.address'))->queue(new ContactMessageReceived($contactMessage));

        $this->resetForm();
        $this->sent = true;
        $this->dispatch('contact-submitted');
    }

    public function resetForm(): void
    {
        $this->reset(['name', 'email', 'subject', 'message', 'website']);
        $this->resetValidation();
    }

    public function rateLimitKey(): string
    {
        return 'contact-form:'.request()->ip();
    }

    public function render(): View
    {
        return view('livewire.contact-form');
    }
}
