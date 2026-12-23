<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendTestEmail extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:email-test {address : Where to send it}';

    /**
     * @var string
     */
    protected $description = 'Send one email to check that the mail settings work';

    public function handle(): int
    {
        if (config('mail.default') === 'log') {
            $this->error('No email account is set. Run: ./unicircle email');

            return self::FAILURE;
        }

        try {
            Mail::raw('UniCircle can send email. Verification links will reach your students.', function (Message $message): void {
                $message->to($this->argument('address'))->subject('UniCircle test email');
            });
        } catch (Throwable $exception) {
            $this->error('Not sent: '.$exception->getMessage());

            return self::FAILURE;
        }

        $this->info("Sent to {$this->argument('address')}. Check the inbox and the spam folder.");

        return self::SUCCESS;
    }
}
