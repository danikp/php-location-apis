<?php

declare(strict_types=1);

namespace Danikp\LocationApis\Contract;

use Danikp\LocationApis\DTO\Geocoding\AutocompleteOptions;
use Danikp\LocationApis\DTO\Geocoding\AutocompleteResult;
use Danikp\LocationApis\DTO\Geocoding\GeocodeOptions;
use Danikp\LocationApis\DTO\Geocoding\GeocodeResult;
use Danikp\LocationApis\DTO\Geocoding\ReverseGeocodeOptions;
use Danikp\LocationApis\DTO\Geocoding\ReverseGeocodeResult;

interface GeocodingConnectorInterface
{
    public function geocode(GeocodeOptions $options): GeocodeResult;

    public function reverseGeocode(ReverseGeocodeOptions $options): ReverseGeocodeResult;

    public function autocomplete(AutocompleteOptions $options): AutocompleteResult;
}
