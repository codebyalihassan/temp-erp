<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class UserLogController extends Controller
{
    public function index()
    {

        $files = Storage::disk('public')->files('user_log');





        $log_files = [];
        foreach ($files as $file) {
            $new_file = str_replace('user_log/', '', $file);
            $date = explode('_', $new_file);


            $timestamp = strtotime($date[0]);

            $month = date('m', $timestamp);
            $year = date('Y', $timestamp);

            $log_files[$year . '_' . $month][] = $file;

        }



        return view('vendor.voyager.userlog.index', compact('log_files'));
    }
    public function getFileContent($file_name)
    {


        $log_file_content_string = Storage::disk('public')->get('user_log/'.$file_name);

        $log_file_content = explode("\n", $log_file_content_string);

       $html=  view('vendor.voyager.userlog.file-table', compact('log_file_content'))->render();
       return $html;
    }

    public function userSiteDataCleared()
    {
        $user = Auth::user();
        $user->site_data_clear = 1;
        $user->save();
    }
}
