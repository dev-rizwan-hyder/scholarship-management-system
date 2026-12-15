{{ \App\Mail\PortalNotificationMail::senderName() }}
{{ $title }}

Dear {{ $recipientName }},

{{ $bodyText }}

@if (!empty($details))
@foreach ($details as $label => $value)
{{ $label }}: {{ $value }}
@endforeach

@endif
@if (!empty($url))
View in the Scholarship Portal: {{ $url }}

@endif
--
This is an automated notification from the Scholarship Portal. Please do not reply to this email.
