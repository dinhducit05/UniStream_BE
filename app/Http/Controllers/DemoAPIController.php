<?php

namespace App\Http\Controllers;

use App\Models\Push;
use App\Services\ResponseAPI;
use Illuminate\Http\Request;

class DemoAPIController extends Controller
{
    private ResponseAPI $responseAPI;

    /**
     * Constructor method init responseAPI to client.
     */
    public function __construct()
    {
        $this->responseAPI = new ResponseAPI();
    }

    public function demoAPI(Request $request)
    {
        $pushes = Push::paginate(config('const.paginate'));
        if (count($pushes) <= 0) {
            return $this->responseAPI->dataNotfound();
        }
        return $this->responseAPI->success($pushes);
    }
}
