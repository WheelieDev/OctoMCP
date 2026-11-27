<?php

namespace App\Energy;

use RuntimeException;

/**
 * A problem with the user's request or their account that the MCP client
 * should show them as is, so its message is written for the user.
 */
class EnergyException extends RuntimeException {}
