<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\Gender;
use App\Enums\Purpose;
use App\Enums\Verification;
use App\Http\Resources\MeResource;
use App\Models\DeviceToken;
use App\Rules\CleanText;
use App\Services\AccountService;
use App\Services\PhotoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class MeController extends ApiController
{
    public function show(Request $request): JsonResponse
    {
        return $this->me($request);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $isNew = $user->profile === null;

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:60', new CleanText],
            // Set once: age is a safety rule, so it cannot be changed later.
            'birth_date' => [Rule::requiredIf($isNew), 'date_format:Y-m-d', 'after:1920-01-01',
                'before_or_equal:'.now(config('chiya.timezone'))->subYears(config('chiya.min_age'))->toDateString()],
            'gender' => ['required', Rule::enum(Gender::class)],
            'bio' => ['nullable', 'string', 'max:300', new CleanText],
            'interests' => ['required', 'array', 'min:1', 'max:10'],
            'interests.*' => ['integer', 'distinct', 'exists:interests,id'],
        ], ['birth_date.before_or_equal' => __('You must be 18 or older to use Chiya Date.')]);

        DB::transaction(function () use ($user, $data, $isNew) {
            $user->update(['name' => $data['name']]);
            $user->profile()->updateOrCreate([], Arr::only($data, $isNew
                ? ['birth_date', 'gender', 'bio']
                : ['gender', 'bio']));
            $user->interests()->sync($data['interests']);
        });

        return $this->me($request, __('Saved.'));
    }

    public function updatePreferences(Request $request): JsonResponse
    {
        $data = $request->validate([
            'purposes' => ['required', 'array', 'min:1'],
            'purposes.*' => ['distinct', Rule::enum(Purpose::class)],
            'meet_men' => ['required', 'boolean'],
            'meet_women' => ['required', 'boolean'],
            'meet_others' => ['required', 'boolean'],
            'min_age' => ['required', 'integer', 'min:18', 'max:99'],
            'max_age' => ['required', 'integer', 'gte:min_age', 'max:99'],
        ]);
        if (! $data['meet_men'] && ! $data['meet_women'] && ! $data['meet_others']) {
            return response()->json(['message' => __('Choose at least one group to meet.'), 'code' => 'invalid'], 422);
        }

        $user = $request->user();
        abort_if($user->profile === null, 422, __('Please finish your profile first.'));

        DB::transaction(function () use ($user, $data) {
            $user->syncPurposes($data['purposes']);
            $user->profile->fill(Arr::except($data, 'purposes'));
            $user->profile->completed_at ??= now();
            $user->profile->save();
        });

        return $this->me($request, __('Saved.'));
    }

    public function updatePrivacy(Request $request): JsonResponse
    {
        $request->user()->profile->update($request->validate([
            'is_discoverable' => ['required', 'boolean'],
            'show_to_guests' => ['sometimes', 'boolean'], // older app versions do not send it
            'allow_invitations' => ['required', 'boolean'],
            'show_age' => ['required', 'boolean'],
        ]));

        return $this->me($request, __('Saved.'));
    }

    /** Optional, and only the area: the exact place is never saved. Other people do not see it. */
    public function saveLocation(Request $request): JsonResponse
    {
        $data = $request->validate(['latitude' => ['required', 'numeric', 'between:-90,90'], 'longitude' => ['required', 'numeric', 'between:-180,180']]);
        $request->user()->profile->update([
            'latitude' => round($data['latitude'], 2), 'longitude' => round($data['longitude'], 2), 'located_at' => now(),
        ]);

        return $this->me($request, __('Saved.'));
    }

    public function forgetLocation(Request $request): JsonResponse
    {
        $request->user()->profile->update(['latitude' => null, 'longitude' => null, 'located_at' => null]);

        return $this->me($request, __('Saved.'));
    }

    public function updateTeas(Request $request): JsonResponse
    {
        $data = $request->validate([
            'favourite_id' => ['nullable', 'integer', 'exists:teas,id'],
            'second_id' => ['nullable', 'integer', 'different:favourite_id', 'exists:teas,id'],
            'to_try_ids' => ['present', 'array', 'max:10'],
            'to_try_ids.*' => ['integer', 'distinct', 'exists:teas,id'],
        ]);

        $user = $request->user();
        $user->profile->update([
            'favourite_tea_id' => $data['favourite_id'] ?? null,
            'second_tea_id' => $data['second_id'] ?? null,
        ]);
        $user->teasToTry()->sync($data['to_try_ids']);

        return $this->me($request, __('Saved.'));
    }

    public function uploadPhoto(Request $request, PhotoService $photos): JsonResponse
    {
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120',
            Rule::dimensions()->minWidth(90)->minHeight(90)->maxWidth(6000)->maxHeight(6000)]]);
        $photos->submit($request->user(), $request->file('photo'));

        return $this->me($request, __('Photo saved.'));
    }

    /** Two live pictures: looking straight, then with the head turned. */
    public function scanFace(Request $request, PhotoService $photos): JsonResponse
    {
        $picture = ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', Rule::dimensions()->minWidth(200)->minHeight(200)->maxWidth(6000)->maxHeight(6000)];
        $request->validate(['selfie' => $picture, 'turned' => $picture]);
        $result = $photos->scanFace($request->user(), $request->file('selfie'), $request->file('turned'));
        $request->attributes->set('about', $result->label());

        return $this->me($request, $result === Verification::Approved ? __('You are verified.') : __('Thank you. We will take a look soon.'));
    }

    public function updateLocale(Request $request): JsonResponse
    {
        $request->user()->update($request->validate(['locale' => ['required', Rule::in(config('chiya.locales'))]]));

        return $this->ok();
    }

    public function registerDevice(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:512'],
            'platform' => ['required', Rule::in(['android', 'ios'])],
        ]);
        // A phone belongs to whoever signed in on it last.
        DeviceToken::query()->updateOrCreate(
            ['token_hash' => hash('sha256', $data['token'])],
            $data + ['user_id' => $request->user()->id],
        );

        return $this->ok();
    }

    public function destroy(Request $request, AccountService $accounts): JsonResponse
    {
        // Note the name first: the row is anonymised before the activity line is written.
        $request->attributes->set('actor', clone $request->user());
        $accounts->delete($request->user());

        return $this->ok(message: __('Your account was deleted.'));
    }

    private function me(Request $request, ?string $message = null): JsonResponse
    {
        return $this->ok(new MeResource($request->user()->refresh()->load(MeResource::RELATIONS)), $message);
    }
}
