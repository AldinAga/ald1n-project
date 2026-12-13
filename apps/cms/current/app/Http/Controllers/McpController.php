<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mcp\McpServer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Streamable HTTP krajnja tačka: jedan POST po JSON-RPC poruci, odgovor je JSON. */
final class McpController extends Controller
{
    public function handle(Request $request, McpServer $server): JsonResponse|Response
    {
        $raw = $request->getContent();
        $message = json_decode($raw, true, 32);
        if ($raw === '' || json_last_error() !== JSON_ERROR_NONE) {
            return response()->json($server->error(null, McpServer::PARSE_ERROR, 'Neispravan JSON.'), 400);
        }

        $response = $server->handle($message, $request->user(), $request->attributes->get('mcp_token'), $request);
        if ($response === null) {
            return response('', 202);
        }

        return response()->json($response, 200, [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
    }

    /** Server ne nudi SSE tok pa GET nije podržan (dozvoljeno specifikacijom). */
    public function stream(): JsonResponse
    {
        return response()->json(['jsonrpc' => '2.0', 'id' => null, 'error' => ['code' => -32601, 'message' => 'Koristite POST.']], 405, ['Allow' => 'POST']);
    }
}
