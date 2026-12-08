[![Latest Stable Version](https://poser.pugx.org/avenyra/module-graph-ql-logger/v)](https://packagist.org/packages/avenyra/module-graph-ql-logger)
[![Total Downloads](https://poser.pugx.org/avenyra/module-graph-ql-logger/downloads)](https://packagist.org/packages/avenyra/module-graph-ql-logger)
[![License](https://poser.pugx.org/avenyra/module-graph-ql-logger/license)](https://packagist.org/packages/avenyra/module-graph-ql-logger)

# Avenyra GraphQl Logger

A Magento 2 module that logs incoming GraphQL requests (uncached and cached) to the file system, database, or both—with an Admin UI grid, slide-out log viewer, operation/IP/token filtering, and production-grade safeguards.

## Features

- **Flexible Log Storage**: Save logs to the file system, database, or both
- **Admin Log Viewer**: Browse, filter, mass-delete, or clear logs from the Magento Admin, with a slide-out detail view for full request and response data
- **Request & Response Details**: Captures trace ID, client IP, store, HTTP method and status, duration, URL, headers, variables, and bodies
- **Operation Filtering**: Log all GraphQL operations or only specific operations you choose to watch
- **IP & Authorization Filtering**: Restrict logging to specific client IP addresses or specific Bearer authorization tokens
- **Automatic Sensitive Data Redaction**: Masks authorization headers, cookies, API keys, passwords, tokens, and secrets before storing logs
- **Cached GET Request Logging**: Optionally log cached GraphQL GET requests along with their responses
- **Performance & Retention Controls**: Supports async queue logging, payload size limits, request sampling (with always-log-errors), and automatic log cleanup

## System Requirements

- **PHP**: 8.3+ (8.1+ for 1.x)
- **Magento**: 2.4.5+

## Installation

### Via Composer (Recommended)

```bash
composer require avenyra/module-graph-ql-logger
php bin/magento module:enable Avenyra_GraphQlLogger
php bin/magento setup:upgrade
php bin/magento setup:di:compile
php bin/magento setup:static-content:deploy
php bin/magento cache:flush
```

## Configuration

1. Navigate to **Stores > Configuration > Avenyra > GraphQl Logger**
2. Set **Enable GraphQL Logger** to **Yes**
3. Choose **Log Storage** (`File System`, `Database`, or `Both`)
4. Optionally configure:
   - **Enable Cached Request Logger** (logs `GET` requests including response data)
   - **Track All Operations** / **Operations to Watch**
   - **Enable IP-Based Logging** / **Allowed IP Addresses**
   - **Enable Authorization Token Filtering** / **Allowed Authorization Tokens**
   - **Enable Async Queue Logging**, **Max Payload Size**, **Sampling Rate**, **Always Log Errors**, and **Database Log Retention (Days)**
5. Click **Save Config**

## Support

Found a bug or issue? Please <a href="https://github.com/Avenyra/magento2-GraphQlLogger/issues">open an issue</a> on GitHub.

## Author

**Avenyra Solutions**

## License

This module is licensed under the [MIT License](https://opensource.org/licenses/MIT).
