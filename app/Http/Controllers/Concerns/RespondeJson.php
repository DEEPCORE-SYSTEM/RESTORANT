<?php

namespace App\Http\Controllers\Concerns;

trait RespondeJson
{
    
    protected function jsonSuccess($data = null, string $message = null, int $status = 200)
    {
        $response = ['success' => true];
        
        if ($message !== null) {
            $response['message'] = $message;
        }
        
        if ($data !== null) {

            $response['data'] = $data;
        }
        
        return response()->json($response, $status);
    }

    
    protected function jsonError(string $message, int $status = 400, array $errors = null)
    {
        $response = [
            'success' => false,
            'error' => $message
        ];
        
        if ($errors !== null) {
            $response['errors'] = $errors;
        }
        
        return response()->json($response, $status);
    }

    
    protected function responder($request, $successData = null, string $successMessage = null, string $redirectRoute = null)
    {
        if ($request->expectsJson() || $request->ajax()) {
            return $this->jsonSuccess($successData, $successMessage);
        }
        
        $redirect = $redirectRoute ? redirect()->route($redirectRoute) : back();
        return $successMessage 
            ? $redirect->with('success', $successMessage)
            : $redirect;
    }
}

