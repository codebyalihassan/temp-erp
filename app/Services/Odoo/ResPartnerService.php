<?php

namespace App\Services\Odoo;

class ResPartnerService
{
    protected $odooClient;
    protected $model = 'res.partner';
    protected $fields = ['name', 'email','company_id','country_id','customer_rank','phone','street','zip','city','state_id'];
    public function __construct()
    {
        $this->odooClient = new OdooClient();
    }
    public function get($optionalParams = [])
    {
        $optionalParams[] = ['is_company', '=', true];
        $optionalParams[] = ['company_id', '=', 1];
        return $this->odooClient->call($this->model, 'search_read', [
            $optionalParams,
            $this->fields
        ]);
    }

    public function store($data)
    {
        return $this->odooClient->call($this->model, 'create', [$data]);
    }

    public function show($ids)
    {
        if(!is_array($ids)){
            $ids = [$ids];
        }
        return $this->odooClient->call($this->model, 'read', [$ids,$this->fields]);
    }

    public function update($id,$data)
    {
        return $this->odooClient->call($this->model, 'write', [[$id], $data]);
    }

    public function destroy($ids)
    {
        return $this->odooClient->call($this->model, 'unlink', [$ids]);
    }
}
