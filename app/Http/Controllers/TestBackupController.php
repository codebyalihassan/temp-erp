<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;


use App\Traits\DatabaseBackup;
class TestBackupController extends Controller
{
    use DatabaseBackup;
    public function index()
    {
        $data=\App\DatabaseBackup::where('status',0)->first();
        if(!$data){
            return "ok";
        }
        $data->status=1;
        $data->save();
        $database = $data->db_name;
        $withAudit = (bool) request('with_audit', true);
        $message = $this->backup_db($database, $data, $withAudit);
        $data->status = 2;
        $data->save();
        return $message;


    }

    //
}
