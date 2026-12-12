<?php

namespace App\Services;

use GuzzleHttp\Client;
use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Log;

class FirebaseService
{
    const FCM_URL = 'https://fcm.googleapis.com/v1/projects/unistream-af780/messages:send';
    private $client;
    private $firebaseToken;

    public function __construct()
    {
        // Init Guzzle client
        $this->client = new Client();
        // Render accesstoken
        $scope = [
            'https://www.googleapis.com/auth/firebase.messaging'
        ];
        $pathToServiceAccount = storage_path('firebase.json');
        $credentials = new ServiceAccountCredentials($scope, $pathToServiceAccount);
        $credentials->fetchAuthToken();
        $this->firebaseToken = $credentials->getLastReceivedToken()["access_token"];
    }

    /**
     * Function  service send nofitication to device
     *
     * @param string $title push title
     * @param string $content message
     * @param string $deviceToken of device
     * @return void | mixed
     */
    public function sendFCM($title, $content, $deviceToken)
    {
        try {
            $temp = $this->client->request('POST', self::FCM_URL, [
                'headers' => [
                    'Authorization' => 'Bearer ' . $this->firebaseToken,
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'message' => [
                        'token' => $deviceToken,
                        'notification' => [
                            'title' => $title,
                            'body' => $content,
                        ],
                    ],
                ],
            ]);
            Log::info('FCM gửi thành công', [
                'status' => $temp->getStatusCode(),
                'body' => json_decode($temp->getBody()->getContents(), true),
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error($e);
            return false;
        }
    }
}
