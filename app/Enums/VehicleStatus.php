<?php

namespace App\Enums;

enum VehicleStatus: string
{
    case IN_STOCK = 'in_stock';
    case RESERVED = 'reserved';
    case ALLOCATED = 'allocated';
    case PDI_PENDING = 'pdi_pending';
    case READY_FOR_DELIVERY = 'ready_for_delivery';
    case DELIVERED = 'delivered';
    case IN_SERVICE = 'in_service';
    case QUARANTINED = 'quarantined';
    case RETURNED_TO_SUPPLIER = 'returned_to_supplier';
}
