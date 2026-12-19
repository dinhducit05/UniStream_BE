<?php

namespace App\Console\Commands;

use App\Models\Comment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class DetectComment extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:detect-comment';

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
        // Query all comment and send to PythonAI
        $comments = Comment::where('check_detect_comment', 0)->get();
        if (!count($comments)) {
            return null;
        }
        foreach ($comments as $comment) {
            $payload = [
                'comment' => $comment->comment
            ];

            // Send req to PythonAI.
            $result = Http::post("http://127.0.0.1:5000/detect", $payload);
            $response = $result->json();

            DB::table('comments')->where('id', $comment->id)->update([
                'check_detect_comment' => 1
            ]);

            // Check response from PythonAI.
            if (!$response['is_bad']) {
                continue;
            }
            // Bad comment.
            $currentBadCmt = DB::table('users')->where('id', $comment->user_id)
                ->select('toxic_comments')->first();
            $badCmt = $currentBadCmt->toxic_comments + 1;
            // Update new bad comment.
            DB::table('users')->where('id', $comment->user_id)
                ->update([
                    'toxic_comments' => $badCmt
                ]);
            echo "Detected comment id: " . $comment->id . " done.";
        }
    }
}
