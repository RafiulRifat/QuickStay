<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ValidatePhotos
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->allFiles()) {
            if (env('VERCEL')) {
                throw ValidationException::withMessages(['photo' => 'Uploads are unavailable in this hosted demo.']);
            }
            $photo = 'file|image|mimes:jpeg,jpg,png,webp|max:3072|dimensions:max_width=4500,max_height=4500';
            $request->validate([
                'image' => 'nullable|'.$photo,
                'photo' => 'nullable|'.$photo,
                'multi_img' => 'nullable|array|max:8',
                'multi_img.*' => $photo,
            ]);
        }

        return $next($request);
    }
}
