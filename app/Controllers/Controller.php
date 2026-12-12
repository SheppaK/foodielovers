<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Session;
use App\Core\Validator;

abstract class Controller
{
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
            $old = [];
            foreach ($data as $key => $value) {
                if (!str_contains((string) $key, 'password') && !is_array($value)) {
                    $old[$key] = $value;
                }
            }
            Session::flash('errors', $validator->errors());
            Session::flash('_old', $old);
            back();
        }
        return $data;
    }

    protected function finish(Request $request, bool $ok, string $message, array $extra = []): never
    {
        if ($request->wantsJson()) {
            json_response(array_merge(['ok' => $ok, 'message' => $message], $extra), $ok ? 200 : 422);
        }
        Session::flash($ok ? 'success' : 'error', $message);
        back();
    }
}
