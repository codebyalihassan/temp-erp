<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PdfPasswordAuth
{
    public function handle(Request $request, Closure $next)
    {
        $id = $request->route('id') ?? $request->route('serial');

        $pdf = DB::table('pdfs')->where('serial', $id)->first();

        if (!$pdf) {
            abort(404);
        }

        // If PDF has no password, allow access directly
        if (empty($pdf->password)) {
            return $next($request);
        }

        // Already authorized
        if (session("pdf_access_$id")) {
            return $next($request);
        }

        // Password submitted via POST
        if ($request->isMethod('post') && $request->has('pdf_password')) {
            $submittedPassword = $request->input('pdf_password');
            if (!empty($submittedPassword) && Hash::check($submittedPassword, $pdf->password)) {
                session(["pdf_access_$id" => true]);
                return redirect($request->url());
            }

            // Wrong password → show form again with error
            return $this->passwordPopup($id, true);
        }

        // First time → show password form
        return $this->passwordPopup($id);
    }

    private function passwordPopup($id, $error = false)
    {
        $errorMsg = $error ? '<div style="color: red; margin-bottom: 10px;">Wrong password! Please try again.</div>' : '';
        $csrfToken = csrf_token();
        
        return response()->make("
            <!DOCTYPE html>
            <html>
            <head>
                <title>PDF Password Required</title>
                <style>
                    body {
                        font-family: Arial, sans-serif;
                        display: flex;
                        justify-content: center;
                        align-items: center;
                        height: 100vh;
                        margin: 0;
                        background-color: #f5f5f5;
                    }
                    .password-container {
                        background: white;
                        padding: 30px;
                        border-radius: 8px;
                        box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                        text-align: center;
                    }
                    input[type='password'] {
                        padding: 10px;
                        width: 250px;
                        margin: 10px 0;
                        border: 1px solid #ddd;
                        border-radius: 4px;
                        font-size: 14px;
                    }
                    button {
                        padding: 10px 20px;
                        background-color: #007bff;
                        color: white;
                        border: none;
                        border-radius: 4px;
                        cursor: pointer;
                        font-size: 14px;
                    }
                    button:hover {
                        background-color: #0056b3;
                    }
                </style>
            </head>
            <body>
                <div class='password-container'>
                    <h3>Enter Password to Access PDF</h3>
                    {$errorMsg}
                    <form method='POST' action='" . url()->current() . "'>
                        <input type='hidden' name='_token' value='{$csrfToken}'>
                        <input type='password' name='pdf_password' placeholder='Password' required autofocus>
                        <br>
                        <button type='submit'>Submit</button>
                    </form>
                </div>
            </body>
            </html>
        ");
    }
}
