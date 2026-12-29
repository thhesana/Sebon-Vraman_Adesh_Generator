@extends('layouts.app')

@section('title', 'Configuration')

@section('content')
@php
    $sendMail = (string) old('SendMail', $config->SendMail ? '1' : '0');
@endphp
<div class="page page-narrow">
    <x-page-header title="Configuration" subtitle="Email sending for the travel notification mails (super admins only)" />

    <div class="card">
        <div class="card-header">Email Sending</div>
        <form method="POST" action="{{ route('configuration.update') }}">
            @csrf
            @method('PUT')

            <div class="card-body">
                <fieldset class="mb-3">
                    <legend class="form-label fs-6 mb-1">Send Mail</legend>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="SendMail" id="sendMailYes" value="1" @checked($sendMail === '1')>
                        <label class="form-check-label" for="sendMailYes">True (send mails)</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="SendMail" id="sendMailNo" value="0" @checked($sendMail === '0')>
                        <label class="form-check-label" for="sendMailNo">False (do not send)</label>
                    </div>
                    @error('SendMail')<div class="text-danger small">{{ $message }}</div>@enderror
                    <div class="form-text">When False, saving a Domestic or Int'l Vraman batch sends no mail; the batch stays queued as unsent.</div>
                </fieldset>

                <x-form-field name="SenderEmail" label="Sender Email" type="email" :value="$config->SenderEmail" maxlength="200"
                              help="Mailbox the notifications are sent from (Microsoft 365 / Graph)." />
                <x-form-field name="SenderName" label="Sender Name" :value="$config->SenderName" :required="false" maxlength="200"
                              help="Name shown as the sender." />

                <p class="form-text mb-0">
                    The Microsoft 365 app credentials (Client ID, Secret, Tenant) are kept in the shared
                    <code>MicrosoftOAuthConfig</code> table and are not shown here.
                    @if ($config->exists && $config->updateddate)
                        <br>Last saved: {{ substr((string) $config->updateddate, 0, 16) }}
                    @endif
                </p>
            </div>

            <div class="card-footer d-flex justify-content-end gap-2">
                <button type="submit" class="btn btn-primary">Save</button>
                <a href="{{ route('dashboard') }}" class="btn btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</div>
@endsection
