<?php

namespace App\Services\Odoo;

class PurchaseOrderService
{
    protected $odooClient;
    protected $model = 'purchase.order';
    protected $fields = ['name',"partner_id","order_line","amount_total","company_id","state","date_order"];
//    protected $fields = ['product_id',"name","product_qty","price_unit"]; // line fields
    public function __construct()
    {
        $this->odooClient = new OdooClient();
    }
    public function get()
    {
        return $this->odooClient->call($this->model, 'search_read', [
            [],$this->fields
        ]);
    }

    public function store($data)
    {
//        dd($data);
        return $this->odooClient->call($this->model, 'create', [$data]);
    }

    public function show($id)
    {
        return $this->odooClient->call($this->model, 'read', [
            [$id],
            []
        ]);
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
