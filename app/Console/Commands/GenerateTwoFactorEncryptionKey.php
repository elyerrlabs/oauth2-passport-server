<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Encryption\Encrypter;

class GenerateTwoFactorEncryptionKey extends Command
{
    protected $signature = 'two-factor:key-generate {--show : Print a new key without changing .env}';

    protected $description = 'Generate the dedicated encryption key used by Fortify two-factor authentication';

    public function handle(): int
    {
        $envPath = $this->laravel->environmentFilePath();
        $contents = is_file($envPath) ? file_get_contents($envPath) : false;
        $currentKey = config('fortify.two_factor.key');

        if ((is_string($currentKey) && trim($currentKey) !== '') || ($contents !== false && $this->envKeyExists($contents))) {
            $this->info('TWO_FACTOR_ENCRYPTION_KEY is already set; no new key was generated.');
            if (empty($currentKey)) {
                $this->comment('The key is present in .env. Clear cached configuration with php artisan config:clear.');
            }

            return self::SUCCESS;
        }

        if ($contents === false && ! $this->option('show')) {
            $this->error("Cannot read {$envPath}. Use --show to print a key and configure TWO_FACTOR_ENCRYPTION_KEY manually.");

            return self::FAILURE;
        }

        $cipher = config('fortify.two_factor.cipher', 'AES-256-CBC');
        $key = 'base64:'.base64_encode(Encrypter::generateKey($cipher));

        if ($this->option('show')) {
            $this->line($key);

            return self::SUCCESS;
        }

        if (! is_writable($envPath)) {
            $this->error("Cannot write to {$envPath}. Use --show to print a key and configure TWO_FACTOR_ENCRYPTION_KEY manually.");

            return self::FAILURE;
        }

        $replacement = 'TWO_FACTOR_ENCRYPTION_KEY='.$key;
        if (preg_match('/^TWO_FACTOR_ENCRYPTION_KEY=.*$/m', $contents)) {
            $contents = preg_replace('/^TWO_FACTOR_ENCRYPTION_KEY=.*$/m', $replacement, $contents, 1);
        } else {
            $contents = rtrim($contents).PHP_EOL.$replacement.PHP_EOL;
        }

        if ($contents === null || file_put_contents($envPath, $contents) === false) {
            $this->error("Unable to update {$envPath}.");

            return self::FAILURE;
        }

        $this->info('Two-factor encryption key generated and saved to .env.');
        $this->comment('Clear cached configuration before using the new key: php artisan config:clear');

        return self::SUCCESS;
    }

    private function envKeyExists(string $contents): bool
    {
        if (! preg_match('/^TWO_FACTOR_ENCRYPTION_KEY=(.*)$/m', $contents, $matches)) {
            return false;
        }

        return trim(trim($matches[1]), "\"'") !== '';
    }
}
