<?php

namespace App\Octopus;

use RuntimeException;

/**
 * Octopus refused the API key, or the API key cannot see the account number.
 */
class OctopusCredentialsRejected extends RuntimeException {}
