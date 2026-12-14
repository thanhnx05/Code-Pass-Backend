<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class SwaggerUiController extends Controller
{
    /**
     * Hiển thị giao diện CodePass Swagger UI (OpenAPI 3.1).
     */
    public function index(): View
    {
        return view('swagger');
    }
}
