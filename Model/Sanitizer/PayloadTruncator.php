<?php
/**
 * Copyright © Avenyra. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Avenyra\GraphQlLogger\Model\Sanitizer;

class PayloadTruncator
{
    private const string TRUNCATED_MARKER = "\n...[TRUNCATED]";

    /**
     * Truncate payload to maxBytes if it exceeds the limit
     *
     * @param string|null $content
     * @param int $maxBytes
     * @return string|null
     */
    public function truncate(?string $content, int $maxBytes): ?string
    {
        if ($content === null || $maxBytes <= 0) {
            return $content;
        }

        if (strlen($content) <= $maxBytes) {
            return $content;
        }

        return substr($content, 0, $maxBytes) . self::TRUNCATED_MARKER;
    }
}
