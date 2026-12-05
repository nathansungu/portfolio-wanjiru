<?php

namespace App\Http\Controllers\Public;

use App\Actions\Shop\HandleMpesaCallback;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MpesaCallbackController extends Controller
{
    public function __invoke(Request $request, string $token, HandleMpesaCallback $action): JsonResponse
    {
        $expected = (string) config('mpesa.callback_token');

        abort_if($expected === '' || ! hash_equals($expected, $token), 404);

        $action->handle($request->json()->all());

        // Daraja only needs an acknowledgement; retries are handled by idempotency.
        return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
    }
}
