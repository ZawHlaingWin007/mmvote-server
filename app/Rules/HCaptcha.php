<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\Rule;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class HCaptcha implements Rule
{
    protected $ip;

    public function __construct($ip)
    {
        $this->ip = $ip;
    }

    public function passes($attribute, $value)
    {
        $sitekey = config('services.hcaptcha.sitekey');
        $secret = config('services.hcaptcha.secret');

        if (! is_string($value) || trim($value) === '' || ! $sitekey || ! $secret) {
            return false;
        }

        try {
            $response = Http::asForm()->timeout(10)->post('https://api.hcaptcha.com/siteverify', [
                'secret' => $secret,
                'sitekey' => $sitekey,
                'response' => $value,
                'remoteip' => $this->ip,
            ]);

            return $response->successful() && $response->json('success') === true;
        } catch (ConnectionException $exception) {
            return false;
        }
    }

    public function message()
    {
        return trans('auth.hcaptcha_failed');
    }
}
