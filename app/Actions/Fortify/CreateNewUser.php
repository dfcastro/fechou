<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Services\SubscriptionService;
use App\Services\MarketingFunnelService;
use App\Services\TurnstileVerifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(
        private SubscriptionService $subscriptionService,
        private TurnstileVerifier $turnstileVerifier,
        private MarketingFunnelService $funnel
    ) {
    }

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        try {
            Validator::make($input, [
                ...$this->profileRules(),
                'password' => $this->passwordRules(),
            ])->validate();
        } catch (ValidationException $exception) {
            $this->funnel->record('register_invalid');

            throw $exception;
        }

        // Reject malformed tokens instead of allowing array inputs to cause an error.
        $turnstileToken = $input['cf-turnstile-response'] ?? null;

        // Verify bot challenge before creating a user, company or subscription.
        if (! $this->turnstileVerifier->passes(
            is_string($turnstileToken) ? $turnstileToken : null,
            request()->ip()
        )) {
            $this->funnel->record('turnstile_rejected');

            throw ValidationException::withMessages([
                'turnstile' => 'Não foi possível validar o cadastro. Tente novamente.',
            ]);
        }

        $user = DB::transaction(function () use ($input) {

            $user = User::create([
                'name' => $input['name'],
                'email' => $input['email'],
                'password' => $input['password'],
            ]);

            $business = $user
                ->business()
                ->create([
                    'name' => $user->name,
                ]);

            $this->subscriptionService
                ->ensureDefaultSubscription(
                    $business
                );

            /*
             * Deixa a relação disponível imediatamente
             * durante a mesma requisição.
             */
            $user->setRelation(
                'business',
                $business
            );

            return $user;
        });

        $this->funnel->record('registered');

        // Only a completed registration should be eligible for an Ads conversion.
        // The onboarding page consumes this one-time token after the redirect.
        if (filled(config('services.google_ads.id'))
            && filled(config('services.google_ads.registration_label'))) {
            session()->put('google_ads_registration_pending', (string) Str::uuid());
        }

        // Queue a one-time Meta Pixel conversion only after a successful
        // committed registration, never on validation or Turnstile errors.
        if (filled(config('services.meta_pixel.id'))) {
            session()->put('meta_registration_pending', (string) Str::uuid());
        }

        return $user;
    }
}