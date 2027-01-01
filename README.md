# Enhance API

A modern, dependency-free PHP client for the [Enhance](https://enhance.com) control panel API.

- **Vanilla** – zero runtime dependencies, only the `curl` and `json` extensions.
- **Complete** – 502 operations across 34 resources, covering the Enhance API (v12.29.0); see [what is left out](docs/README.md#not-covered).
- **Type-safe** – typed DTOs, enums, and resource methods built on PHP 8.4 features (property hooks, `readonly`, backed enums).

## Requirements

- PHP 8.4 or higher
- `ext-curl`, `ext-json`

## Installation

```bash
composer require gosuccess/enhance-api
```

## Quick start

```php
use GoSuccess\Enhance\Enhance;

$enhance = Enhance::create(
    host: 'https://cp.example.com/api',
    orgId: 'your-organization-uuid',
    accessToken: 'your-access-token',
);

// Read the API version
echo $enhance->install->orchdVersion();

// List the organization's plans (uses the configured organization id)
$plans = $enhance->plans->getPlans();
```

Every API section is exposed as a resource on the `Enhance` object, e.g.
`$enhance->websites`, `$enhance->servers`, `$enhance->orgs`, `$enhance->plans`,
`$enhance->subscriptions`, `$enhance->domains`, `$enhance->dns`,
`$enhance->emails`, `$enhance->backups`, `$enhance->ssl`, and so on.

## Documentation & examples

- **[docs/](docs/README.md)** – one reference page per resource, listing every
  method with its route, parameters, and a usage example.
- **[examples/](examples/README.md)** – runnable scripts (account overview,
  error handling, a full create/read/delete lifecycle).

## Working with DTOs

Request bodies are typed DTOs; only the properties you set are sent. Responses
are hydrated into DTOs automatically.

```php
use GoSuccess\Enhance\DTO\NewWebsite;
use GoSuccess\Enhance\Enum\PhpVersion;
use GoSuccess\Enhance\Enum\WebsiteKind;

$website = new NewWebsite();
$website->domain = 'example.test';
$website->phpVersion = PhpVersion::Php84;

$created = $enhance->websites->createWebsite($website, WebsiteKind::Normal);

echo $created->id; // NewResourceUuid::$id
```

By default, properties left as `null` are omitted from the request body. Where
the API allows clearing a field of an update, it takes an `UnsetType` for it:

```php
use GoSuccess\Enhance\DTO\UnsetType;
use GoSuccess\Enhance\DTO\UpdateWebsite;

$unset = new UnsetType();
$unset->unset = true;

$update = new UpdateWebsite();
$update->subscriptionId = $unset;

$enhance->websites->updateWebsite($websiteId, $update);
```

For a field that is nullable instead, mark it with `setNull()` so it is sent as
an explicit `null`:

```php
use GoSuccess\Enhance\DTO\SetCgroupLimits;

$limits = new SetCgroupLimits();
$limits->setNull('swapLimit');
```

The limits of `CgroupLimits` do not need this: a limit set to `null` is sent as
`null`, and one that was never set is omitted.

### Path parameters

Pass ids, names and email addresses as they are. The client encodes them for
the URL; a value you encode yourself would be encoded twice.

### The organization id

Most endpoints are scoped to an organization. The `orgId` you pass to
`Enhance::create()` is used by default, so you can omit it. Pass it explicitly
to target a different organization (e.g. as an MO managing customers):

```php
$enhance->websites->getWebsites();                        // configured organization
$enhance->websites->getWebsites(orgId: 'other-org-uuid'); // another organization
```

## Pagination

Listing endpoints accept `offset`/`limit`. `Paginator::items()` transparently
walks every page for you:

```php
use GoSuccess\Enhance\Util\Paginator;

foreach (Paginator::items(
    fn (int $offset, int $limit) => $enhance->websites->getWebsites(offset: $offset, limit: $limit),
) as $website) {
    echo $website->id . "\n";
}
```

## Configuration

`Enhance::create()` covers the common case. For finer control, build a
`Configuration` and pass it to the constructor:

```php
use GoSuccess\Enhance\Enhance;
use GoSuccess\Enhance\Client\Configuration;

$config = new Configuration('https://cp.example.com/api', 'org-uuid', 'access-token');
$config->timeout = 60;     // request timeout in seconds (default 30)
$config->maxRetries = 3;   // retries for transient failures (default 2)
$config->verifySsl = true; // TLS verification (enabled by default)
$config->retryOnRateLimit = true; // false: a 429 throws at once instead of waiting

$enhance = new Enhance($config);
```

A `429` is retried after `Retry-After` (capped at a minute) unless
`retryOnRateLimit` is off; then it throws the `RateLimitException` right away,
while transport errors and `5xx` responses of `GET`, `PUT` and `DELETE` are
still retried. That suits callers with a deadline of their own.
`UpdateEmailPassword` and `updateJoomlaUsername` are not repeated after such an
error, because a first attempt that succeeded would make the second one fail.

## Error handling

Non-2xx responses throw a typed exception. All of them extend
`GoSuccess\Enhance\Exception\ApiException`, which carries the status code and
response body as context.

```php
use GoSuccess\Enhance\Exception\ApiException;
use GoSuccess\Enhance\Exception\NotFoundException;

try {
    $plan = $enhance->plans->getPlan(123);
} catch (NotFoundException $e) {
    // 404
} catch (ApiException $e) {
    echo $e->getMessage();
    $context = $e->getContext(); // ['status' => int, 'body' => mixed]
}
```

| Status | Exception |
| ------ | --------- |
| 400 | `BadRequestException` |
| 401 | `UnauthorizedException` |
| 403 | `ForbiddenException` |
| 404 | `NotFoundException` |
| 409 | `ConflictException` |
| 429 | `RateLimitException` |
| 5xx | `ServerException` |
| transport error | `TransportException` |

A `TransportException` means that no usable answer arrived (connection error,
timeout, refused response); the request may still have been processed.
`getPrevious()` returns the exception of the transport. The class extends
`RequestException`, which is also thrown when a request cannot be sent at all,
such as when the cURL extension is missing.

Redirects are never followed and are not treated as errors: the SSO endpoints
document a 3xx as their success case, so the response is returned and its
target can be read from `Response::$location`.

## Custom transport

`ApiClient` builds the request (URL, query, headers, JSON body), retries
transient failures and maps the response to typed exceptions. The bytes go
over the wire through a `GoSuccess\Enhance\Http\Transport`; the default is
`CurlTransport`. Pass your own to route the requests through your
application's HTTP stack, fake them in tests or limit the response size,
while keeping the retry policy and the error mapping:

```php
use GoSuccess\Enhance\Client\Configuration;
use GoSuccess\Enhance\Enum\HttpMethod;
use GoSuccess\Enhance\Http\RawResponse;
use GoSuccess\Enhance\Http\Transport;

final class MyTransport implements Transport
{
    public function send(HttpMethod $method, string $url, array $headers, string|array|null $payload, Configuration $config): RawResponse
    {
        // $headers are complete lines ("Accept: application/json"); an array payload is a multipart form.
        // Throw GoSuccess\Enhance\Exception\TransportException on connection errors and timeouts,
        // return HTTP error statuses as a normal RawResponse, never follow redirects.
    }
}

$enhance = new Enhance($config, transport: new MyTransport());
```

## Custom HTTP client

To replace the whole client instead (no retries, no error mapping), implement
`GoSuccess\Enhance\Contract\HttpClientInterface`:

```php
$enhance = new Enhance($config, $myHttpClient);
```

Encode a JSON body with `json_encode(AbstractDto::toJsonValue($body))`
(`GoSuccess\Enhance\Base\AbstractDto`): plain `json_encode()` turns a DTO
without any field set into `[]`, while the API expects an object.

## Architecture

```
src/
  Enhance.php          Entry point, one resource per API section
  Client/              Configuration and the cURL ApiClient
  Contract/            HttpClientInterface
  Http/                Response, RawResponse, Transport and CurlTransport
  Resource/            34 resources (502 methods)
  DTO/                 378 hydratable data transfer objects
  Enum/                71 enums + HttpMethod/HttpStatusCode
  Exception/           Typed exception hierarchy
  Base/                AbstractResource, AbstractDto
  Attribute/           ArrayItemType, JsonObject
```

## Development

The `Resource`, `DTO`, and `Enum` classes were originally derived from the
Enhance OpenAPI specification and are now maintained by hand. They follow
version 12.29.0 of the specification, a snapshot of which is kept in
[`resources/specs/oas3-api.yaml`](resources/specs/oas3-api.yaml).

```bash
composer cs:fix       # apply coding standards
composer analyse      # PHPStan
composer test         # PHPUnit
composer check        # all of the above
composer specs        # refresh the specification snapshot
```

### Specification drift

Enhance publishes changes to its API without notice. A scheduled workflow
([`spec-drift.yml`](.github/workflows/spec-drift.yml), Mondays and on manual
dispatch, never on pushes) downloads the published specification and fails
when it differs from the snapshot.

GitHub disables scheduled workflows after 60 days without activity in the
repository. The Actions tab then shows the workflow as disabled, and it can be
enabled again there.

To follow a change, run `composer specs`, review the diff of the snapshot and
run `composer test`. `tests/Unit/SpecTest.php` reports where the client no
longer matches the snapshot:

- an operation without a method, or a method whose request differs in HTTP
  method, path, query keys, body or content type;
- a method whose return type does not fit the response;
- a schema without a DTO or enum, a property with a different name or type,
  an array of the wrong items, or an enum with different cases.

Update the client and the docs until it passes, then commit the snapshot with
the change. The test reads the client's code, not its behavior, so new
methods still need a request test of their own.

## License

MIT
