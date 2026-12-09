<?php

namespace App\Domain\Services;
use App\Helpers\Core\Result as Result;
use Frostybee\Valicomb\Validator;

class VisitService
{


    function calculateVisit(array $info) : Result
    {
        $visitors = $info['visitors'];
        $ticketPrice = $info['ticketPrice'];
        $discount= $info['discount'];
        $donation= $info['donation'];
        $currency = $info['currency'];

        $discountedTicket = ($ticketPrice / 100) * $discount;
        $total = round(($visitors * ($ticketPrice - $discountedTicket) + $donation), 2);

        if ($currency == "USD"){
            $usdTotal = $total * 0.7;
            $total = round($usdTotal, 2);
        }

        return Result::success("Your visit's total is: ", $total);
    }
}
