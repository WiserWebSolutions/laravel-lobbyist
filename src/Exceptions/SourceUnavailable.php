<?php

namespace WiserWebSolutions\Lobbyist\Exceptions;

use RuntimeException;

/** An official source has not supplied a usable record; retry in a later run. */
class SourceUnavailable extends RuntimeException {}
