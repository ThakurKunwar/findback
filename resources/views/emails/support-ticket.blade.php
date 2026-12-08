<x-mail::message>
    # New Support Ticket

    **From:** {{ $ticket->name }} ({{ $ticket->email }})
    **IP Address:** {{ $ticket->ip_address }}
    **Ticket ID:** {{ $ticket->id }}

    **Message:**
    <x-mail::panel>
        {{ $ticket->message }}
    </x-mail::panel>

    <x-mail::button :url="route('admin.support.index')">
        View in Admin Panel
    </x-mail::button>
</x-mail::message>
