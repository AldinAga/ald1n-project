<?php

declare(strict_types=1);

use App\Http\Controllers\McpController;
use App\Http\Middleware\AuthenticateMcpToken;
use Illuminate\Support\Facades\Route;

// MCP server (faza 1, samo čitanje). Bez sesije, bez cookie-ja, bez CORS-a: autentikacija je isključivo Bearer MCP token.
Route::middleware(AuthenticateMcpToken::class)->group(function (): void {
    Route::post('/mcp', [McpController::class, 'handle'])->name('mcp.handle');
    Route::get('/mcp', [McpController::class, 'stream'])->name('mcp.stream');
});
