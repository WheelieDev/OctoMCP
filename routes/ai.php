<?php

use App\Mcp\Servers\EnergyServer;
use Laravel\Mcp\Facades\Mcp;

// OAuth discovery (/.well-known/...) and dynamic client registration
// (POST /oauth/register), so MCP clients can connect themselves. Passport
// serves /oauth/authorize and /oauth/token.
Mcp::oauthRoutes();

Mcp::web('/mcp', EnergyServer::class)->middleware('auth:api');
