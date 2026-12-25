<?php

namespace App\Http\Controllers;

use App\Models\GamificationLog;
use App\Models\GiftRedemption;
use App\Models\User;
use App\Models\UserAvatarLoadout;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RewardsController extends Controller
{
    protected function requirePatient(Request $request): User
    {
        $user = $request->user();
        abort_if(! $user || $user->role === 'admin', 403, 'Wellness Rewards is available for patients only.');

        return $user;
    }

    protected function pointsColumn(): string
    {
        return (string) config('gamification.points_column', 'wellness_points');
    }

    protected function nowMyt(): Carbon
    {
        return Carbon::now(config('gamification.timezone', 'Asia/Kuala_Lumpur'));
    }

    protected function dayKey(?Carbon $now = null): string
    {
        return ($now ?? $this->nowMyt())->format('Y-m-d');
    }

    protected function weekKey(?Carbon $now = null): string
    {
        $c = $now ?? $this->nowMyt();

        return $c->isoWeekYear() . '-W' . str_pad((string) $c->isoWeek(), 2, '0', STR_PAD_LEFT);
    }

    protected function weekDates(Carbon $now): array
    {
        $start = $now->copy()->startOfWeek(Carbon::MONDAY);
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $days[] = $start->copy()->addDays($i)->format('Y-m-d');
        }

        return $days;
    }

    /**
     * GET /rewards — Wellness Rewards Hub (Missions, Games, Gifts)
     */
    public function index(Request $request): View
    {
        $user = $this->requirePatient($request);
        $loadout = UserAvatarLoadout::ensureForUser($user);
        $pointsCol = $this->pointsColumn();

        $tab = (string) $request->query('tab', 'missions');
        if (! in_array($tab, ['missions', 'games', 'gifts'], true)) {
            $tab = 'missions';
        }

        $missionPeriod = (string) $request->query('period', 'daily');
        if (! in_array($missionPeriod, ['daily', 'weekly'], true)) {
            $missionPeriod = 'daily';
        }

        $now = $this->nowMyt();
        $today = $this->dayKey($now);
        $week = $this->weekKey($now);
        $weekDays = $this->weekDates($now);

        $dailyCheckinDone = GamificationLog::where('user_id', $user->id)
            ->where('event_type', 'checkin')
            ->where('event_key', 'daily_checkin')
            ->where('period_key', $today)
            ->exists();

        $gamesPlayedToday = GamificationLog::where('user_id', $user->id)
            ->where('event_type', 'game')
            ->where('period_key', $today)
            ->pluck('event_key')
            ->all();

        $weeklyGameLogs = GamificationLog::where('user_id', $user->id)
            ->where('event_type', 'game')
            ->whereIn('period_key', $weekDays)
            ->get(['event_key', 'period_key']);

        $activeDaysThisWeek = $weeklyGameLogs->pluck('period_key')->unique()->count();
        $uniqueGamesThisWeek = $weeklyGameLogs->pluck('event_key')->unique()->count();

        $claimedMissionsToday = GamificationLog::where('user_id', $user->id)
            ->where('event_type', 'mission')
            ->where('period_key', $today)
            ->pluck('event_key')
            ->all();

        $claimedMissionsWeek = GamificationLog::where('user_id', $user->id)
            ->where('event_type', 'mission')
            ->where('period_key', $week)
            ->pluck('event_key')
            ->all();

        $missionsConfig = config('gamification.missions', []);
        $dailyMissions = [
            array_merge($missionsConfig['daily_checkin'], [
                'progress' => $dailyCheckinDone ? 1 : 0,
                'claimed' => $dailyCheckinDone,
                'action_type' => 'checkin',
            ]),
            array_merge($missionsConfig['daily_game'], [
                'progress' => min(1, count($gamesPlayedToday)),
                'claimed' => in_array('daily_game', $claimedMissionsToday, true),
                'can_claim' => count($gamesPlayedToday) >= 1 && ! in_array('daily_game', $claimedMissionsToday, true),
                'action_type' => 'mission_claim',
            ]),
        ];

        $weeklyMissions = [
            array_merge($missionsConfig['weekly_three_days'], [
                'progress' => min(3, $activeDaysThisWeek),
                'claimed' => in_array('weekly_three_days', $claimedMissionsWeek, true),
                'can_claim' => $activeDaysThisWeek >= 3 && ! in_array('weekly_three_days', $claimedMissionsWeek, true),
                'action_type' => 'mission_claim',
            ]),
            array_merge($missionsConfig['weekly_all_games'], [
                'progress' => min(3, $uniqueGamesThisWeek),
                'claimed' => in_array('weekly_all_games', $claimedMissionsWeek, true),
                'can_claim' => $uniqueGamesThisWeek >= 3 && ! in_array('weekly_all_games', $claimedMissionsWeek, true),
                'action_type' => 'mission_claim',
            ]),
        ];

        $gifts = collect(config('gamification.gifts', []))->values();
        $redemptions = GiftRedemption::where('user_id', $user->id)
            ->latest('redeemed_at')
            ->take(20)
            ->get();

        return view('rewards.index', [
            'tab' => $tab,
            'missionPeriod' => $missionPeriod,
            'points' => (int) ($user->{$pointsCol} ?? 0),
            'layers' => $loadout->toLayers(),
            'dailyMissions' => $dailyMissions,
            'weeklyMissions' => $weeklyMissions,
            'games' => collect(config('gamification.games', []))->values(),
            'gamesPlayedToday' => $gamesPlayedToday,
            'quizQuestions' => config('gamification.quiz_questions', []),
            'gifts' => $gifts,
            'redemptions' => $redemptions,
        ]);
    }

    /**
     * POST /rewards/checkin — Morning check-in mood modal
     */
    public function checkin(Request $request): RedirectResponse
    {
        $user = $this->requirePatient($request);
        $validated = $request->validate([
            'mood' => ['required', 'string', 'in:Energised,Low-energy,Ready to reset'],
        ]);

        $pointsCol = $this->pointsColumn();
        $reward = (int) config('gamification.missions.daily_checkin.points', 25);
        $today = $this->dayKey();

        $awarded = DB::transaction(function () use ($user, $pointsCol, $reward, $today, $validated) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            $exists = GamificationLog::where('user_id', $lockedUser->id)
                ->where('event_type', 'checkin')
                ->where('event_key', 'daily_checkin')
                ->where('period_key', $today)
                ->exists();

            if ($exists) {
                return false;
            }

            GamificationLog::create([
                'user_id' => $lockedUser->id,
                'event_type' => 'checkin',
                'event_key' => 'daily_checkin',
                'period_key' => $today,
                'points_awarded' => $reward,
                'meta' => ['mood' => $validated['mood']],
            ]);

            $lockedUser->{$pointsCol} = (int) ($lockedUser->{$pointsCol} ?? 0) + $reward;
            $lockedUser->save();

            return true;
        });

        if (! $awarded) {
            return redirect()->route('rewards.index', ['tab' => 'missions', 'period' => 'daily'])
                ->with('info', 'You already completed today\'s morning check-in.');
        }

        return redirect()->route('rewards.index', ['tab' => 'missions', 'period' => 'daily'])
            ->with('success', "Morning check-in saved ({$validated['mood']})! +{$reward} pts added.");
    }

    /**
     * POST /rewards/games/{slug}/complete — Awards daily points for completing a mini-game
     */
    public function completeGame(Request $request, string $slug): JsonResponse|RedirectResponse
    {
        $user = $this->requirePatient($request);
        $game = config("gamification.games.{$slug}");
        abort_if(! $game, 404);

        $pointsCol = $this->pointsColumn();
        $reward = (int) $game['points'];
        $today = $this->dayKey();

        $result = DB::transaction(function () use ($user, $slug, $pointsCol, $reward, $today) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            $exists = GamificationLog::where('user_id', $lockedUser->id)
                ->where('event_type', 'game')
                ->where('event_key', $slug)
                ->where('period_key', $today)
                ->exists();

            if ($exists) {
                return [
                    'awarded' => false,
                    'points_added' => 0,
                    'balance' => (int) ($lockedUser->{$pointsCol} ?? 0),
                ];
            }

            GamificationLog::create([
                'user_id' => $lockedUser->id,
                'event_type' => 'game',
                'event_key' => $slug,
                'period_key' => $today,
                'points_awarded' => $reward,
                'meta' => ['completed_at' => now()->toIso8601String()],
            ]);

            $lockedUser->{$pointsCol} = (int) ($lockedUser->{$pointsCol} ?? 0) + $reward;
            $lockedUser->save();

            return [
                'awarded' => true,
                'points_added' => $reward,
                'balance' => (int) $lockedUser->{$pointsCol},
            ];
        });

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'awarded' => $result['awarded'],
                'points_added' => $result['points_added'],
                'balance' => $result['balance'],
                'message' => $result['awarded']
                    ? "{$game['title']} completed! +{$result['points_added']} pts added."
                    : "{$game['title']} completed! You already claimed today's bonus for this game.",
            ]);
        }

        return redirect()->route('rewards.index', ['tab' => 'games'])
            ->with(
                $result['awarded'] ? 'success' : 'info',
                $result['awarded']
                    ? "{$game['title']} completed! +{$result['points_added']} pts added."
                    : "{$game['title']} completed! Today's bonus was already claimed."
            );
    }

    /**
     * POST /rewards/missions/{slug}/claim — Claim daily/weekly bonus mission once criteria are met
     */
    public function claimMission(Request $request, string $slug): RedirectResponse
    {
        $user = $this->requirePatient($request);
        $mission = config("gamification.missions.{$slug}");
        abort_if(! $mission || $slug === 'daily_checkin', 404);

        $now = $this->nowMyt();
        $today = $this->dayKey($now);
        $week = $this->weekKey($now);
        $weekDays = $this->weekDates($now);

        $periodKey = $mission['period'] === 'weekly' ? $week : $today;
        $pointsCol = $this->pointsColumn();
        $reward = (int) $mission['points'];

        // Verify eligibility
        $progress = match ($slug) {
            'daily_game' => GamificationLog::where('user_id', $user->id)
                ->where('event_type', 'game')
                ->where('period_key', $today)
                ->count(),
            'weekly_three_days' => GamificationLog::where('user_id', $user->id)
                ->where('event_type', 'game')
                ->whereIn('period_key', $weekDays)
                ->distinct('period_key')
                ->count('period_key'),
            'weekly_all_games' => GamificationLog::where('user_id', $user->id)
                ->where('event_type', 'game')
                ->whereIn('period_key', $weekDays)
                ->distinct('event_key')
                ->count('event_key'),
            default => 0,
        };

        if ($progress < (int) $mission['target']) {
            return redirect()->route('rewards.index', ['tab' => 'missions', 'period' => $mission['period']])
                ->with('error', 'Complete the mission requirement first to claim this bonus.');
        }

        $awarded = DB::transaction(function () use ($user, $slug, $periodKey, $pointsCol, $reward) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();

            $exists = GamificationLog::where('user_id', $lockedUser->id)
                ->where('event_type', 'mission')
                ->where('event_key', $slug)
                ->where('period_key', $periodKey)
                ->exists();

            if ($exists) {
                return false;
            }

            GamificationLog::create([
                'user_id' => $lockedUser->id,
                'event_type' => 'mission',
                'event_key' => $slug,
                'period_key' => $periodKey,
                'points_awarded' => $reward,
            ]);

            $lockedUser->{$pointsCol} = (int) ($lockedUser->{$pointsCol} ?? 0) + $reward;
            $lockedUser->save();

            return true;
        });

        return redirect()->route('rewards.index', ['tab' => 'missions', 'period' => $mission['period']])
            ->with(
                $awarded ? 'success' : 'info',
                $awarded ? "Mission claimed! +{$reward} pts added." : 'Mission bonus already claimed for this period.'
            );
    }

    /**
     * POST /rewards/gifts/{slug}/redeem — Redeem demo gift voucher
     */
    public function redeemGift(Request $request, string $slug): RedirectResponse
    {
        $user = $this->requirePatient($request);
        $gift = config("gamification.gifts.{$slug}");
        abort_if(! $gift, 404);

        $pointsCol = $this->pointsColumn();
        $cost = (int) $gift['points'];

        $result = DB::transaction(function () use ($user, $gift, $pointsCol, $cost) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $currentPoints = (int) ($lockedUser->{$pointsCol} ?? 0);

            if ($currentPoints < $cost) {
                return ['ok' => false, 'missing' => $cost - $currentPoints];
            }

            $lockedUser->{$pointsCol} = $currentPoints - $cost;
            $lockedUser->save();

            $record = GiftRedemption::create([
                'user_id' => $lockedUser->id,
                'gift_slug' => $gift['slug'],
                'gift_title' => $gift['title'],
                'points_spent' => $cost,
                'demo_code' => 'UQ-' . strtoupper(Str::random(6)),
                'redeemed_at' => now(),
            ]);

            return [
                'ok' => true,
                'redemption' => $record,
                'remaining' => (int) $lockedUser->{$pointsCol},
            ];
        });

        if (! $result['ok']) {
            return redirect()->route('rewards.index', ['tab' => 'gifts'])
                ->with('error', "Need {$result['missing']} more points to redeem {$gift['title']}.");
        }

        return redirect()->route('rewards.index', ['tab' => 'gifts'])
            ->with('gift_redeemed', [
                'title' => $gift['title'],
                'spent' => $cost,
                'remaining' => $result['remaining'],
                'code' => $result['redemption']->demo_code,
            ]);
    }
}
