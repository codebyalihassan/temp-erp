<?php

namespace App\Services\Odoo;

use Illuminate\Support\Facades\Http;

class OdooClient
{
    protected $url;
    protected $db;
    protected $username;
    protected $api_key;

    public function __construct()
    {
        $this->url = env('ODOO_URL');
        $this->db = env('ODOO_DB');
        $this->username = env('ODOO_USERNAME');
        $this->api_key = env('ODOO_API_KEY');
    }

    public function authenticate()
    {
        $response = Http::post("{$this->url}/jsonrpc", [
            'jsonrpc' => '2.0',
            'method' => 'call',
            'params' => [
                'service' => 'common',
                'method' => 'login',
                'args' => [$this->db, $this->username, $this->api_key],
            ],
            'id' => time(),
        ]);

        return $response->json()['result'];
    }

    // Call Odoo models
    public function call($model, $method, $args = [])
    {
        $userId = $this->authenticate();

        $response = Http::post("{$this->url}/jsonrpc", [
            'jsonrpc' => '2.0',
            'method' => 'call',
            'params' => [
                'service' => 'object',
                'method' => 'execute_kw',
                'args' => [
                    $this->db,  // Database name
                    $userId,    // User ID
                    $this->api_key,  // Password
                    $model,     // Model to call (e.g., res.partner)
                    $method,    // Method to call (e.g., search, create)
                    $args,      // Arguments for the method
                ],
            ],
            'id' => time(),
        ]);

        return $response->json();
    }

    public function getAllModules()
    {
        return $this->call('ir.model', 'search_read', [
            [],
            ['name']
        ]);
    }

    public function getModuleFields($modelName)
    {
        return $this->call('ir.model.fields', 'search_read', [
            [['model', '=', $modelName]],
            ['name', 'field_description', 'ttype', 'relation']
        ]);
    }
}
