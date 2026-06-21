<?php

namespace aftership\yii2\tracking;

use Tracking\Client;
use Tracking\Config;
use Tracking\API\Courier;
use Tracking\API\CourierConnection;
use Tracking\API\EstimatedDeliveryDate;
use Tracking\API\Tracking;
use Tracking\Exception\AfterShipError;
use Yii;
use yii\base\Component;
use yii\base\InvalidConfigException;

/**
 * AfterShip Tracking connection component for Yii2.
 *
 * Wraps the official `aftership/tracking-sdk` client (\Tracking\Client) so it
 * can be registered as a Yii2 application component, configured through the
 * standard application config, and resolved lazily on first use.
 *
 * Configuration (config/web.php or config/console.php):
 *
 * ```php
 * 'components' => [
 *     'aftership' => [
 *         'class' => \aftership\yii2\tracking\Connection::class,
 *         'apiKey' => 'YOUR_API_KEY',
 *         // optional:
 *         // 'authenticationType' => \Tracking\Config::AUTHENTICATION_TYPE_AES,
 *         // 'apiSecret' => 'YOUR_API_SECRET',
 *         // 'domain' => 'https://api.aftership.com',
 *         // 'maxRetry' => 2,
 *         // 'timeout' => 30000,
 *         // 'proxy' => 'user:pass@host:port',
 *     ],
 * ],
 * ```
 *
 * Usage:
 *
 * ```php
 * $payload = new \Tracking\Model\CreateTrackingRequest();
 * $payload->tracking_number = '1234567890';
 * $resp = Yii::$app->aftership->tracking->createTracking($payload);
 * ```
 *
 * @property-read Client $client
 * @property-read Tracking $tracking
 * @property-read Courier $courier
 * @property-read CourierConnection $courierConnection
 * @property-read EstimatedDeliveryDate $estimatedDeliveryDate
 */
class Connection extends Component
{
    /**
     * @var string AfterShip API key. Required.
     */
    public ?string $apiKey = null;

    /**
     * @var string Authentication method. One of the Config::AUTHENTICATION_TYPE_* constants
     * (API_KEY, AES, RSA). Defaults to API_KEY.
     */
    public string $authenticationType = Config::AUTHENTICATION_TYPE_API_KEY;

    /**
     * @var string|null API secret. Required when authenticationType is AES or RSA.
     */
    public ?string $apiSecret = null;

    /**
     * @var string|null Custom API domain, e.g. https://api.aftership.com.
     */
    public ?string $domain = null;

    /**
     * @var int|null Max request retry attempts (0-10).
     */
    public ?int $maxRetry = null;

    /**
     * @var int|null Request timeout in milliseconds (0-30000).
     */
    public ?int $timeout = null;

    /**
     * @var string|null Custom User-Agent. Defaults to a Yii2-aware string when not set.
     */
    public ?string $userAgent = null;

    /**
     * @var string|null Proxy server in {username}:{password}@{hostname}:{port} format.
     */
    public ?string $proxy = null;

    /**
     * @var Client|null The underlying SDK client, built lazily.
     */
    private ?Client $_client = null;

    /**
     * {@inheritdoc}
     * @throws InvalidConfigException
     */
    public function init(): void
    {
        parent::init();

        if (empty($this->apiKey)) {
            throw new InvalidConfigException(
                'The "apiKey" property must be set for ' . static::class . '.'
            );
        }
    }

    /**
     * Returns the underlying AfterShip SDK client, instantiating it on first call.
     *
     * @return Client
     * @throws InvalidConfigException if the SDK rejects the configuration.
     */
    public function getClient(): Client
    {
        if ($this->_client === null) {
            try {
                $this->_client = new Client($this->buildSdkConfig());
            } catch (AfterShipError $e) {
                throw new InvalidConfigException(
                    'Failed to initialise AfterShip Tracking SDK: ' . $e->getMessage(),
                    0,
                    $e
                );
            }
        }

        return $this->_client;
    }

    /**
     * @return Tracking The tracking endpoint group.
     * @throws InvalidConfigException
     */
    public function getTracking(): Tracking
    {
        return $this->getClient()->tracking;
    }

    /**
     * @return Courier The courier endpoint group.
     * @throws InvalidConfigException
     */
    public function getCourier(): Courier
    {
        return $this->getClient()->courier;
    }

    /**
     * @return CourierConnection The courier-connection endpoint group.
     * @throws InvalidConfigException
     */
    public function getCourierConnection(): CourierConnection
    {
        return $this->getClient()->courier_connection;
    }

    /**
     * @return EstimatedDeliveryDate The estimated-delivery-date endpoint group.
     * @throws InvalidConfigException
     */
    public function getEstimatedDeliveryDate(): EstimatedDeliveryDate
    {
        return $this->getClient()->estimated_delivery_date;
    }

    /**
     * Builds the associative config array consumed by \Tracking\Config,
     * omitting any options left unset so SDK defaults / env vars still apply.
     *
     * @return array
     */
    protected function buildSdkConfig(): array
    {
        $config = [
            'apiKey' => $this->apiKey,
            'authenticationType' => $this->authenticationType,
            'userAgent' => $this->userAgent ?? $this->defaultUserAgent(),
        ];

        foreach (['apiSecret', 'domain', 'maxRetry', 'timeout', 'proxy'] as $key) {
            if ($this->$key !== null) {
                $config[$key] = $this->$key;
            }
        }

        return $config;
    }

    /**
     * @return string A default User-Agent identifying the Yii2 integration.
     */
    protected function defaultUserAgent(): string
    {
        $yiiVersion = class_exists(Yii::class) ? Yii::getVersion() : 'unknown';

        return sprintf('aftership-yii2-tracking; yii2/%s; php/%s', $yiiVersion, PHP_VERSION);
    }
}
