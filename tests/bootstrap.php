<?php

// Composer autoloader.
require __DIR__ . '/../vendor/autoload.php';

// Yii2 ships its `Yii` helper class in a file that is required explicitly
// (it is not registered in Composer's PSR-4 map). The framework's BaseObject
// constructor calls Yii::configure(), so it must be loaded for any component.
require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';
