<?php

namespace App\Http\Controllers;

use App\Http\Requests\MailConfigurationRequest;
use App\Models\MailConfiguration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** "Configuration" (super admins only): mail sending switch and sender details (dbo.MailConfiguration). */
class MailConfigurationController extends Controller
{
    public function edit(): View
    {
        return view('configuration.edit', ['config' => MailConfiguration::current()]);
    }

    public function update(MailConfigurationRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $config = MailConfiguration::current();
        $config->fill([
            'SendMail' => $data['SendMail'] === '1',
            'SenderEmail' => $data['SenderEmail'],
            'SenderName' => $data['SenderName'],
            'updatedBy' => (string) $request->user()->getKey(),
            // Database clock, like the other updateddate columns (the app clock is UTC).
            'updateddate' => DB::raw('GETDATE()'),
        ])->save();

        return redirect()->route('configuration.edit')->with('success', $config->SendMail
            ? 'Configuration saved. Travel notification mails will be sent.'
            : 'Configuration saved. Mail sending is OFF: no travel notification mails will be sent.');
    }
}
