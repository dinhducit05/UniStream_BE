<?php

namespace App\Http\Controllers;

use App\Models\Live;
use App\Models\Push;
use App\Models\User;
use App\Models\Comment;
use Illuminate\Http\Request;
use App\Services\ResponseAPI;
use App\Services\YoutubeLiveService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UserController extends Controller
{
    private ResponseAPI $responseAPI;

    /**
     * Controller method get get my info.
     * 
     * @param Request $request
     * @return bool|string
     */
    public function __construct()
    {
        $this->responseAPI = new ResponseAPI();
    }

    /**
     * 
     */
    public function index(Request $request)
    {
        $param = $request->all();
        $userId = Auth::user()->id;
        $responseData = [];
        $myLive = Live::join('users', 'lives.streamer_id', 'users.id')
            ->select(
                'lives.id',
                'lives.streamer_id',
                'lives.title',
                'lives.thumbnail',
                'lives.time_start',
                'users.avatar',
                'users.name',
            )
            ->where('lives.streamer_id', $userId)
            ->orderBy('lives.time_start', 'DESC')
            ->orderBy('lives.id', 'DESC')
            ->first();

        if ($myLive) {
            $myLive->_thumbnail = env('APP_URL') . '/UniStream/public/thumbnails/' . $myLive->thumbnail;
        }

        // A user without a session of their own can still discover every live.
        $listLive = $this->getOtherLive($userId);

        $responseData['my_live'] = $myLive;
        $responseData['list_live'] = $listLive;
        return $this->responseAPI->success($responseData);
    }

    /**
     * 
     */
    public function myInfo(Request $request)
    {
        $user = Auth::user();
        if (!$user) {
            return $this->responseAPI->forbidden();
        }
        return $this->responseAPI->success($user);
    }

    public function notifications(Request $request)
    {
        $userId = Auth::user()->id;
        $notifications = Push::join('users', 'pushes.actor_id', 'users.id')
            ->where('pushes.user_id', $userId)
            ->select(
                'pushes.id',
                'pushes.user_id',
                'pushes.title',
                'pushes.status',
                'pushes.created_at',
                'users.avatar'
            )
            ->orderBy('created_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()->map(function ($notify) {
                $notify->time_ago = $notify->created_at->diffForHumans();
                return $notify;
            });
        if (count($notifications)) {
            return $this->responseAPI->success($notifications);
        }
        return $this->responseAPI->dataNotfound();
    }

    public function saveKey(Request $request)
    {
        $param = $request->all();
        $userId = Auth::user()->id;
        $user = User::find($userId);
        $user->client_id = $param['google_client_id'];
        $user->client_secret = $param['google_client_secret'];
        $user->update();
        return $this->responseAPI->success($user);
    }

    /**
     * Controller method register new live and push to followers.
     * 
     * @param Request $request
     * @return bool|string
     */
    public function registerLive(Request $request)
    {
        $param = $request->all();
        $userId = Auth::user()->id;

        // Query Google live token
        $googleLiveToken = User::select('google_token')->where('id', Auth::id())->first();
        if (is_null($googleLiveToken->google_token)) {
            return $this->responseAPI->UnAuthorization();
        }
        // Create new Live session.
        $youtubeLiveService = new YoutubeLiveService();
        try {
            $liveSession = $youtubeLiveService->createLiveStream(
                $param['title'],
                $googleLiveToken->google_token
            );
        } catch (\Google\Service\Exception $exception) {
            foreach ($exception->getErrors() as $error) {
                if (($error['reason'] ?? '') === 'invalidEmbedSetting') {
                    return response()->json([
                        'message' => 'YouTube chưa cho phép nhúng livestream của kênh này. Hãy kiểm tra YouTube Studio > Cài đặt > Kênh > Điều kiện sử dụng tính năng và bật quyền nhúng livestream trước khi tạo phiên trên UniStream.',
                    ], 422);
                }
            }
            throw $exception;
        }
        if ($liveSession == 'Token expired') {
            DB::table('users')->where('id', $userId)->update([
                'google_token' => null
            ]);
            return $this->responseAPI->UnAuthorization();
        }

        $live = new Live();
        $live->streamer_id = $userId;
        $live->title = $param['title'];
        $live->time_start = $param['start_time'];
        $live->time_end = null;
        // $live->stream_url = '';
        // $live->stream_key = '';
        // $live->watch_url = '';
        $live->stream_url = $liveSession['stream_url'];
        $live->stream_key = $liveSession['stream_key'];
        $live->watch_url = $liveSession['watch_url'];
        $live->embed_url = $liveSession['embed_url'];
        // TODO save image to public folder.
        $file = $request->file('thumbnail');
        $fileName = md5(now()) . '.' . $file->getClientOriginalExtension();
        $file->move(public_path('thumbnails'), $fileName);
        $live->thumbnail = $fileName;
        $live->save();

        // Query my follow.
        $follwers = DB::table('followings')
            ->where('user_id', $userId)
            ->select('user_id', 'follow_id')
            ->get()
            ->toArray();
        if (count($follwers)) {
            // Insert into pushes table.
            $pushData = [];
            foreach ($follwers as $follow) {
                $pushData[] = [
                    'title' => 'Thong bao tu Uni Stream',
                    'content' => $param['title'],
                    'status' => 'wait',
                    'user_id' => $follow->follow_id,
                    'actor_id' => $userId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
            DB::table('pushes')->insert($pushData);
        }
        return $this->responseAPI->success($live);
    }

    public function liveDetail(Request $request, $id)
    {
        $live = Live::join('users', 'lives.streamer_id', 'users.id')
            ->select(
                'lives.id',
                'users.name as streamer',
                'users.avatar',
                'lives.thumbnail',
                'lives.title',
                'lives.time_start',
                'lives.watch_url',
                'lives.embed_url',
                'lives.stream_url',
                'lives.stream_key',
                'lives.streamer_id'
            )
            ->where('lives.id', $id)->first();
        $live->thumbnail = env('APP_URL') . '/UniStream/public/thumbnails/' . $live->thumbnail;
        if (!$live) {
            return $this->responseAPI->dataNotfound();
        }

        // Check follow.
        $live->follow = null;
        $userId = Auth::user()->id;

        // Case 1: my live cannot show button "follow"
        if ($live->streamer_id == $userId) {
            $live->follow = 2;
        } else {
            // Case 2: if user has not follow.
            $checkFollow = DB::table('followings')
                ->where('user_id', $userId)
                ->where('follow_id', $live->streamer_id)
                ->count();
            if ($checkFollow > 0) {
                $live->follow = 1;
            } else {
                // Case 3: if user has followed.
                $live->follow = 0;
            }
        }

        $dataResponse['live'] = $live;
        // Get other live.
        $listLive = $this->getOtherLive($live->streamer_id);
        $dataResponse['list_live'] = $listLive;

        return $this->responseAPI->success($dataResponse);
    }

    private function getOtherLive($streamerId)
    {
        return Live::join('users', 'lives.streamer_id', 'users.id')
            ->select(
                'lives.id',
                'lives.streamer_id',
                'lives.title',
                'lives.thumbnail',
                'lives.time_start',
                'users.avatar',
                'users.name',
            )
            ->where('lives.streamer_id', '<>', $streamerId)
            ->orderBy('lives.time_start', 'DESC')
            ->orderBy('lives.id', 'DESC')
            ->get()->map(function ($live) {
                $live->_thumbnail = env('APP_URL') . '/UniStream/public/thumbnails/' . $live->thumbnail;
                return $live;
            });
    }

    /**
     * Controller method render Google Auth URL
     *
     * @param \Illuminate\Http\Request $request
     * @return bool|string auth url
     */
    public function getGoogleLiveAuthURL(Request $request)
    {
        $youtubeLiveService = new YoutubeLiveService();
        // Response redirect url to client.
        return $this->responseAPI->success(
            $youtubeLiveService->redirectAuthGoogle() // Client using this url access and get code.
        );
    }

    /**
     * Controller method render Google live token
     *
     * @param \Illuminate\Http\Request $request
     * @return bool|string
     */
    public function renderToken(Request $request)
    {
        $param = $request->all();
        $streamerId = Auth::id();
        // Render token data
        $youtubeLiveService = new YoutubeLiveService();
        $liveTokenData = $youtubeLiveService->renderToken($param['code'], $streamerId);
        // Save token to DB
        try {
            DB::table('users')->where('id', $streamerId)->update([
                'google_token' => $liveTokenData['google_live_token']
            ]);
            return $this->responseAPI->success($streamerId);
        } catch (\Exception $e) {
            Log::error($e);
            return $this->responseAPI->InternalServerError();
        }
    }

    public function comments(Request $request)
    {
        $param = $request->all();
        $comments = Comment::join('users', 'comments.user_id', 'users.id')
            ->select(
                'comments.id',
                'comments.comment',
                'users.avatar',
                'users.name',
                'comments.created_at',
                'comments.updated_at',
                'comments.live_id'
            )
            ->where('comments.live_id', $param['live_id'])
            ->orderBy('comments.created_at', 'ASC')
            ->orderBy('comments.id', 'ASC')
            ->get();
        return $this->responseAPI->success($comments);
    }

    public function comment(Request $request)
    {
        $param = $request->all();
        $userId = Auth::user()->id;
        $comment = new Comment();
        $comment->user_id = $userId;
        $comment->comment = $param['comment'];
        $comment->live_id = $param['live_id'];
        $comment->created_at = Carbon::now();
        $comment->updated_at = Carbon::now();
        $comment->save();
        return $this->responseAPI->success([
            'id' => $comment->id,
            'name' => Auth::user()->name,
            'avatar' => Auth::user()->avatar,
            'comment' => $comment->comment,
            'created_at' => $comment->created_at,
            'updated_at' => $comment->updated_at
        ]);
    }

    public function checkToxicComment(Request $request)
    {
        return $this->responseAPI->success(Auth::user()->toxic_comments);
    }
}
