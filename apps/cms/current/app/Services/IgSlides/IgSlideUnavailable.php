<?php

declare(strict_types=1);

namespace App\Services\IgSlides;

use RuntimeException;

/**
 * The product or slide may not be drawn (no stock, no usable photo, bad index).
 * One generic outcome for callers; the message is for logs only.
 *
 * @author Ald1n <https://ald1n.com>
 */
final class IgSlideUnavailable extends RuntimeException
{
}
