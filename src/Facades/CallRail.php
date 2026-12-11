<?php

namespace HardikSolanki\CallRail\Facades;

use Illuminate\Support\Facades\Facade;
use Illuminate\Support\LazyCollection;

/**
 * @method static LazyCollection calls(array $query = [])
 * @method static array call(string $id, array $query = [])
 * @method static LazyCollection companies(array $query = [])
 * @method static array company(string $id, array $query = [])
 * @method static LazyCollection trackers(array $query = [])
 * @method static array tracker(string $id, array $query = [])
 * @method static LazyCollection tags(array $query = [])
 * @method static array get(string $path, array $query = [])
 * @method static LazyCollection list(string $path, array $query = [])
 *
 * @see \HardikSolanki\CallRail\CallRail
 */
class CallRail extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \HardikSolanki\CallRail\CallRail::class;
    }
}
