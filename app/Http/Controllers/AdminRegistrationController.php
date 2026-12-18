<?php

namespace App\Http\Controllers;

use App\Mail\RegistrationEmail;
use App\Models\ConcertRegistration;
use App\Services\SupabaseService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class AdminRegistrationController extends Controller
{
    public function __construct(protected SupabaseService $supabase) {}

    public function index(Request $request): View
    {
        $category = $request->string('category')->trim()->toString();
        $sort = $request->string('sort', 'newest')->trim()->toString();
        $search = $request->string('search')->trim()->toString();
        $errorMessage = null;

        try {
            $registrations = $this->fetchRegistrations(
                category: $category !== '' ? $category : null,
                sort: $sort,
                search: $search !== '' ? $search : null,
                accessToken: $this->resolveAccessToken($request),
            );
        } catch (RuntimeException $exception) {
            $registrations = [];
            $errorMessage = $exception->getMessage();
        }

        $stats = $this->calculateStats($registrations);

        return view('admin.registrations.index', [
            'registrations' => $registrations,
            'stats' => $stats,
            'ticketCategories' => ConcertRegistration::TICKET_CATEGORIES,
            'selectedCategory' => $category,
            'selectedSort' => $sort,
            'searchQuery' => $search,
            'supabaseConfigured' => $this->supabase->isConfigured(),
            'supabaseUrl' => $this->supabase->url(),
            'supabaseKey' => $this->supabase->key(),
            'supabaseTable' => $this->supabase->table(),
            'errorMessage' => $errorMessage,
        ]);
    }

    public function create(): View
    {
        return view('admin.registrations.create', [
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
                $created = $this->supabase->createRegistration($payload, $this->resolveAccessToken($request));
            } catch (RuntimeException $exception) {
                return back()
                    ->withInput()
                    ->withErrors(['supabase' => $exception->getMessage()]);
            }

            $registrationModel = new ConcertRegistration($payload);
            $registrationModel->id = (int) ($created['id'] ?? 1);
            $this->sendConfirmationEmailSafely($registrationModel);
        } else {
            $registration = ConcertRegistration::create($payload);
            $this->sendConfirmationEmailSafely($registration);
        }

        return redirect()
            ->route('admin.registrations.index')
            ->with('status', 'Data pendaftar tiket baru berhasil ditambahkan!');
    }

    public function show(Request $request, int|string $id): View
    {
        $registration = $this->findRegistrationOrAbort($id, $this->resolveAccessToken($request));
        $categoryKey = (string) ($registration['ticket_category'] ?? 'lavender-haze');

        return view('admin.registrations.show', [
            'registration' => $registration,
            'ticketCategory' => ConcertRegistration::TICKET_CATEGORIES[$categoryKey] ?? [
                'label' => $categoryKey,
                'price' => (int) ($registration['unit_price'] ?? 0),
            ],
        ]);
    }

    public function edit(Request $request, int|string $id): View
    {
        $registration = $this->findRegistrationOrAbort($id, $this->resolveAccessToken($request));

        return view('admin.registrations.edit', [
            'registration' => $registration,
            'ticketCategories' => ConcertRegistration::TICKET_CATEGORIES,
        ]);
    }

    public function update(Request $request, int|string $id): RedirectResponse
    {
        $validated = $this->validateRegistration($request);
        $category = ConcertRegistration::TICKET_CATEGORIES[$validated['ticket_category']];
        $payload = [
            ...$validated,
            'unit_price' => $category['price'],
        ];

        if ($this->supabase->isConfigured()) {
            try {
                $updated = $this->supabase->updateRegistration($id, $payload, $this->resolveAccessToken($request));
            } catch (RuntimeException $exception) {
                return back()
                    ->withInput()
                    ->withErrors(['supabase' => $exception->getMessage()]);
            }

            if ($updated === null) {
                abort(404);
            }
        } else {
            $registration = ConcertRegistration::findOrFail($id);
            $registration->update($payload);
        }

        return redirect()
            ->route('admin.registrations.index')
            ->with('status', 'Data pendaftaran tiket #'.$id.' berhasil diperbarui!');
    }

    public function destroy(Request $request, int|string $id): RedirectResponse
    {
        if ($this->supabase->isConfigured()) {
            try {
                $this->supabase->deleteRegistration($id, $this->resolveAccessToken($request));
            } catch (RuntimeException $exception) {
                return redirect()
                    ->route('admin.registrations.index')
                    ->withErrors(['supabase' => $exception->getMessage()]);
            }
        } else {
            $registration = ConcertRegistration::findOrFail($id);
            $registration->delete();
        }

        return redirect()
            ->route('admin.registrations.index')
            ->with('status', 'Data pendaftaran tiket #'.$id.' berhasil dihapus.');
    }

    public function apiIndex(Request $request): JsonResponse
    {
        $category = $request->string('category')->trim()->toString();
        $sort = $request->string('sort', 'newest')->trim()->toString();
        $search = $request->string('search')->trim()->toString();

        try {
            $registrations = $this->fetchRegistrations(
                category: $category !== '' ? $category : null,
                sort: $sort,
                search: $search !== '' ? $search : null,
                accessToken: $this->resolveAccessToken($request),
            );
        } catch (RuntimeException $exception) {
            return response()->json(['error' => $exception->getMessage()], 400);
        }

        return response()->json($registrations);
    }

    public function apiShow(Request $request, int|string $id): JsonResponse
    {
        try {
            $registration = $this->findRegistration($id, $this->resolveAccessToken($request));
        } catch (RuntimeException $exception) {
            return response()->json(['error' => $exception->getMessage()], 400);
        }

        if ($registration === null) {
            return response()->json(['error' => 'Registration not found'], 404);
        }

        return response()->json($registration);
    }

    public function apiStore(Request $request): JsonResponse
    {
        $validated = $this->validateRegistration($request);
        $category = ConcertRegistration::TICKET_CATEGORIES[$validated['ticket_category']];
        $payload = [
            ...$validated,
            'unit_price' => $category['price'],
        ];

        if ($this->supabase->isConfigured()) {
            try {
                $created = $this->supabase->createRegistration($payload, $this->resolveAccessToken($request));
            } catch (RuntimeException $exception) {
                return response()->json(['error' => $exception->getMessage()], 400);
            }

            return response()->json($this->decorateRegistration($created), 201);
        }

        $registration = ConcertRegistration::create($payload);

        return response()->json($this->decorateRegistration($registration->toArray()), 201);
    }

    public function apiUpdate(Request $request, int|string $id): JsonResponse
    {
        $validated = $this->validateRegistration($request);
        $category = ConcertRegistration::TICKET_CATEGORIES[$validated['ticket_category']];
        $payload = [
            ...$validated,
            'unit_price' => $category['price'],
        ];

        if ($this->supabase->isConfigured()) {
            try {
                $updated = $this->supabase->updateRegistration($id, $payload, $this->resolveAccessToken($request));
            } catch (RuntimeException $exception) {
                return response()->json(['error' => $exception->getMessage()], 400);
            }

            if ($updated === null) {
                return response()->json(['error' => 'Registration not found'], 404);
            }

            return response()->json($this->decorateRegistration($updated));
        }

        $registration = ConcertRegistration::find($id);
        if (! $registration) {
            return response()->json(['error' => 'Registration not found'], 404);
        }

        $registration->update($payload);

        return response()->json($this->decorateRegistration($registration->fresh()->toArray()));
    }

    public function apiDestroy(Request $request, int|string $id): JsonResponse
    {
        if ($this->supabase->isConfigured()) {
            try {
                $this->supabase->deleteRegistration($id, $this->resolveAccessToken($request));
            } catch (RuntimeException $exception) {
                return response()->json(['error' => $exception->getMessage()], 400);
            }

            return response()->json(null, 204);
        }

        $registration = ConcertRegistration::find($id);
        if (! $registration) {
            return response()->json(['error' => 'Registration not found'], 404);
        }

        $registration->delete();

        return response()->json(null, 204);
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

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function fetchRegistrations(?string $category, string $sort, ?string $search, ?string $accessToken): array
    {
        if ($this->supabase->isConfigured()) {
            $rows = $this->supabase->listRegistrations($category, $sort, $search, $accessToken);

            return array_map(fn (array $row): array => $this->decorateRegistration($row), $rows);
        }

        $query = ConcertRegistration::query();

        if (filled($category)) {
            $query->where('ticket_category', $category);
        }

        if (filled($search)) {
            $query->where(function ($subQuery) use ($search): void {
                $subQuery->where('full_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        match ($sort) {
            'oldest' => $query->orderBy('id', 'asc'),
            'quantity_desc' => $query->orderBy('ticket_quantity', 'desc'),
            'price_desc' => $query->orderBy('unit_price', 'desc'),
            default => $query->orderBy('id', 'desc'),
        };

        return $query->get()
            ->map(fn (ConcertRegistration $model): array => $this->decorateRegistration($model->toArray()))
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $registrations
     * @return array{total_registrations: int, total_tickets: int, total_amount: int}
     */
    protected function calculateStats(array $registrations): array
    {
        $totalTickets = 0;
        $totalAmount = 0;

        foreach ($registrations as $item) {
            $totalTickets += (int) ($item['ticket_quantity'] ?? 0);
            $totalAmount += (int) ($item['total_price'] ?? 0);
        }

        return [
            'total_registrations' => count($registrations),
            'total_tickets' => $totalTickets,
            'total_amount' => $totalAmount,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function findRegistration(int|string $id, ?string $accessToken): ?array
    {
        if ($this->supabase->isConfigured()) {
            $row = $this->supabase->getRegistrationById($id, $accessToken);

            return $row ? $this->decorateRegistration($row) : null;
        }

        $model = ConcertRegistration::find($id);

        return $model ? $this->decorateRegistration($model->toArray()) : null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function findRegistrationOrAbort(int|string $id, ?string $accessToken): array
    {
        try {
            $registration = $this->findRegistration($id, $accessToken);
        } catch (RuntimeException) {
            abort(404);
        }

        if ($registration === null) {
            abort(404);
        }

        return $registration;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    protected function decorateRegistration(array $row): array
    {
        $categoryKey = (string) ($row['ticket_category'] ?? 'lavender-haze');
        $categoryInfo = ConcertRegistration::TICKET_CATEGORIES[$categoryKey] ?? [
            'label' => $categoryKey,
            'price' => (int) ($row['unit_price'] ?? 0),
        ];

        $unitPrice = (int) ($row['unit_price'] ?? $categoryInfo['price']);
        $quantity = (int) ($row['ticket_quantity'] ?? 1);

        return [
            ...$row,
            'unit_price' => $unitPrice,
            'ticket_quantity' => $quantity,
            'ticket_category_label' => $categoryInfo['label'],
            'total_price' => $unitPrice * $quantity,
        ];
    }

    protected function resolveAccessToken(Request $request): ?string
    {
        $sessionToken = $request->session()->get('supabase_access_token');
        if (is_string($sessionToken) && $sessionToken !== '') {
            return $sessionToken;
        }

        return $request->bearerToken();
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
