<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SupabaseService
{
    public function isConfigured(): bool
    {
        return filled($this->url()) && filled($this->key());
    }

    public function url(): string
    {
        return rtrim((string) config('services.supabase.url', ''), '/');
    }

    public function key(): string
    {
        return (string) config('services.supabase.key', '');
    }

    public function table(): string
    {
        return (string) config('services.supabase.table', 'concert_registrations');
    }

    /**
     * Register a new user via Supabase Auth (Email & Password).
     *
     * @return array{user: array<string, mixed>|null, session: array<string, mixed>|null, access_token: string|null}
     */
    public function signUp(string $email, string $password, string $fullName = ''): array
    {
        $response = $this->authClient()->post('/signup', [
            'email' => $email,
            'password' => $password,
            'data' => [
                'full_name' => $fullName,
            ],
        ]);

        if ($response->failed()) {
            throw new RuntimeException($this->extractErrorMessage($response->json(), 'Gagal mendaftarkan akun ke Supabase Auth.'));
        }

        /** @var array<string, mixed> $body */
        $body = $response->json() ?? [];
        $accessToken = is_string($body['access_token'] ?? null) ? $body['access_token'] : null;
        $user = is_array($body['user'] ?? null)
            ? $body['user']
            : (isset($body['id']) ? $body : null);

        return [
            'user' => $user,
            'session' => $accessToken ? $body : null,
            'access_token' => $accessToken,
        ];
    }

    /**
     * Sign in with email and password via Supabase Auth.
     *
     * @return array{user: array<string, mixed>, access_token: string, refresh_token: string|null}
     */
    public function signInWithPassword(string $email, string $password): array
    {
        $response = $this->authClient()->post('/token?grant_type=password', [
            'email' => $email,
            'password' => $password,
        ]);

        if ($response->failed()) {
            throw new RuntimeException($this->extractErrorMessage($response->json(), 'Email atau password salah.'));
        }

        /** @var array<string, mixed> $body */
        $body = $response->json() ?? [];
        $accessToken = (string) ($body['access_token'] ?? '');
        $user = is_array($body['user'] ?? null) ? $body['user'] : [];

        if ($accessToken === '') {
            throw new RuntimeException('Token autentikasi tidak diterima dari Supabase.');
        }

        return [
            'user' => $user,
            'access_token' => $accessToken,
            'refresh_token' => is_string($body['refresh_token'] ?? null) ? $body['refresh_token'] : null,
        ];
    }

    /**
     * Sign out the current session on Supabase Auth.
     */
    public function signOut(string $accessToken): void
    {
        if (! $this->isConfigured() || $accessToken === '') {
            return;
        }

        $this->authClient($accessToken)->post('/logout');
    }

    /**
     * Fetch the currently authenticated Supabase user.
     *
     * @return array<string, mixed>|null
     */
    public function getUser(string $accessToken): ?array
    {
        if (! $this->isConfigured() || $accessToken === '') {
            return null;
        }

        $response = $this->authClient($accessToken)->get('/user');

        if (! $response->successful()) {
            return null;
        }

        /** @var array<string, mixed>|null $user */
        $user = $response->json();

        return is_array($user) ? $user : null;
    }

    /**
     * Read all concert registrations from Supabase table with optional filter and sort.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listRegistrations(?string $category = null, string $sort = 'newest', ?string $search = null, ?string $accessToken = null): array
    {
        $order = match ($sort) {
            'oldest' => 'id.asc',
            'quantity_desc' => 'ticket_quantity.desc',
            'price_desc' => 'unit_price.desc',
            default => 'id.desc',
        };

        $query = [
            'select' => '*',
            'order' => $order,
        ];

        if (filled($category)) {
            $query['ticket_category'] = 'eq.'.$category;
        }

        if (filled($search)) {
            $escaped = str_replace(['%', '*', '(', ')', ','], '', trim((string) $search));
            if ($escaped !== '') {
                $query['or'] = "(full_name.ilike.*{$escaped}*,email.ilike.*{$escaped}*)";
            }
        }

        $response = $this->restClient($accessToken)->get('/'.$this->table(), $query);

        if ($response->failed()) {
            throw new RuntimeException($this->extractErrorMessage($response->json(), 'Gagal mengambil data tiket dari Supabase.'));
        }

        /** @var array<int, array<string, mixed>> $rows */
        $rows = $response->json() ?? [];

        return $rows;
    }

    /**
     * Read one concert registration by ID from Supabase.
     *
     * @return array<string, mixed>|null
     */
    public function getRegistrationById(int|string $id, ?string $accessToken = null): ?array
    {
        $response = $this->restClient($accessToken)->get('/'.$this->table(), [
            'select' => '*',
            'id' => 'eq.'.$id,
            'limit' => 1,
        ]);

        if ($response->failed()) {
            throw new RuntimeException($this->extractErrorMessage($response->json(), 'Gagal membaca detail tiket dari Supabase.'));
        }

        /** @var array<int, array<string, mixed>> $rows */
        $rows = $response->json() ?? [];

        return $rows[0] ?? null;
    }

    /**
     * Insert a new concert registration into Supabase.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public function createRegistration(array $attributes, ?string $accessToken = null): array
    {
        $response = $this->restClient($accessToken)
            ->withHeaders(['Prefer' => 'return=representation'])
            ->post('/'.$this->table(), [$attributes]);

        if ($response->failed()) {
            throw new RuntimeException($this->extractErrorMessage($response->json(), 'Gagal menyimpan pendaftaran tiket ke Supabase.'));
        }

        /** @var array<int, array<string, mixed>> $rows */
        $rows = $response->json() ?? [];

        return $rows[0] ?? $attributes;
    }

    /**
     * Update an existing concert registration by ID in Supabase.
     *
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>|null
     */
    public function updateRegistration(int|string $id, array $attributes, ?string $accessToken = null): ?array
    {
        $response = $this->restClient($accessToken)
            ->withHeaders(['Prefer' => 'return=representation'])
            ->patch('/'.$this->table().'?id=eq.'.urlencode((string) $id), $attributes);

        if ($response->failed()) {
            throw new RuntimeException($this->extractErrorMessage($response->json(), 'Gagal memperbarui data tiket di Supabase.'));
        }

        /** @var array<int, array<string, mixed>> $rows */
        $rows = $response->json() ?? [];

        return $rows[0] ?? null;
    }

    /**
     * Delete a concert registration by ID in Supabase.
     *
     * @throws RequestException
     */
    public function deleteRegistration(int|string $id, ?string $accessToken = null): bool
    {
        $response = $this->restClient($accessToken)
            ->withHeaders(['Prefer' => 'return=representation'])
            ->delete('/'.$this->table().'?id=eq.'.urlencode((string) $id));

        if ($response->failed()) {
            throw new RuntimeException($this->extractErrorMessage($response->json(), 'Gagal menghapus data tiket dari Supabase.'));
        }

        return true;
    }

    protected function restClient(?string $accessToken = null): PendingRequest
    {
        $this->ensureConfigured();

        $token = filled($accessToken) ? $accessToken : $this->key();

        return Http::baseUrl($this->url().'/rest/v1')
            ->connectTimeout(5)
            ->timeout(10)
            ->acceptJson()
            ->withHeaders([
                'apikey' => $this->key(),
                'Authorization' => 'Bearer '.$token,
            ]);
    }

    protected function authClient(?string $accessToken = null): PendingRequest
    {
        $this->ensureConfigured();

        $token = filled($accessToken) ? $accessToken : $this->key();

        return Http::baseUrl($this->url().'/auth/v1')
            ->connectTimeout(5)
            ->timeout(10)
            ->acceptJson()
            ->withHeaders([
                'apikey' => $this->key(),
                'Authorization' => 'Bearer '.$token,
            ]);
    }

    protected function ensureConfigured(): void
    {
        if (! $this->isConfigured()) {
            throw new RuntimeException('SUPABASE_URL dan SUPABASE_KEY belum diisi di file .env.');
        }
    }

    protected function extractErrorMessage(mixed $payload, string $fallback): string
    {
        if (is_array($payload)) {
            foreach (['msg', 'error_description', 'message', 'error'] as $field) {
                if (is_string($payload[$field] ?? null) && $payload[$field] !== '') {
                    return $payload[$field];
                }
            }
        }

        return $fallback;
    }
}
