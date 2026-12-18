<?php

namespace App\Http\Controllers;

use App\Mail\RegistrationEmail;
use App\Models\ConcertRegistration;
use App\Services\SupabaseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ConcertRegistrationController extends Controller
{
    public function __construct(protected SupabaseService $supabase) {}

    public function home(): View
    {
        return view('welcome');
    }

    public function create(): View
    {
        return view('registrations.create', [
            'ticketCategories' => ConcertRegistration::TICKET_CATEGORIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRegistration($request);
        $category = ConcertRegistration::TICKET_CATEGORIES[$validated['ticket_category']];
        $payload = [
            ...$validated,
            'unit_price' => $category['price'],
        ];

        if ($this->supabase->isConfigured()) {
            try {
                $created = $this->supabase->createRegistration($payload);
            } catch (RuntimeException $exception) {
                return back()
                    ->withInput()
                    ->withErrors(['supabase' => $exception->getMessage()]);
            }

            $registrationModel = new ConcertRegistration($payload);
            $registrationModel->id = (int) ($created['id'] ?? 1);
            $this->sendConfirmationEmailSafely($registrationModel);

            $request->session()->put('registration_confirmation_data', [
                'id' => $registrationModel->id,
                ...$payload,
            ]);

            return redirect()->route('registrations.confirmation');
        }

        $registration = ConcertRegistration::create($payload);

        $this->sendConfirmationEmailSafely($registration);

        return redirect()
            ->route('registrations.confirmation')
            ->with('registration_confirmation_id', $registration->id);
    }

    public function confirmation(Request $request): View|RedirectResponse
    {
        /** @var array<string, mixed>|null $confirmationData */
        $confirmationData = $request->session()->pull('registration_confirmation_data');

        if (is_array($confirmationData)) {
            $registration = new ConcertRegistration($confirmationData);
            $registration->id = (int) ($confirmationData['id'] ?? 1);

            return view('registrations.confirmation', [
                'registration' => $registration,
                'ticketCategory' => ConcertRegistration::TICKET_CATEGORIES[$registration->ticket_category],
            ]);
        }

        $registrationId = $request->session()->pull('registration_confirmation_id');

        if (! $registrationId) {
            return redirect()->route('home');
        }

        $registration = ConcertRegistration::findOrFail($registrationId);

        return view('registrations.confirmation', [
            'registration' => $registration,
            'ticketCategory' => ConcertRegistration::TICKET_CATEGORIES[$registration->ticket_category],
        ]);
    }

    /**
     * @return array{full_name: string, email: string, phone: string, ticket_category: string, ticket_quantity: int}
     */
    protected function validateRegistration(Request $request): array
    {
        $phone = $request->input('phone');

        if (is_string($phone)) {
            $request->merge([
                'phone' => preg_replace('/[\p{Z}\s().-]+/u', '', trim($phone)) ?? $phone,
            ]);
        }

        /** @var array{full_name: string, email: string, phone: string, ticket_category: string, ticket_quantity: int} $validated */
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['required', 'string', 'max:25'],
            'ticket_category' => ['required', 'string', Rule::in(array_keys(ConcertRegistration::TICKET_CATEGORIES))],
            'ticket_quantity' => ['required', 'integer', 'min:1', 'max:4'],
        ]);

        return $validated;
    }

    protected function sendConfirmationEmailSafely(ConcertRegistration $registration): void
    {
        try {
            Mail::send(new RegistrationEmail($registration));
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
