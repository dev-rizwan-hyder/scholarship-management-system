@extends('emails.layout')

@section('note')
@if (!empty($details['Reason']))
<p style="margin:0 0 16px;">Please correct your profile in the portal and use <strong>Resubmit for Verification</strong>. If you need to change your university, send a Student Query to the scholarship office.</p>
@endif
@endsection
