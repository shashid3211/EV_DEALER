<?php

namespace App\Enums;

enum LeadStatus: string
{
    case NEW = 'new';
    case CONTACTED = 'contacted';
    case TEST_RIDE = 'test_ride';
    case QUOTED = 'quoted';
    case BOOKED = 'booked';
    case WON = 'won';
    case LOST = 'lost';
}
