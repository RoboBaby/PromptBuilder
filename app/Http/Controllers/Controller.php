<?php

namespace App\Http\Controllers;

/**
 * Base Controller
 *
 * Base controller class for all application controllers
 */
abstract class Controller
{
    /**
     * Return a JSON response
     */
    protected function jsonResponse(array $data, int $status = 200)
    {
        return response()->json($data, $status);
    }

    /**
     * Return a success JSON response
     */
    protected function successResponse($data = null, string $message = 'Success', int $status = 200)
    {
        $response = [
            'success' => true,
            'message' => $message
        ];

        if ($data !== null) {
            $response['data'] = $data;
        }

        return $this->jsonResponse($response, $status);
    }

    /**
     * Return an error JSON response
     */
    protected function errorResponse(string $message, int $status = 400, $errors = null)
    {
        $response = [
            'success' => false,
            'message' => $message
        ];

        if ($errors !== null) {
            $response['errors'] = $errors;
        }

        return $this->jsonResponse($response, $status);
    }
}
