<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserAvatarItem;
use App\Models\UserAvatarLoadout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AvatarController extends Controller
{
    protected function requirePatient(Request $request): User
    {
        $user = $request->user();
        abort_if(! $user || $user->role === 'admin', 403, 'Avatar customization is available for patients only.');

        return $user;
    }

    protected function pointsColumn(): string
    {
        return (string) config('gamification.points_column', 'wellness_points');
    }

    protected function catalog(): array
    {
        return config('gamification.avatar_items', []);
    }

    protected function findCatalogItem(string $slug): ?array
    {
        return collect($this->catalog())->firstWhere('slug', $slug);
    }

    /**
     * GET /avatar — Avatar Studio (Live Preview + Your Wardrobe)
     */
    public function studio(Request $request): View
    {
        $user = $this->requirePatient($request);
        $loadout = UserAvatarLoadout::ensureForUser($user);
        $ownedSlugs = UserAvatarItem::where('user_id', $user->id)->pluck('item_slug')->all();

        $selectedSlot = (string) $request->query('slot', 'all');
        $slots = config('gamification.avatar_slots', []);
        if ($selectedSlot !== 'all' && ! array_key_exists($selectedSlot, $slots)) {
            $selectedSlot = 'all';
        }

        $catalog = collect($this->catalog());
        $wardrobeItems = $catalog
            ->filter(fn ($item) => in_array($item['slug'], $ownedSlugs, true))
            ->when($selectedSlot !== 'all', fn ($c) => $c->where('slot', $selectedSlot))
            ->values();

        $pointsCol = $this->pointsColumn();
        $layers = $loadout->toLayers();

        $equippedOutfit = $catalog->firstWhere('slug', $layers['outfit']);
        $equippedAccessories = collect(['headwear', 'eyewear', 'back'])
            ->map(fn ($slot) => $layers[$slot] ? $catalog->firstWhere('slug', $layers[$slot]) : null)
            ->filter()
            ->values();

        return view('avatar.studio', [
            'user' => $user,
            'points' => (int) ($user->{$pointsCol} ?? 0),
            'loadout' => $loadout,
            'layers' => $layers,
            'slots' => $slots,
            'selectedSlot' => $selectedSlot,
            'wardrobeItems' => $wardrobeItems,
            'equippedOutfit' => $equippedOutfit,
            'equippedAccessories' => $equippedAccessories,
            'ownedCount' => count($ownedSlugs),
            'totalCount' => $catalog->count(),
        ]);
    }

    /**
     * GET /avatar/shop — Avatar Shop (All 12 outfits & accessories)
     */
    public function shop(Request $request): View
    {
        $user = $this->requirePatient($request);
        $loadout = UserAvatarLoadout::ensureForUser($user);
        $ownedSlugs = UserAvatarItem::where('user_id', $user->id)->pluck('item_slug')->all();

        $selectedSlot = (string) $request->query('slot', 'all');
        $slots = config('gamification.avatar_slots', []);
        if ($selectedSlot !== 'all' && ! array_key_exists($selectedSlot, $slots)) {
            $selectedSlot = 'all';
        }

        $items = collect($this->catalog())
            ->when($selectedSlot !== 'all', fn ($c) => $c->where('slot', $selectedSlot))
            ->values();

        $pointsCol = $this->pointsColumn();

        return view('avatar.shop', [
            'user' => $user,
            'points' => (int) ($user->{$pointsCol} ?? 0),
            'loadout' => $loadout,
            'layers' => $loadout->toLayers(),
            'slots' => $slots,
            'selectedSlot' => $selectedSlot,
            'items' => $items,
            'ownedSlugs' => $ownedSlugs,
        ]);
    }

    /**
     * GET /avatar/shop/{slug}/confirm — Confirm redemption screen
     */
    public function confirm(Request $request, string $slug): View|RedirectResponse
    {
        $user = $this->requirePatient($request);
        $loadout = UserAvatarLoadout::ensureForUser($user);
        $item = $this->findCatalogItem($slug);

        abort_if(! $item, 404);

        $alreadyOwned = UserAvatarItem::where('user_id', $user->id)
            ->where('item_slug', $slug)
            ->exists();

        if ($alreadyOwned) {
            return redirect()->route('avatar.studio')
                ->with('info', $item['name'] . ' is already in your wardrobe.');
        }

        $pointsCol = $this->pointsColumn();
        $balance = (int) ($user->{$pointsCol} ?? 0);

        return view('avatar.confirm', [
            'item' => $item,
            'balance' => $balance,
            'afterBalance' => $balance - (int) $item['price'],
            'canAfford' => $balance >= (int) $item['price'],
            'layers' => $loadout->toLayers(),
        ]);
    }

    /**
     * POST /avatar/shop/{slug}/redeem — Atomic DB redemption
     */
    public function redeem(Request $request, string $slug): RedirectResponse
    {
        $user = $this->requirePatient($request);
        $item = $this->findCatalogItem($slug);
        abort_if(! $item, 404);

        $pointsCol = $this->pointsColumn();
        $price = (int) $item['price'];

        $result = DB::transaction(function () use ($user, $item, $slug, $pointsCol, $price) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            $exists = UserAvatarItem::where('user_id', $lockedUser->id)
                ->where('item_slug', $slug)
                ->exists();

            if ($exists) {
                return ['status' => 'owned'];
            }

            $currentPoints = (int) ($lockedUser->{$pointsCol} ?? 0);
            if ($currentPoints < $price) {
                return ['status' => 'insufficient', 'missing' => $price - $currentPoints];
            }

            $lockedUser->{$pointsCol} = $currentPoints - $price;
            $lockedUser->save();

            UserAvatarItem::create([
                'user_id' => $lockedUser->id,
                'item_slug' => $slug,
                'points_spent' => $price,
                'unlocked_at' => now(),
            ]);

            return [
                'status' => 'unlocked',
                'spent' => $price,
                'remaining' => (int) $lockedUser->{$pointsCol},
            ];
        });

        if ($result['status'] === 'owned') {
            return redirect()->route('avatar.studio')
                ->with('info', $item['name'] . ' is already unlocked.');
        }

        if ($result['status'] === 'insufficient') {
            return redirect()->route('avatar.shop')
                ->with('error', 'You need ' . $result['missing'] . ' more points to unlock ' . $item['name'] . '.');
        }

        return redirect()->route('avatar.unlocked', ['slug' => $slug])
            ->with('unlocked_spent', $result['spent'])
            ->with('unlocked_remaining', $result['remaining']);
    }

    /**
     * GET /avatar/shop/{slug}/unlocked — Item unlocked confirmation screen
     */
    public function unlocked(Request $request, string $slug): View|RedirectResponse
    {
        $user = $this->requirePatient($request);
        $loadout = UserAvatarLoadout::ensureForUser($user);
        $item = $this->findCatalogItem($slug);
        abort_if(! $item, 404);

        $owned = UserAvatarItem::where('user_id', $user->id)
            ->where('item_slug', $slug)
            ->first();

        if (! $owned) {
            return redirect()->route('avatar.shop');
        }

        $pointsCol = $this->pointsColumn();

        return view('avatar.unlocked', [
            'item' => $item,
            'pointsSpent' => (int) session('unlocked_spent', $owned->points_spent),
            'remainingBalance' => (int) session('unlocked_remaining', $user->{$pointsCol} ?? 0),
            'layers' => $loadout->toLayers(),
        ]);
    }

    /**
     * POST /avatar/equip — Equip any owned item into its slot
     */
    public function equip(Request $request): RedirectResponse
    {
        $user = $this->requirePatient($request);
        $validated = $request->validate([
            'slug' => ['required', 'string', 'max:64'],
        ]);

        $item = $this->findCatalogItem($validated['slug']);
        abort_if(! $item, 404);

        $isOwned = UserAvatarItem::where('user_id', $user->id)
            ->where('item_slug', $item['slug'])
            ->exists();

        if (! $isOwned) {
            return back()->with('error', 'Unlock this item in the Avatar Shop before equipping it.');
        }

        $loadout = UserAvatarLoadout::ensureForUser($user);
        $column = UserAvatarLoadout::columnForSlot($item['slot']);
        abort_if(! $column, 422);

        $loadout->{$column} = $item['slug'];
        $loadout->save();

        return redirect()->route('avatar.studio', ['slot' => $request->input('return_slot', 'all')])
            ->with('success', $item['name'] . ' equipped!');
    }

    /**
     * POST /avatar/unequip — Remove headwear, eyewear, or back item (outfits always keep 1 active)
     */
    public function unequip(Request $request): RedirectResponse
    {
        $user = $this->requirePatient($request);
        $validated = $request->validate([
            'slot' => ['required', 'string', 'in:headwear,eyewear,back'],
        ]);

        $loadout = UserAvatarLoadout::ensureForUser($user);
        $column = UserAvatarLoadout::columnForSlot($validated['slot']);
        $loadout->{$column} = null;
        $loadout->save();

        return back()->with('success', 'Accessory removed.');
    }
}
