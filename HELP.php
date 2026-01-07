<?php

namespace App\Http\Controllers;

use App\Http\Resources\ItemResource;
use App\Http\Resources\UserResource;
use App\Models\Item;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ApiController extends Controller
{
    // ==========================================
    // 1. ÖSSZES PÉLDÁNY LEKÉRDEZÉSE
    // ==========================================

    /**
     * Route: GET /api/items
     * Visszaadja az összes Item-et.
     */
    public function indexItems()
    {
        // Használhatunk all()-t, vagy paginate()-et nagy adatmennyiségnél
        $items = Item::all();

        // Opcionális: Resource gyűjteménybe csomagolás
        return ItemResource::collection($items);
    }

    /**
     * Route: GET /api/users
     * Visszaadja az összes User-t.
     */
    public function indexUsers()
    {
        return User::all(); // Nyers JSON válasz Resource nélkül
    }

    // ==========================================
    // 2. EGY PÉLDÁNY ID ALAPJÁN (RESOURCE-AL)
    // ==========================================

    /**
     * Route: GET /api/items/{id}
     * Resource osztályt használ a formázáshoz (pl. elrejti a created_at-et, vagy átnevez mezőket).
     */
    public function showItem($id)
    {
        // findOrFail: ha nincs találat, automatikusan 404-et dob
        $item = Item::findOrFail($id);

        return new ItemResource($item);
    }

    // ==========================================
    // 3. EGY PÉLDÁNY ID ALAPJÁN (RESOURCE NÉLKÜL)
    // ==========================================

    /**
     * Route: GET /api/items/{id}/raw
     * Nyers adatbázis objektumot ad vissza.
     */
    public function showItemRaw($id)
    {
        return Item::findOrFail($id);
    }

    // ==========================================
    // 4. POST - LÉTREHOZÁS
    // ==========================================

    /**
     * Route: POST /api/items
     */
    public function storeItem(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string',
            'category' => 'required|string',
            ]);

        $item = Item::create($validated);

        return response()->json($item, 201);
    }

    /**
     * Route: POST /api/users
     * Specifikáció: is_admin választható, de a válaszban benne kell lennie.
     */
    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'email' => 'required|email|unique:users',
            'password' => 'required|min:6',
            'is_admin' => 'boolean', // Opcionális, de ha jön, boolean-nak kell lennie
        ]);

        // Alapértelmezett érték beállítása, ha nincs a kérésben
        $userData = array_merge($validated, ['password' => Hash::make($request->password), 'is_admin' => $request->get('is_admin', false), // False, ha nincs megadva
        ]);

        $user = User::create($userData);

        // Explicit módon visszaadjuk, Resource-al vagy anélkül
        return response()->json(['message' => 'User created successfully', 'data' => $user // Itt biztosan benne lesz az is_admin
        ], 201);
    }

    // ==========================================
    // 5. UPDATE - MÓDOSÍTÁS
    // ==========================================

    /**
     * Route: PUT/PATCH /api/items/{id}
     */
    public function updateItem(Request $request, $id)
    {
        $item = Item::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|string',
            'type' => 'sometimes|string',
            'category' => 'sometimes|string',
            ]);

        $item->update($validated);

        return response()->json($item);
    }

    // ==========================================
    // 6. DELETE - TÖRLÉS
    // ==========================================

    /**
     * Route: DELETE /api/users/{id}
     */
    public function destroyUser($id)
    {
        $user = User::findOrFail($id);
        $user->delete();

        return response()->json(['message' => 'User deleted'], 204); // 204: No Content
    }

    // ==========================================
    // 7. N-N KAPCSOLAT LEKÉRDEZÉSE
    // ==========================================

    /**
     * Route: GET /api/users/{id}/items
     * Lekéri egy felhasználóhoz rendelt Item-eket (pl. kedvencek).
     */
    public function getUserItems($id)
    {
        $user = User::with('items')->findOrFail($id);

        // Visszaadhatjuk a relációt Resource collection-ként is
        return ItemResource::collection($user->items);
    }

    // ==========================================
    // 8. BULK INSERT (TÖMEGES BESZÚRÁS)
    // ==========================================

    /**
     * Route: POST /api/items/bulk
     * Elvárás: JSON array érkezzen a body-ban.
     * Pl: [{ "name": "A", ... }, { "name": "B", ... }]
     */
    public function bulkStoreItems(Request $request)
    {
        // Validálás: array-t várunk, és minden elemnek meg kell felelnie a szabályoknak
        $request->validate([
            '*.name' => 'required|string',
            '*.type' => 'required|string',
            '*.category' => 'required|string',]);

        $data = $request->all(); // Vagy $request->json()->all()

        // Az insert gyorsabb, de nem futtatja le a Model eseményeket (created, saving)
        // és manuálisan kell kezelni a timestamp-eket (created_at, updated_at)
        $timestamp = now();

        $insertData = array_map(function ($item) use ($timestamp) {
            return array_merge($item, ['created_at' => $timestamp, 'updated_at' => $timestamp,]);
        }, $data);

        Item::insert($insertData);

        return response()->json(['message' => count($data) . ' items inserted successfully'], 201);
    }
}