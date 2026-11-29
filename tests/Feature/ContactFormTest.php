<?php

declare(strict_types=1);

use App\Livewire\ContactForm;
use App\Mail\ContactMessageReceived;
use App\Models\ContactMessage;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

it('validates required contact fields', function () {
    Livewire::test(ContactForm::class)
        ->call('submit')
        ->assertHasErrors(['name', 'email', 'subject', 'message']);

    Livewire::test(ContactForm::class)
        ->set('name', 'Sofia')
        ->set('email', 'not-an-email')
        ->set('subject', 'Hello')
        ->set('message', 'Too short')
        ->call('submit')
        ->assertHasErrors(['email', 'message']);

    expect(ContactMessage::count())->toBe(0);
});

it('persists valid messages and queues a notification', function () {
    Mail::fake();

    Livewire::test(ContactForm::class)
        ->set('name', 'Sofia Ben Ammar')
        ->set('email', 'sofia@example.com')
        ->set('subject', 'Teleconsultation platform')
        ->set('message', 'We would like to discuss a secure appointment platform for our clinic network.')
        ->call('submit')
        ->assertSet('sent', true)
        ->assertSet('name', '')
        ->assertDispatched('contact-submitted');

    $this->assertDatabaseHas('contact_messages', [
        'name' => 'Sofia Ben Ammar',
        'email' => 'sofia@example.com',
        'subject' => 'Teleconsultation platform',
        'is_read' => false,
    ]);

    Mail::assertQueued(ContactMessageReceived::class);
});

it('silently discards honeypot submissions', function () {
    Mail::fake();

    Livewire::test(ContactForm::class)
        ->set('name', 'Bot')
        ->set('email', 'bot@example.com')
        ->set('subject', 'Spam')
        ->set('message', 'This is an automated submission that must be ignored entirely.')
        ->set('website', 'https://spam.example.com')
        ->call('submit')
        ->assertSet('sent', false);

    expect(ContactMessage::count())->toBe(0);
    Mail::assertNothingQueued();
});

it('rate limits repeated submissions per ip address', function () {
    Mail::fake();

    $component = Livewire::test(ContactForm::class);

    foreach (range(1, 3) as $index) {
        $component
            ->set('name', "Sender {$index}")
            ->set('email', "sender{$index}@example.com")
            ->set('subject', "Message {$index}")
            ->set('message', 'This is a sufficiently long message for the contact form validation rules.')
            ->call('submit')
            ->assertHasNoErrors();
    }

    $component
        ->set('name', 'Sender Four')
        ->set('email', 'sender4@example.com')
        ->set('subject', 'Message 4')
        ->set('message', 'This is a sufficiently long message for the contact form validation rules.')
        ->call('submit')
        ->assertHasErrors('message');

    expect(ContactMessage::count())->toBe(3);
});

it('builds the rate limit key from the request ip', function () {
    $component = Livewire::test(ContactForm::class);

    expect($component->instance()->rateLimitKey())->toBe('contact-form:127.0.0.1');
});
