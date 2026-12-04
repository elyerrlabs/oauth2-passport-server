<?php

namespace App\Models\OAuth;

class DeviceCode extends \Laravel\Passport\DeviceCode
{
    protected $table = 'oauth_device_codes';
}