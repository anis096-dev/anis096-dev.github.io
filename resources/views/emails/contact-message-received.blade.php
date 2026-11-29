<x-mail::message>
# New portfolio message

**From:** {{ $senderName }} ({{ $senderEmail }})
**Subject:** {{ $messageSubject }}
**Received:** {{ $receivedAt }}

{{ $messageBody }}

<x-mail::button :url="route('admin.messages')">
Open inbox
</x-mail::button>

Thanks,<br>
{{ config('app.name') }}
</x-mail::message>
