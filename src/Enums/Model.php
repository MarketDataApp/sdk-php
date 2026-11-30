<?php

namespace MarketDataApp\Enums;

/**
 * Enum Model
 *
 * Represents the pricing model of `iv` and the greeks on a historical options request.
 *
 * @link https://www.marketdata.app/docs/api/options/chain
 * @link https://www.marketdata.app/docs/api/options/quotes
 */
enum Model: string
{

    /**
     * Black-Scholes-Merton for every contract.
     */
    case BSM = 'bsm';

    /**
     * Bjerksund-Stensland for American-style contracts; European-style contracts use Black-Scholes-Merton.
     */
    case BJS = 'bjs';

    /**
     * Cox-Ross-Rubinstein (a binomial tree) for American-style contracts; European-style contracts use
     * Black-Scholes-Merton.
     */
    case CRR = 'crr';

    /**
     * Barone-Adesi-Whaley for American-style contracts; European-style contracts use Black-Scholes-Merton.
     */
    case BAW = 'baw';

    /**
     * The default models, the same as no model: Bjerksund-Stensland for American-style contracts and
     * Black-Scholes-Merton for European-style contracts.
     */
    case DEFAULT = 'default';
}
