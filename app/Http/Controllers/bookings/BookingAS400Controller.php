<?php

namespace App\Http\Controllers\bookings;

use App\Http\Controllers\Controller;
use App\Models\bookings\BookingAS400;
use Illuminate\Http\Request;

class BookingAS400Controller extends Controller
{
    protected $bookings;

    public function __construct(BookingAS400 $bookingsAS400)
    {
        $this->bookings = $bookingsAS400;
    }

    public function getBookPendingXMLByBuildingIdsFromAS400(string $idsBuildings)
    {
        $response = $this->bookings->fetchBookPendingXMLByBuildingIdsFromAS400($idsBuildings);

        if (empty($response)) {
            return response()->json(['message' => 'No se encontraron resultados'], 404);
        }

        return response()->json($response);
    }
}
