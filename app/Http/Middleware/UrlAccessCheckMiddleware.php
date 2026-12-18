<?php

namespace App\Http\Middleware;

use Closure;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class UrlAccessCheckMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
//
//        $user = auth()->user();
//        $request_all=@$request->all();
//        $ip = @$request->ip();
//        if ($user) {
//            $authId = @$user->id;
//            $auth_name = @$user->name . ' (' . @$user->email . ')';
//        } else {
//            // Handle the case where the user is not authenticated
//            $authId = null;
//            $auth_name = 'Guest';
//        }
//
//        $datetime =  now()->toDateTimeString();
//        $userAgent = @$request->header('User-Agent');
//        $requestMethod = @$request->method();
//        $url = @$request->fullUrl();
//        $parameterValue = @$request->route('parameterName');
//        $queryParameterValue = @$request->query('parameterName');
//        $inputParameterValue = @$request->input('parameterName');
//
//        if($request_all)
//        {
//            $isDataTable = $request->has('draw')
//                && $request->has('start')
//                && $request->has('length')
//                && $request->has('columns');
//            if(@$isDataTable){
//                $requestData='Requesed Datatable';
//            }else{
//                $requestData = json_encode($request_all);
//            }
//
//        }
//        else{
//            $requestData='Requesed Data Null';
//        }
//
//
//        $file = $request->file('fieldName');
////dd($ip,$authId,$datetime,$userAgent,$requestMethod,$url,$parameterValue,$queryParameterValue,$inputParameterValue,$requestData,$file);
//        // Create log string
//        $logData = "$ip - $authId $auth_name - $datetime - $requestMethod-   $url - $parameterValue - $queryParameterValue - $inputParameterValue - $requestData - $file -$userAgent";
//
//
//        $logFileName = now()->format('Y-m-d') . '_users_log.txt';
//
//        $logFilePath = storage_path("app/public/user_log/$logFileName");
//        $userLogPath = storage_path('app/public/user_log');
//
//// Check if the directory exists
//        if (!File::exists($userLogPath)) {
//            // Create the directory
//            File::makeDirectory($userLogPath, 0777, true, true);
//        }
//        if (!file_exists($logFilePath)) {
//            // Attempt to create a new file
//            $fileHandle = fopen($logFilePath, 'w');
//
//            // Check if the file creation was successful
//            if ($fileHandle === false) {
////                echo "Failed to create the file $logFilePath.";
//            } else {
//                fclose($fileHandle); // Close the file handle
////                echo "The file $logFilePath has been created successfully.";
//            }
//        }
//
//        if (filesize($logFilePath) === 0) {
//            file_put_contents($logFilePath, "ip - authid - datetime - requestMethod - url - parameterValue - queryParameterValue - inputParameterValue - requestData - file - userAgent\n");
//        }
//
//        File::append($logFilePath, "$logData\n");

        $user = Auth::user();

// Detect DataTable request
        $isDataTable = $request->ajax();

// Set payload only if not a DataTable request
        $payload = $isDataTable ? null : $request->all();

// Build log as **text**
        $logText = '[' . now()->toDateTimeString() . '] '
            . 'User: ' . ($user->name ?? 'Guest') . ' | '
            . 'Email: ' . ($user->email ?? '-') . ' | '
            . 'IP: ' . $request->ip() . ' | '
            . 'Method: ' . $request->method() . ' | '
            . 'URL: ' . $request->url() . ' | '
            . 'Payload: ' . ($payload ? json_encode($payload, JSON_UNESCAPED_UNICODE) : 'null') . ' | '
            . 'UserAgent: ' . $request->userAgent()
            . PHP_EOL;

// File path
        $dir  = storage_path('app/public/user_log');
        $file = $dir.'/'.now()->format('Y-m-d').'_users_log.txt';

// Ensure directory exists
        File::ensureDirectoryExists($dir);

// Append text line
        File::append($file, $logText);
        if ($request->getHost() === 'erp.colorwing.com') {
            app()->instance('company_id', 2);
        }


        return $next($request);

    }
}
