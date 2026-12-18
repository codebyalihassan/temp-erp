<?php

namespace App\Services\Odoo;

class AccountMoveService
{
    protected $odooClient;
    protected $model = 'account.move';
    protected $fields = [
        'name',
        'company_id',
        'partner_id',
        'move_type',
        'journal_id',
        'invoice_date',
        'invoice_date_due',
        'invoice_line_ids',
        'amount_total','x_studio_invoice_type',
        'x_studio_invoice_type',
        'x_studio_erp_status',
        'state'
    ];
    public function __construct()
    {
        $this->odooClient = new OdooClient();
    }
    public function get()
    {
        return $this->odooClient->call($this->model, 'search_read', [
            [
                ['company_id','=',1],
                ['move_type','=','out_invoice'] // for invoice
//                ['move_type','=','in_invoice'] // for bill
            ],$this->fields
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



    public function getFieldsInfo()
    {
        return $this->odooClient->call(
            $this->model,
            'fields_get',
            [],
            ['attributes' => ['string', 'help', 'type']]
        );
    }
    public function getLineDetails($lineIds)
    {
        if(!is_array($lineIds)){
            $lineIds = [$lineIds];
        }
        return $this->odooClient->call('account.move.line', 'read', [$lineIds,['product_id','name','quantity','price_unit']]);

    }
}
