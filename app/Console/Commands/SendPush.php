<?php

namespace App\Console\Commands;

use App\Models\Push;
use App\Services\FirebaseService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SendPush extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:send-push';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Query all push from pushes table.
        $pushes = Push::join('users', 'pushes.user_id', 'users.id')
            ->where('pushes.status', 'wait')
            ->select(
                'pushes.id',
                'pushes.title',
                'pushes.content',
                'pushes.status',
                'pushes.actor_id',
                'users.device_token'
            )->get();
        if (!count($pushes)) {
            Log::info('Cannot find the pushes data.');
            return null;
        }
        // Doing send push to user devices.
        $firebaseService = new FirebaseService();
        foreach ($pushes as $push) {
            // Send push to devices.
            $temp = $firebaseService->sendFCM(
                $push->title,
                $push->content,
                $push->device_token
            );
            // Send to devices success.
            if ($temp) {
                if (is_null($push->device_token)) {
                    Log::info('Cannot find device of user id: ' . $push->user_id);
                    continue;
                }
                // Change status in table pushes to 'done'.
                DB::table('pushes')->where('id', $push->id)
                    ->update([
                        'status' => 'done',
                        'updated_at' => now()
                    ]);
            } else {
                // Send to devices failed, remove current device token.
                DB::table('users')->where('id', $push->user_id)
                    ->update([
                        'device_token' => null
                    ]);
            }
        }
    }
}
