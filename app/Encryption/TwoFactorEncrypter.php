<?php

namespace App\Encryption;

use Illuminate\Contracts\Encryption\Encrypter as EncrypterContract;
use Illuminate\Encryption\DecryptException;
use Illuminate\Encryption\Encrypter;

/**
 * Encrypts new Fortify data with the dedicated key and can still read data
 * encrypted before the dedicated key was introduced.
 */
final class TwoFactorEncrypter extends Encrypter
{
    public function __construct(
        #[\SensitiveParameter] string $key,
        string $cipher,
        private readonly EncrypterContract $legacyEncrypter,
    ) {
        parent::__construct($key, $cipher);
    }

    public function decrypt($payload, $unserialize = true)
    {
        try {
            return parent::decrypt($payload, $unserialize);
        } catch (DecryptException) {
            return $this->legacyEncrypter->decrypt($payload, $unserialize);
        }
    }
}
