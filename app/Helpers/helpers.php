<?php

use Illuminate\Http\JsonResponse;

function json_response($success, $message = null, $data = null, $code = 200) : JsonResponse
{
    return response()->json([
        'success' => $success,
        'message' => $message,
        'data' => $data
    ], $code);
}
function json_abort($code, $message = null) : void
{
    abort(response()->json([
        'success' => false,
        'message' => $message
    ], $code));
}

function json_dd($data,  $code = 500) : JsonResponse
{
    response()->json([
        'success' => false,
        'message' => 'Dump and Die',
        'data' => $data
    ], $code)->throwResponse();
}
