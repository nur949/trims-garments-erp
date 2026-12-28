<?php

namespace App\Providers;

use App\Support\SecretSetting;
use Illuminate\Support\ServiceProvider;
use Throwable;

/** SMTP details saved under Settings, Email override the .env mailer when a server is set. */
class MailSettingsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningUnitTests()) {
            return;
        }

        try {
            $host = setting('smtp_host');
        } catch (Throwable) {
            return;
        }
        if (! $host) {
            return;
        }

        $encryption = setting('smtp_encryption', 'tls');
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => $host,
            'mail.mailers.smtp.port' => (int) setting('smtp_port', 587),
            'mail.mailers.smtp.scheme' => $encryption === 'ssl' ? 'smtps' : 'smtp',
            'mail.mailers.smtp.username' => setting('smtp_username'),
            'mail.mailers.smtp.password' => SecretSetting::get('smtp_password'),
            'mail.from.address' => setting('mail_from_address', config('mail.from.address')),
            'mail.from.name' => setting('mail_from_name', setting('site_name', config('mail.from.name'))),
        ]);
    }
}
