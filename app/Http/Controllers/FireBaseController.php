<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;

class FireBaseController extends Controller
{
    public function saveToken(Request $request)
    {
        $param = $request->all();
        // Save FireBase token to DB.
        $userId = Auth::user()->id;
        try {
            DB::beginTransaction();
            $getCurrentDevice = DB::table('users')
                ->select('device_token')
                ->where('id', $userId)
                ->first();
            $currentDevice = !empty($getCurrentDevice) ? $getCurrentDevice->device_token : null;
            // if (empty($currentDevice)) {
            $currentDevice = $param['fcmToken'];
            // } 
            DB::table('users')
                ->where('id', $userId)
                ->update(['device_token' => $currentDevice]);
            DB::commit();
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error($e);
            return false;
        }
    }
}
