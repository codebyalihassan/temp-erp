<?php

namespace App\Services\Odoo;

use Illuminate\Support\Facades\Log;

class AccountPaymentService
{
    protected $odooClient;
    protected $model = 'account.payment';
    protected $fields = ['name','company_id','partner_id','payment_type','amount','currency_id','payment_method_id','date','payment_reference','x_studio_sale_representative','state','ref','journal_id','payment_method_line_id'];
    public function __construct()
    {
        $this->odooClient = new OdooClient();
    }
    public function get()
    {
        return $this->odooClient->call($this->model, 'search_read', [
            [
                // ['company_id','=',1],
                // ['move_type','=','out_invoice'] // for invoice
//                ['move_type','=','in_invoice'] // for bill
            ],$this->fields
        ]);
    }

    public function store($data)
    {
//        dd($data);
        return $this->odooClient->call($this->model, 'create', [$data]);
    }

    public function show1($ids)
    {
        if(!is_array($ids)){
            $ids = [$ids];
        }
        return $this->odooClient->call($this->model, 'read', [$ids,$this->fields]);
    }

    public function show($ids)
{
    if (!is_array($ids)) {
        $ids = [$ids];
    }

    // Fetch ALL fields by removing $this->fields
    $fields = $this->fields;

    return $this->odooClient->call($this->model, 'read', [$ids, $fields]);
}


    public function update($id,$data)
    {
        return $this->odooClient->call($this->model, 'write', [[$id], $data]);
    }

    public function destroy($ids)
    {
        return $this->odooClient->call($this->model, 'unlink', [$ids]);
    }



    public function getModelFields($modelName)
{
    // Call Odoo's "fields_get" method
    $fieldsInfo = $this->odooClient->call($modelName, 'fields_get', []);
    dd($fieldsInfo);

    // Extract only field names (keys)
    return array_keys($fieldsInfo);
}
    public function attach(array $data)
    {
        try {
            $response = $this->odooClient->call('ir.attachment', 'create', [$data]);
            if (!($response['result'] ?? false)) {
                Log::error('Failed to attach file to Odoo', compact('data', 'response'));
            }
            return $response;
        } catch (\Exception $e) {
            Log::error('Exception while attaching file to Odoo', [
                'data' => $data,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
    public function updateAttachment(int $attachmentId, array $data)
    {
        try {
            // Only keep fields you want to update
            $updateData = [];
            if (isset($data['name'])) {
                $updateData['name'] = $data['name'];
            }
            if (isset($data['datas'])) {
                $updateData['datas'] = $data['datas'];
            }

            $response = $this->odooClient->call('ir.attachment', 'write', [[$attachmentId], $updateData]);

            if (!$response) {
                Log::error('Failed to update attachment in Odoo', compact('attachmentId', 'updateData', 'response'));
            }

            return $response;
        } catch (\Exception $e) {
            Log::error('Exception while updating attachment in Odoo', [
                'attachmentId' => $attachmentId,
                'data' => $data,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
}
