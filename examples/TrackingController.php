<?php

namespace app\controllers;

use Tracking\Exception\AfterShipError;
use Tracking\Model\CreateTrackingRequest;
use Tracking\Model\GetTrackingByIdQuery;
use Yii;
use yii\rest\Controller;
use yii\web\ServerErrorHttpException;

/**
 * Example Yii2 controller showing how to consume the AfterShip Tracking
 * connection component registered as `Yii::$app->aftership`.
 */
class TrackingController extends Controller
{
    /**
     * POST /tracking — create a tracking.
     */
    public function actionCreate(string $trackingNumber, ?string $slug = null): array
    {
        $payload = new CreateTrackingRequest();
        $payload->tracking_number = $trackingNumber;
        if ($slug !== null) {
            $payload->slug = $slug;
        }

        try {
            $response = Yii::$app->aftership->tracking->createTracking($payload);
        } catch (AfterShipError $e) {
            Yii::error([
                'errorCode' => $e->getErrorCode(),
                'statusCode' => $e->getStatusCode(),
                'message' => $e->getMessage(),
            ], 'aftership');

            throw new ServerErrorHttpException('Could not create tracking.', 0, $e);
        }

        return (array) $response;
    }

    /**
     * GET /tracking/<id> — fetch a tracking by id.
     */
    public function actionView(string $id): array
    {
        $query = new GetTrackingByIdQuery();

        try {
            $response = Yii::$app->aftership->tracking->getTrackingById($id, $query);
        } catch (AfterShipError $e) {
            throw new ServerErrorHttpException('Could not fetch tracking.', 0, $e);
        }

        return (array) $response;
    }
}
