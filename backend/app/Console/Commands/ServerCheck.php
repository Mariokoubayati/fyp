<?php

namespace App\Console\Commands;

use App\Models\Course;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Throwable;

class ServerCheck extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:server-check';

    /**
     * @var string
     */
    protected $description = 'Check that this server is set up for real students (nothing is changed)';

    public function handle(): int
    {
        $checks = [
            'Production mode, no error details shown' => app()->isProduction() && ! config('app.debug'),
            'HTTPS address' => str_starts_with((string) config('app.url'), 'https://'),
            'Signed-out tokens are remembered (cache is not "array")' => config('cache.default') !== 'array',
            'Email account set' => config('mail.default') !== 'log',
            'AI service answers and is protected by a token' => $this->aiServiceIsProtected(),
            'Course catalogue loaded' => Course::count() > 0,
            'No demo accounts' => ! User::whereIn('email', ['202300000@ua.edu.lb', '202300001@ua.edu.lb', '202300002@ua.edu.lb', '202300009@ua.edu.lb'])->exists(),
        ];

        foreach ($checks as $label => $passed) {
            $this->line(($passed ? '<info>PASS</info>  ' : '<error>FAIL</error>  ').$label);
        }

        return in_array(false, $checks, true) ? self::FAILURE : self::SUCCESS;
    }

    private function aiServiceIsProtected(): bool
    {
        try {
            $service = Http::baseUrl(config('services.trust_model.url'))->timeout(5);

            return $service->get('/health')->ok()
                && $service->post('/trust/assess', [])->status() === 401
                && $service->withToken((string) config('services.trust_model.token'))->post('/trust/assess', [])->status() === 422;
        } catch (Throwable) {
            return false;
        }
    }
}
