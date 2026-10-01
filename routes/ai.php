<?php

declare(strict_types=1);

use Laravel\Mcp\Facades\Mcp;
use App\Mcp\Servers\LyrPickleballServer;

// HTTP transport (Cursor, Claude Code, other remote MCP clients).
// Endpoint: POST https://<host>/mcp/lyr-pickleball
Mcp::web('/mcp/lyr-pickleball', LyrPickleballServer::class);
// CORRECT (Creates /mcp/lyr-pickleball)
// Mcp::web('lyr-pickleball', LyrPickleballServer::class);

// Stdio transport (local development via `php artisan mcp:start lyr-pickleball`).
Mcp::local('lyr-pickleball', LyrPickleballServer::class);
