<?php

namespace App\Traits;

use App\Models\FileType;
use App\Models\UsCustomerOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use MongoDB\BSON\ObjectId;


trait ProductionFlowSynchronization
{
    function syncToProductionFlowSystem($module, $id = null)
    {
        $data = $this->getDataFroProductionFlow($module, $id, true);

        if (empty($data) || count($data) === 0) {
            return; // nothing to sync
        }

        $payload = [
            'module' => $module,
            'data'   => $data,
        ];

        $response      = Http::post(productionFlowApiUrl('modules/import'), $payload);
        $response_data = $response->json('data') ?? [];


        if (empty($response_data)) {
            return;
        }

        $ids  = collect($response_data)->pluck('id')->toArray();
        $case = 'CASE id ';

        foreach ($response_data as $item) {
            $item = (object) $item;
            $pfsId = $item->_id ?? null;
            $value = is_null($pfsId) || $pfsId === '' ? 'NULL' : "'" . $pfsId . "'";
            $case .= "WHEN {$item->id} THEN {$value} ";
        }
        $case .= 'END';

        $tableNameFormModule = $this->getAllModules()[$module];

        DB::table($tableNameFormModule)
            ->whereIn('id', $ids)
            ->update(['production_flow_system_id' => DB::raw($case)]);
    }


    public function getAllModules()
    {
        return [
            'companies'           => 'business_companies',
            'customers'          => 'customers',
            'shipping_addresses'  => 'customer_ship_tos',
            'categories'        => 'file_types',
            'products'           => 'us_customer_order_img',
            'materials'         => 'us_order_materials',
            'attributes'        => 'finishing_attributes',
            'finishes'        => 'finishing_options',
            'directions'        => 'query_directions',
            'label_types'       => 'label_types',
            'shipment_services' => 'ups_shipment_services',
            'users'             => 'users',
            'countries'         => 'country_sources',
            'facilities'        => 'facilities',
            'die_boards'        => 'die_boards',
            'die_products'        => 'die_products',
        ];
    }


    function getDataFroProductionFlow($table_name, $id = null, $getObjectId = false)
    {
        $limit = 500;
        switch ($table_name) {
            case 'countries':
                $data = DB::table('country_sources')
                    ->whereNull('production_flow_system_id')
                    ->when($id, fn($q) => $q->where('id', $id))
                    ->select('id', 'name','image')
                    ->limit($limit)
                    ->get();
                break;

            case 'companies':
                $data = DB::table('business_companies')
                    ->whereNull('production_flow_system_id')
                    ->when($id, fn($q) => $q->where('id', $id))
                    ->select('id', 'name', 'email', 'phone_no', 'direct_no', 'website', 'domain', 'logo', 'usa_member_logo', 'bbb_member_logo')
                    ->limit($limit)
                    ->get();
                break;

            case 'customers':
                $data = DB::table('customers as c')
                    ->join('business_companies as bc', 'c.company_id', '=', 'bc.id')
                    ->whereNull('c.production_flow_system_id')
                    ->whereNotNull('bc.production_flow_system_id')
                    ->when($id, fn($q) => $q->where('c.id', $id))
                    ->select('c.id', 'c.name', 'c.email', 'c.company_name', 'c.phone_no', 'bc.production_flow_system_id as company_id')
                    ->limit($limit)
                    ->get();
                if ($getObjectId) {
                    $data = $data->map(function ($item) {
                        $item->company_id = new ObjectId($item->company_id);
                        return $item;
                    });
                }
                break;

            case 'shipping_addresses':
                $data = DB::table('customer_ship_tos as cst')
                    ->join('customers as c', 'cst.customer_id', '=', 'c.id')
                    ->where('cst.status_active', 1)
                    ->whereNull('cst.production_flow_system_id')
                    ->whereNotNull('c.production_flow_system_id')
                    ->when($id, fn($q) => $q->where('cst.id', $id))
                    ->select('cst.id', 'cst.name', 'cst.email', 'cst.company_name', 'cst.phone_no', 'cst.address', 'cst.street', 'cst.city', 'cst.state', 'cst.zipcode', 'cst.country', 'c.production_flow_system_id as customer_id')
                    ->limit($limit)
                    ->get();
                if ($getObjectId) {
                    $data = $data->map(function ($item) {
                        $item->customer_id = new ObjectId($item->customer_id);
                        return $item;
                    });
                }
                break;

            case 'categories':
                $data = DB::table('file_types')
                    ->whereNull('production_flow_system_id')
                    ->when($id, fn($q) => $q->where('id', $id))
                    ->select('id', 'name', 'image','color as color_code')
                    ->limit($limit)
                    ->get();
                break;

            case 'products':
                $data = DB::table('us_customer_order_img as ucoi')
                    ->join("file_types as ft", "ft.id", "ucoi.type")
                    ->where('status', 1)
                    ->whereNull('ucoi.production_flow_system_id')
                    ->whereNotNull('ft.production_flow_system_id')
                    ->when($id, fn($q) => $q->where('ucoi.id', $id))
                    ->select('ucoi.id', 'img_name as name', 'ucoi.name as image', 'ft.production_flow_system_id as category_id', 'dimension_name')
                    ->limit($limit)
                    ->get();
                if ($getObjectId) {
                    $data = $data->map(function ($item) {
                        $item->category_id = new ObjectId($item->category_id);
                        return $item;
                    });
                }

                break;

            case 'materials':
                $data = DB::table('us_order_materials as uom')
                    ->join("file_types as ft", "ft.id", "uom.type")
                    ->where('uom.active', 1)
                    ->whereNull('uom.production_flow_system_id')
                    ->whereNotNull('ft.production_flow_system_id')
                    ->when($id, fn($q) => $q->where('uom.id', $id))
                    ->select('uom.id', 'uom.product_name as name', 'uom.thickness', 'uom.gram', 'ft.production_flow_system_id as category_id')
                    ->limit($limit)
                    ->get();
                if ($getObjectId) {
                    $data = $data->map(function ($item) {
                        $item->category_id = new ObjectId($item->category_id);
                        return $item;
                    });
                }
                break;

            case 'attributes':
                $data = DB::table('finishing_attributes')
                    ->whereNull('production_flow_system_id')
                    ->when($id, fn($q) => $q->where('id', $id))
                    ->select('id', 'name','save_column_name as class')
                    ->limit($limit)
                    ->get();
                break;

            case 'finishes':
                $data = DB::table('finishing_options as fo')
                    ->join("file_types as ft", "ft.id", "fo.file_type")
                    ->join("finishing_attributes as fa", "fa.id", "fo.finishing_attribute")
                    ->where('fo.status_active', 1)
                    ->whereNull('fo.production_flow_system_id')
                    ->whereNotNull('ft.production_flow_system_id')
                    ->whereNotNull('fa.production_flow_system_id')
                    ->when($id, fn($q) => $q->where('fo.id', $id))
                    ->select('fo.id', 'fo.name', 'fa.production_flow_system_id as attribute_id', 'ft.production_flow_system_id as category_id')
                    ->limit($limit)
                    ->get();
                if ($getObjectId) {
                    $data = $data->map(function ($item) {
                        $item->attribute_id = new ObjectId($item->attribute_id);
                        $item->category_id = new ObjectId($item->category_id);
                        return $item;
                    });
                }
                break;

            case 'directions':
                $data = DB::table('query_directions')
                    ->whereNull('production_flow_system_id')
                    ->when($id, fn($q) => $q->where('id', $id))
                    ->select('id', 'tag', 'name', 'img as image', 'name2 as film_roll_name')
                    ->limit($limit)
                    ->get();
                break;


            case 'label_types':
                $data = DB::table('label_types')
                    ->whereNull('production_flow_system_id')
                    ->when($id, fn($q) => $q->where('id', $id))
                    ->select('id', 'name', 'image')
                    ->limit($limit)
                    ->get();
                break;

            case 'shipment_services':
                $data = DB::table('ups_shipment_services')
                    ->where('status', 'active')
                    ->whereNull('production_flow_system_id')
                    ->when($id, fn($q) => $q->where('id', $id))
                    ->select('id', 'service as name', 'time')
                    ->limit($limit)
                    ->get();
                break;

            case 'users':
                $data = DB::table('users')
                    ->join('roles', 'roles.id', 'users.role_id')
                    ->whereIn('users.role_id', [8, 14])
                    ->where('is_active', 1)
                    ->whereNull('production_flow_system_id')
                    ->when($id, fn($q) => $q->where('users.id', $id))
                    ->select('users.id', 'users.name', 'email', 'roles.name as role')
                    ->limit($limit)
                    ->get();
                break;
            case 'facilities':
                $data = DB::table('facilities as f')
                    ->join('country_sources as cs', 'cs.id', 'f.country_id')
                    ->where('f.is_active', 1)
                    ->whereNull('f.production_flow_system_id')
                    ->whereNotNull('cs.production_flow_system_id')
                    ->when($id, fn($q) => $q->where('f.id', $id))
                    ->select('f.id','f.code', 'f.name', 'cs.production_flow_system_id as country_id')
                    ->limit($limit)
                    ->get();
                    if($getObjectId){
                        $data = $data->map(function ($item) {
                            $item->country_id = new ObjectId($item->country_id);
                            return $item;
                        });
                    }
                break;
            case 'die_boards':
                $data = DB::table('die_boards')
                    ->join('facilities as f', 'f.id', 'die_boards.facility_id')
                    ->join('country_sources as cs', 'cs.id', 'f.country_id')
                    ->whereNotNull('cs.production_flow_system_id')
                    ->whereNotNull('f.production_flow_system_id')
                    ->where(function($query) use($id){
                        $query->when($id, fn($q) => $q->where('die_boards.id', $id)->whereNull('die_boards.deleted_at'));
                    })->orWhere(function($query){
                        $query->whereNull('die_boards.production_flow_system_id')->whereNull('die_boards.deleted_at');
                    })
                    ->select('die_boards.id', 'die_boards.name','image','sheet_length','sheet_width','status','cs.production_flow_system_id as country_id','f.production_flow_system_id as facility_id')
                    ->limit($limit)
                    ->get();
                    if($getObjectId){
                        $data = $data->map(function ($item) {
                            $item->country_id = new ObjectId($item->country_id);
                            $item->facility_id = new ObjectId($item->facility_id);
                            return $item;
                        });
                    }
                break;
            case 'die_products':
                $data = DB::table('die_products as dp')
                    ->join('die_boards as db', 'db.id', 'dp.die_board_id')
                    ->join('us_customer_order_img as ucoi', 'ucoi.id', 'dp.product_id')
                    ->whereNotNull('ucoi.production_flow_system_id')
                    ->whereNotNull('db.production_flow_system_id')
                    ->whereNull('dp.production_flow_system_id')
                    ->when($id, fn($q) => $q->where('dp.id', $id))
                    ->select('dp.id','ucoi.production_flow_system_id as product_id', 'db.production_flow_system_id as die_board_id', 'dp.dimensions', 'dp.ups')
                    ->limit($limit)
                    ->get();
                    if($getObjectId){
                        $data = $data->map(function ($item) {
                            $item->product_id = new ObjectId($item->product_id);
                            $item->die_board_id = new ObjectId($item->die_board_id);
                            return $item;
                        });
                    }
                break;
            default:
                $data = collect();
                break;
        }

        return $data;
    }



    function sendOrderToProductionFlow($orderId)
    {
        $order = UsCustomerOrder::find($orderId);

        if (!$order) {
            return ['success' => false, 'message' => 'Order not found'];
        }

        // Validate required relationships
        $errors = [];
        if (!$order->detail) {
            $errors[] = 'Order detail is missing';
        }
        if (!$order->customer) {
            $errors[] = 'Customer is missing';
        } elseif (!$order->customer->production_flow_system_id) {
            $errors[] = 'Customer is not synced to Production Flow System';
        }
        if (!$order->shipment_address) {
            $errors[] = 'Shipment address is missing';
        } elseif (!$order->shipment_address->production_flow_system_id) {
            $errors[] = 'Shipment address is not synced to Production Flow System';
        }
        if (!$order->sale_represent) {
            $errors[] = 'Sale representative is missing';
        } elseif (!$order->sale_represent->production_flow_system_id) {
            $errors[] = 'Sale representative is not synced to Production Flow System';
        }
        if (!$order->countryname) {
            $errors[] = 'Country is missing';
        } elseif (!$order->countryname->production_flow_system_id) {
            $errors[] = 'Country is not synced to Production Flow System';
        }
        if (!$order->facility) {
            $errors[] = 'Facility is missing';
        } elseif (!$order->facility->production_flow_system_id) {
            $errors[] = 'Facility is not synced to Production Flow System';
        }
        if (!$order->shareApprove) {
            $errors[] = 'Share approve (design file) is missing';
        }
        if ($order->detail) {
            if (!$order->detail->material) {
                $errors[] = 'Material is missing';
            } elseif (!$order->detail->material->production_flow_system_id) {
                $errors[] = 'Material is not synced to Production Flow System';
            }
            if (!$order->detail->shipmentService) {
                $errors[] = 'Shipment service is missing';
            } elseif (!$order->detail->shipmentService->production_flow_system_id) {
                $errors[] = 'Shipment service is not synced to Production Flow System';
            }
        }

        $fileType = null;
        if ($order->detail) {
            $fileType = FileType::where('type', $order->detail->detail_type)->first("production_flow_system_id");
            if (!$fileType || !$fileType->production_flow_system_id) {
                $errors[] = 'Category (file type) is not synced to Production Flow System';
            }
        }

        if (!$order->usOrderImg) {
            $errors[] = 'Product is missing';
        } elseif (!$order->usOrderImg->production_flow_system_id) {
            $errors[] = 'Product is not synced to Production Flow System';
        }

        if (!empty($errors)) {
            $message = 'Validation failed: ' . implode(', ', $errors);
            \Log::error("sendOrderToProductionFlow validation errors for order {$orderId}: " . $message);
            return ['success' => false, 'message' => $message];
        }

        $customerQty = json_decode($order->customer_qty);

        $skus = $order->sku_name_all_with_select->toArray();
        $skus = array_map(function ($sku, $key) use ($customerQty) {
            $sku["actual_qty"] = $customerQty[$key] ?? $sku["qty"];
            unset($sku["order_id"]);
            return $sku;
        }, $skus, array_keys($skus));


        $order_talking_detail = $order->inv_detail->MainRfqQueryDetail;
        $finishes = $order_talking_detail->all_finishing;
        $finishingObjectIds = DB::table('finishing_options')->whereIn('id', array_column($finishes, 'finishing_id'))->pluck("production_flow_system_id", "id")->toArray();

        $finishes = array_map(function ($item) use ($finishingObjectIds) {
            $objectId = $finishingObjectIds[$item->finishing_id] ?? null;
            // $__fi = ["finish_id" => $objectId ? new ObjectId($objectId) : null];
            $__fi = ["finish_id" => $objectId];
            if ($item->value) {
                $__fi["value"] = $item->value;
            }
            return $__fi;
        }, $order_talking_detail->all_finishing);

        $cloudSourceFile = $order->shareApprove->cloud_source_file;
        $source_files = json_decode($cloudSourceFile) ?? $cloudSourceFile;
        $source_files = is_array($source_files) ? $source_files : [$source_files];

        $data = [
            "id" => $order->id,
            'ref_order_id' => $order->ref_order_id,
            'job_date' => $order->job_date,
            'job_name' => $order->detail->job_name,
            'customer_id' => $order->customer->production_flow_system_id,
            'shipping_address_id' => $order->shipment_address->production_flow_system_id,
            'user_id' => $order->sale_represent->production_flow_system_id,
            'category_id' => $fileType->production_flow_system_id,
            'product_id' => $order->usOrderImg->product_id,
            'material_id' => $order->detail->material->production_flow_system_id,
            'dimension' => $order->dimension,
            'area' => $order->detail->area,
            'special_requirement' => $order->special_requirement,
            'skus' => $skus,
            'finishes' => $finishes,
            'country_id' => $order->countryname->production_flow_system_id,
            'facility_id' => $order->facility->production_flow_system_id,
            'shipment_service_id' => $order->detail->shipmentService->production_flow_system_id,
            'design_file' => $order->shareApprove->file,
            'source_files' => $source_files,
            'order_no' => $order->order_no,
        ];

        if ($order->detail->detail_type == 1) {
            $data["blister_count"] = $order->blister_count;
            $data["mold_count"] = $order->mold_count;
        } elseif ($order->detail->detail_type == 2) {
            $data["thickness_mil"] = $order->thickness_mil;
            $data["thickness_micro"] = $order->thickness_micro;
        } elseif ($order->detail->detail_type == 3) {
            $data["label_type_id"] = $order->labelType->production_flow_system_id;
            $data["direction_id"] = $order->labelDirection->production_flow_system_id;
            $data["core_dia"] = $order->core_dia;
            $data["no_of_label_per_roll"] = $order->no_of_label_per_roll;
            $data["maximum_roll_dia"] = $order->detail->maximum_roll_dia;
        }
        
        if(!empty($order->old_order_no) && !empty($order->oldOrder->production_flow_system_id)){
            $data["re_order_id"] = $order->oldOrder->production_flow_system_id;
            $data["re_order_remarks"] = $order->duplicate_remarks;
        }
        $objectIdKeys = ["customer_id", "user_id","shipping_address_id", "category_id", "product_id", "material_id", "direction_id", "label_type_id","shipment_service_id","facility_id","country_id","re_order_id"];
        // foreach ($objectIdKeys as $key) {
        //     if (isset($data[$key]) && $data[$key] !== null) {
        //         $data[$key] = new ObjectId($data[$key]);
        //     }
        // }
        $response = Http::post(productionFlowApiUrl('orders/import'), $data);
        $resposne = $response->json();

        if (!$response->successful()) {
            $apiError = $resposne['message'] ?? $resposne['error'] ?? 'Unknown API error';
            \Log::error("Production Flow API error for order {$orderId}: " . $apiError);
            return ['success' => false, 'message' => 'Production Flow API error: ' . $apiError];
        }

        if(@$resposne["success"] ){
            $order->production_flow_system_id = $resposne['data']['id'] ?? null;
            $order->save();

            $processObjectIds = getProcessObjectIdsByOrderId($order->id);
            if (!empty($processObjectIds) && !empty($order->production_flow_system_id)) {
                $processPayload = [
                    'order_id' => (string) $order->production_flow_system_id,
                    'processes' => array_map(function ($processId) {
                        return [
                            'process_id' => (string) $processId,
                            'status' => 'pending',
                        ];
                    }, $processObjectIds),
                ];

                Http::post(productionFlowApiUrl('order-processes/bulk'), $processPayload);
            }
            return ['success' => true, 'message' => 'Order sent to Production Flow System successfully'];
        }

        $errorMsg = $resposne['message'] ?? 'Failed to send order to Production Flow System';
        \Log::error("sendOrderToProductionFlow failed for order {$orderId}: " . $errorMsg);
        return ['success' => false, 'message' => $errorMsg];
    }
}
