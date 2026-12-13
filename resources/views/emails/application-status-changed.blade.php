@extends('emails.layout')

@section('note')
@if (!empty($details['Reason']))
<p style="margin:0 0 16px;">If you believe this decision was made in error, please contact the administration through the portal query system.</p>
@endif
@endsection
