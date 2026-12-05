<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class GeneratePasskeyUserHandleSecret extends Command
{
    protected $signature = 'passkeys:user-handle-secret {--show : Print a new secret without changing .env}';

    protected $description = 'Generate the secret used to derive stable passkey user handles';

    public function handle(): int
    {
        $envPath = $this->laravel->environmentFilePath();
        $contents = is_file($envPath) ? file_get_contents($envPath) : false;
        $currentSecret = config('fortify.passkeys.user_handle_secret');

        if ((is_string($currentSecret) && trim($currentSecret) !== '') || ($contents !== false && $this->envSecretExists($contents))) {
            $this->info('PASSKEYS_USER_HANDLE_SECRET is already set; no new secret was generated.');
            if (empty($currentSecret)) {
                $this->comment('The secret is present in .env. Clear cached configuration with php artisan config:clear.');
            }

            return self::SUCCESS;
        }

        if ($contents === false && ! $this->option('show')) {
            $this->error("Cannot read {$envPath}. Use --show to print a secret and configure PASSKEYS_USER_HANDLE_SECRET manually.");

            return self::FAILURE;
        }

        $secret = bin2hex(random_bytes(32));
        if ($this->option('show')) {
            $this->line($secret);

            return self::SUCCESS;
        }

        if (! is_writable($envPath)) {
            $this->error("Cannot write to {$envPath}. Use --show to print a secret and configure PASSKEYS_USER_HANDLE_SECRET manually.");

            return self::FAILURE;
        }

        $replacement = 'PASSKEYS_USER_HANDLE_SECRET='.$secret;
        if (preg_match('/^PASSKEYS_USER_HANDLE_SECRET=.*$/m', $contents)) {
            $contents = preg_replace('/^PASSKEYS_USER_HANDLE_SECRET=.*$/m', $replacement, $contents, 1);
        } else {
            $contents = rtrim($contents).PHP_EOL.$replacement.PHP_EOL;
        }

        if ($contents === null || file_put_contents($envPath, $contents) === false) {
            $this->error("Unable to update {$envPath}.");

            return self::FAILURE;
        }

        $this->info('Passkey user-handle secret generated and saved to .env.');
        $this->comment('Clear cached configuration before using it: php artisan config:clear');

        return self::SUCCESS;
    }

    private function envSecretExists(string $contents): bool
    {
        if (! preg_match('/^PASSKEYS_USER_HANDLE_SECRET=(.*)$/m', $contents, $matches)) {
            return false;
        }

        return trim(trim($matches[1]), "\"'") !== '';
    }
}
