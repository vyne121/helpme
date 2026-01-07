<?php

namespace App\GraphQL\Types\Location;

use App\Models\Location;
use GraphQL\Type\Definition\ResolveInfo;
use Nuwave\Lighthouse\Support\Contracts\GraphQLContext;

class CurrentTemp
{
    /**
     * @param  \App\Models\Location  $root  Az aktuális Location modell példány
     * @param  array  $args  A query argumentumai (itt most üres)
     * @param  GraphQLContext  $context
     * @param  ResolveInfo  $resolveInfo
     */
    public function __invoke($root, array $args, GraphQLContext $context, ResolveInfo $resolveInfo)
    {
        // 1. Lekérjük a kapcsolódó weather rekordokat
        // 2. Sorba rendezzük logged_at szerint csökkenőbe (legfrissebb elől)
        // 3. Vesszük az elsőt (first)
        $latestWeather = $root->weather()
            ->orderBy('logged_at', 'desc')
            ->first();

        // Ha van adat, visszaadjuk a temp-et, ha nincs (null), akkor null-t
        return $latestWeather ? $latestWeather->temp : null;

        // Modern PHP (8.0+) rövidítés:
        // return $root->weather()->orderByDesc('logged_at')->first()?->temp;
    }
}

/*Működés magyarázata

Amikor a kliens lekéri a locations listát, a Lighthouse minden egyes megtalált Location elemnél meghívja ezt a __invoke metódust a currentTemp mező kiszámításához.
A $root változó tartalmazza az éppen feldolgozás alatt álló Location objektumot
Az Eloquent reláció ($root->weather()) segítségével adatbázis lekérdezést futtatunk, amely megkeresi a legfrissebb mérést és visszaadja a hőmérsékletet.
Megjegyzés:
Nagy adatmennyiségnél ez N+1 problémát okozhat (minden locationre külön SQL fut),
 de vizsgafeladatnál/kis projektnél ez a standard, elvárt megoldás a lighthouse:field használatával. */