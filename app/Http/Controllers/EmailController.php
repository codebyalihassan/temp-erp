<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Webklex\IMAP\Facades\Client;
class EmailController extends Controller
{


    public function fetchEmails()
    {
        $client = new Client();
        $client->connect(); // Connect to the email server

        $folder = $client->getFolder('INBOX'); // Choose the folder (e.g., INBOX)

        $emails = $folder->query()->get(); // Fetch emails

        // Process the fetched emails as needed
        foreach ($emails as $email) {
            // Access email attributes and content
            $subject = $email->getSubject();
            $body = $email->getHTMLBody();
            // Process the email data here
        }

        $client->expunge(); // Delete marked emails
        $client->disconnect(); // Disconnect from the email server
    }

}
