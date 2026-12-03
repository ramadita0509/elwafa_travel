<?php

namespace App\Imports;

use RuntimeException;

/**
 * A spreadsheet cell holds a value that cannot be read. The message is shown to the admin.
 */
class InvalidSpreadsheetValue extends RuntimeException {}
