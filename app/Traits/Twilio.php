<?php


namespace App\Traits;

use Twilio\Exceptions\ConfigurationException;
use Twilio\Rest\Client;

trait Twilio
{
    protected  $ciphering = "AES-128-CTR";
    protected $decryption_key = "GeeksforGeeks";
    protected  $encryptionOption = 0;
    protected $decryption_iv = "1234567891011121";


    /**
     * @throws ConfigurationException
     */
    protected function twilio_client(): Client
    {
        $twilioConfig = \config('twilio');
//        $account_sid = $this->removeEncryption($twilioConfig['twilio_account_sid']);
//        $auth_token = $this->removeEncryption($twilioConfig['twilio_auth_token']);
        $account_sid = "123123";
        $auth_token = "123123";
        return new Client($account_sid, $auth_token);

    }

    protected function removeEncryption($code)
    {
        $encryption = substr($code, 1, -1);
        return openssl_decrypt($encryption, $this->ciphering, $this->decryption_key, $this->encryptionOption, $this->decryption_iv);
    }


    protected function makeEncryption($code): string
    {
        $encryption = openssl_encrypt($code, $this->ciphering, $this->decryption_key, $this->encryptionOption, $this->decryption_iv);
        return "C$encryption=";
    }

}
