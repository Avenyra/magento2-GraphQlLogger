<?php

/**
 * Copyright © Avenyra. All rights reserved.
 * See COPYING.txt for license details.
 */

declare(strict_types=1);

namespace Avenyra\GraphQlLogger\Api;

use Magento\GraphQl\Model\Query\Logger\LoggerInterface as GraphQlLoggerInterface;

interface LoggerInterface extends GraphQlLoggerInterface
{
    public const REQUEST_URL = 'GraphQlRequestUrl';
    public const QUERY = 'GraphQlQuery';
    public const VARIABLES = 'GraphQlVariables';
    public const TRACE_ID = 'GraphQlTraceId';
    public const CLIENT_IP = 'GraphQlClientIp';
    public const RAW_AUTH_TOKEN = 'GraphQlRawAuthToken';
    public const HTTP_STATUS = 'GraphQlHttpStatus';
    public const DURATION_MS = 'GraphQlDurationMs';
    public const REQUEST_HEADERS = 'GraphQlRequestHeaders';
    public const RESPONSE_HEADERS = 'GraphQlResponseHeaders';
    public const RESPONSE_BODY = 'GraphQlResponseBody';
}
