<?php

namespace App\Exceptions;

use RuntimeException;

/** Midtrans tidak dapat dihubungi atau membalas di luar format yang dikenal. */
class MidtransException extends RuntimeException {}
