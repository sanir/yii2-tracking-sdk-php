<?php

namespace aftership\yii2\tracking\tests;

use aftership\yii2\tracking\Connection;
use PHPUnit\Framework\TestCase;
use Tracking\API\Courier;
use Tracking\API\CourierConnection;
use Tracking\API\EstimatedDeliveryDate;
use Tracking\API\Tracking;
use Tracking\Client;
use Tracking\Config;
use yii\base\InvalidConfigException;

/**
 * @covers \aftership\yii2\tracking\Connection
 */
class ConnectionTest extends TestCase
{
    private function makeConnection(array $config = []): Connection
    {
        // Yii::createObject would also work inside a full app; here we
        // instantiate directly with init() since the component is self-contained.
        return new Connection(array_merge(['apiKey' => 'test-api-key'], $config));
    }

    public function testRequiresApiKey(): void
    {
        $this->expectException(InvalidConfigException::class);
        new Connection([]); // init() runs in the Component constructor
    }

    public function testBuildsSdkClientLazily(): void
    {
        $connection = $this->makeConnection();
        $this->assertInstanceOf(Client::class, $connection->getClient());
        // Same instance returned on subsequent calls.
        $this->assertSame($connection->getClient(), $connection->getClient());
    }

    public function testExposesEndpointGroups(): void
    {
        $connection = $this->makeConnection();

        $this->assertInstanceOf(Tracking::class, $connection->tracking);
        $this->assertInstanceOf(Courier::class, $connection->courier);
        $this->assertInstanceOf(CourierConnection::class, $connection->courierConnection);
        $this->assertInstanceOf(EstimatedDeliveryDate::class, $connection->estimatedDeliveryDate);
    }

    public function testRejectsAesWithoutSecret(): void
    {
        $this->expectException(InvalidConfigException::class);
        $connection = $this->makeConnection([
            'authenticationType' => Config::AUTHENTICATION_TYPE_AES,
        ]);
        // SDK validation runs when the client is built.
        $connection->getClient();
    }
}
