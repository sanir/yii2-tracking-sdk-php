# yii2-aftership-tracking

A thin **Yii2 integration** for the official [AfterShip Tracking SDK for PHP](https://github.com/AfterShip/tracking-sdk-php) (`aftership/tracking-sdk`).

The upstream SDK is framework-agnostic and already runs on any PHP ≥ 8.1 project — including Yii2. This package adds the missing piece: it registers the SDK client as a **Yii2 application component** so you can configure it through your app config, let Yii lazy-load it, and reach it anywhere via `Yii::$app->aftership`.

## Why this wrapper?

Without it, you'd `new \Tracking\Client([...])` by hand wherever you need it and pass the API key around. With it:

- Config lives in `config/web.php` / `config/console.php` like every other component.
- The client is built **once, lazily**, on first use.
- Endpoint groups are exposed as Yii component properties (`->tracking`, `->courier`, `->courierConnection`, `->estimatedDeliveryDate`).
- SDK config errors surface as Yii `InvalidConfigException`.

## Requirements

- PHP ≥ 8.1
- Yii2 `~2.0.40`
- `aftership/tracking-sdk` `^15.0` (pulled in automatically)

## Installation

```bash
composer require aftership/yii2-tracking
```

> Yii2 pulls bower assets through [asset-packagist](https://asset-packagist.org). If your project doesn't already use the `fxp/composer-asset-plugin` or the asset-packagist repository, add this to your app's `composer.json`:
> ```json
> "repositories": [
>     { "type": "composer", "url": "https://asset-packagist.org" }
> ]
> ```

## Configuration

Add the component to your application config (e.g. `config/web.php`). Keep the API key out of source control — read it from an env var or `params-local.php`.

```php
'components' => [
    'aftership' => [
        'class' => \aftership\yii2\tracking\Connection::class,
        'apiKey' => getenv('AFTERSHIP_API_KEY') ?: 'YOUR_API_KEY',

        // Optional — only for AES / RSA auth:
        // 'authenticationType' => \Tracking\Config::AUTHENTICATION_TYPE_AES,
        // 'apiSecret' => getenv('AFTERSHIP_API_SECRET') ?: null,

        // Optional tuning (SDK defaults apply when omitted):
        // 'domain'   => 'https://api.aftership.com',
        // 'maxRetry' => 2,        // 0–10
        // 'timeout'  => 30000,    // ms, 0–30000
        // 'proxy'    => 'user:pass@host:8080',
    ],
],
```

| Property | Required | Default | Notes |
|----------|----------|---------|-------|
| `apiKey` | ✅ | — | AfterShip API key |
| `authenticationType` | — | `API_KEY` | `API_KEY`, `AES`, or `RSA` |
| `apiSecret` | for AES/RSA | — | required when type is AES/RSA |
| `domain` | — | `https://api.aftership.com` | custom endpoint |
| `maxRetry` | — | `2` | 0–10 |
| `timeout` | — | `30000` | milliseconds, 0–30000 |
| `userAgent` | — | Yii2-aware string | custom User-Agent |
| `proxy` | — | — | `{user}:{pass}@{host}:{port}` |

## Usage

```php
use Tracking\Model\CreateTrackingRequest;
use Tracking\Model\GetTrackingByIdQuery;
use Tracking\Exception\AfterShipError;

// Create a tracking
$payload = new CreateTrackingRequest();
$payload->tracking_number = '1234567890';

try {
    $resp = Yii::$app->aftership->tracking->createTracking($payload);
} catch (AfterShipError $e) {
    Yii::error([
        'errorCode'  => $e->getErrorCode(),
        'statusCode' => $e->getStatusCode(),
        'message'    => $e->getMessage(),
    ], 'aftership');
    throw $e;
}

// Fetch a tracking by id
$resp = Yii::$app->aftership->tracking->getTrackingById('TRACKING_ID', new GetTrackingByIdQuery());
```

### Endpoint groups

| Component property | Underlying SDK group |
|--------------------|----------------------|
| `Yii::$app->aftership->tracking` | `\Tracking\API\Tracking` |
| `Yii::$app->aftership->courier` | `\Tracking\API\Courier` |
| `Yii::$app->aftership->courierConnection` | `\Tracking\API\CourierConnection` |
| `Yii::$app->aftership->estimatedDeliveryDate` | `\Tracking\API\EstimatedDeliveryDate` |

Need the raw SDK client? `Yii::$app->aftership->client` returns the `\Tracking\Client` instance.

See [`examples/`](examples) for a ready-to-adapt controller and config snippet.

## Multiple instances / DI

Because it's a standard `yii\base\Component`, you can register more than one connection (e.g. different keys per store) and resolve them by id, or wire it into the DI container:

```php
'components' => [
    'aftershipStoreA' => ['class' => \aftership\yii2\tracking\Connection::class, 'apiKey' => '...'],
    'aftershipStoreB' => ['class' => \aftership\yii2\tracking\Connection::class, 'apiKey' => '...'],
],
```

## Testing

```bash
composer install
vendor/bin/phpunit
```

## License

MIT
