<?php

namespace App\Services;

use Kreait\Firebase\Factory;
use Kreait\Firebase\Storage;

class FirebaseStorageService
{
    protected $bucket;

    public function __construct()
    {
        $factory = (new Factory)
            ->withServiceAccount(storage_path('app/credentials/firebase-storage.json'));

        $this->bucket = $factory->createStorage()->getBucket();
    }

    public function uploadFromUrl(string $url, string $firebasePath)
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'dxf_');

// Download using cURL
        $ch = curl_init($url);
        $fp = fopen($tempFile, 'w');
        curl_setopt_array($ch, [
            CURLOPT_FILE => $fp,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_FAILONERROR => true
        ]);
        curl_exec($ch);
        $error = curl_error($ch);
        curl_close($ch);
        fclose($fp);

        if ($error) {
            unlink($tempFile);
            throw new \Exception("Download failed: $error");
        }

// ✅ Generate UUID v4 manually (Firebase-style token)
        $downloadToken = vsprintf('%s-%s-%s-%s-%s', str_split(bin2hex(random_bytes(16)), 4));

// Upload to Firebase with token metadata
        $object = $this->bucket->upload(
            fopen($tempFile, 'r'),
            [
                'name' => $firebasePath,
                'metadata' => [
                    'metadata' => [
                        'firebaseStorageDownloadTokens' => $downloadToken
                    ]
                ]
            ]
        );

// Make public (optional if token-based access used)
        $object->update([], ['predefinedAcl' => 'PUBLICREAD']);

// Delete temp file
        unlink($tempFile);

// ✅ Firebase-style download URL with token
        $encodedPath = urlencode($firebasePath);
        $bucketName = $this->bucket->name();

        return "https://firebasestorage.googleapis.com/v0/b/{$bucketName}/o/{$encodedPath}?alt=media&token={$downloadToken}";


    }


}
