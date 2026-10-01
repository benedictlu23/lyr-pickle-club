<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| LYR MCP Server Configuration
|--------------------------------------------------------------------------
| Configuration for the LYR Pickleball MCP server.
|
| MCP_LYR_DEV_TOKEN – a pre-generated raw token that maps to an existing
| admin user's api_token column (hashed). Set this in .env so that during
| local development you do not need to call LoginTool for every test run.
|
| To generate a dev token:
|   1. Login via LoginTool and copy the returned api_token.
|   2. Set MCP_LYR_DEV_TOKEN=<that value> in .env.
|   3. Any tool call that omits api_token will fall back to this token.
|
| Leave blank (or unset) in production.
*/

return [

    /*
     * Pre-authenticated developer token for local/testing use only.
     * This bypasses the need to call LoginTool on every conversation.
     * Corresponds to a raw (un-hashed) api_token stored in .env.
     *
     * Usage in .env:
     *   MCP_LYR_DEV_TOKEN=your_raw_token_here
     */
    'dev_token' => env('MCP_LYR_DEV_TOKEN', ''),

];
