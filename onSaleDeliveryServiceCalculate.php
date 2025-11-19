<?php

use Bitrix\Main\EventResult;
use Bitrix\Sale\Delivery;
use Bitrix\Highloadblock\HighloadBlockTable;
use Bitrix\Main\EventManager;

/**
 * Фиксация стоимости доставки через HL
 */
EventManager::getInstance()->addEventHandler(
    'sale',
    'onSaleDeliveryServiceCalculate',
    'fixDeliveryPrice'
);

function fixDeliveryPrice(\Bitrix\Main\Event $event)
{
    /** @var Delivery\CalculationResult $baseResult */
    $baseResult = $event->getParameter('RESULT');
    $shipment   = $event->getParameter('SHIPMENT');

    if (!$shipment) {
        return;
    }

    $delivery   = $shipment->getDelivery();
    $deliveryId = $delivery->getId();

    // HL с привязкой ID службы → фиксированная цена
    $HL_ID = 5; // заменить на свой HL

    $hlblock = HighloadBlockTable::getById($HL_ID)->fetch();
    $entity  = HighloadBlockTable::compileEntity($hlblock);
    $class   = $entity->getDataClass();

    $row = $class::getList([
        'filter' => ['UF_DELIVERY_ID' => $deliveryId],
        'limit'  => 1,
    ])->fetch();

    if (!$row) {
        return;
    }

    $newPrice = floatval($row['UF_FIX_PRICE']);
    $baseResult->setDeliveryPrice($newPrice);

    $event->addResult(
        new EventResult(
            EventResult::SUCCESS,
            ['RESULT' => $baseResult]
        )
    );
}
