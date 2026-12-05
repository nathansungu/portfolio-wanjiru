<?php

namespace App\Enums;

enum AddToCartResult
{
    case Added;
    case AlreadyInCart;
    case AlreadyOwned;
    case Unavailable;
}
