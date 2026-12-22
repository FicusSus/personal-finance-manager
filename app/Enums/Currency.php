<?php

namespace App\Enums;

/**
 * Supported display currencies. All of them have two decimal places, which is
 * what lets every amount be stored as an integer number of cents.
 */
enum Currency: string
{
    case USD = 'USD';
    case EUR = 'EUR';
    case GBP = 'GBP';
    case PLN = 'PLN';
    case UAH = 'UAH';
    case CZK = 'CZK';
    case CHF = 'CHF';
    case SEK = 'SEK';
    case CAD = 'CAD';
    case AUD = 'AUD';
}
