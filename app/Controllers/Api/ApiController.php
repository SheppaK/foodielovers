<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Request;
use App\Core\Validator;

abstract class ApiController
{
    protected function user(): array
    {
        $user = Auth::user();
        if (!$user) {
            json_response(['ok' => false, 'message' => 'Sign in required.'], 401);
        }
        return $user;
    }

    protected function ok(array $data = [], string $message = '', int $status = 200): never
    {
        json_response(['ok' => true, 'message' => $message, 'data' => $data], $status);
    }

    protected function fail(string $message, int $status = 422, array $extra = []): never
    {
        json_response(array_merge(['ok' => false, 'message' => $message], $extra), $status);
    }

    protected function validate(Request $request, array $rules): array
    {
        $data = [];
        foreach ($rules as $field => $rule) {
            $value = $request->input($field);
            if (is_string($value) && !str_contains((string) $field, 'password')) {
                $value = trim(strip_tags($value));
            }
            $data[$field] = $value;
            if (is_string($rule) && str_contains($rule, 'confirmed')) {
                $data[$field . '_confirmation'] = (string) $request->input($field . '_confirmation', '');
            }
        }
        $validator = Validator::make($data, $rules);
        if ($validator->fails()) {
            json_response([
                'ok' => false,
                'message' => 'Please check the form.',
                'errors' => $validator->errors(),
            ], 422);
        }
        return $data;
    }

    protected function idList(Request $request, string $key): array
    {
        $raw = $request->input($key, []);
        if (!is_array($raw)) {
            return [];
        }
        $ids = [];
        foreach ($raw as $value) {
            if (is_array($value)) {
                continue;
            }
            $ids[] = (int) $value;
        }
        return $ids;
    }
}
