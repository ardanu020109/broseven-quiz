<?php

namespace App\Http\Controllers\Api\Superadmin;

use App\Enums\UserRole;
use App\Exports\AccountsExport;
use App\Exports\ImportTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Superadmin\DeleteAccountRequest;
use App\Http\Requests\Superadmin\ImportAccountsRequest;
use App\Http\Requests\Superadmin\SetStatusRequest;
use App\Http\Resources\AccountResource;
use App\Http\Resources\ActivityLogResource;
use App\Models\User;
use App\Services\AccountImportService;
use App\Services\AccountService;
use App\Services\CredentialStore;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Basis manajemen akun oleh Superadmin. Role dikunci oleh subclass sehingga
 * id milik role lain selalu menghasilkan 404 (anti-IDOR).
 */
abstract class ManagedAccountController extends Controller
{
    private const SORTABLE = ['name', 'username', 'created_at', 'last_login_at', 'is_active'];

    private const PER_PAGE = [10, 25, 50, 100];

    public function __construct(
        protected readonly AccountService $accounts,
        protected readonly AccountImportService $imports,
        protected readonly CredentialStore $credentials,
    ) {
    }

    abstract protected function role(): UserRole;

    /** Eager load / withCount khusus role. */
    protected function decorateQuery(Builder $query): void
    {
    }

    /** Filter tambahan khusus role. */
    protected function applyFilters(Builder $query, Request $request): void
    {
    }

    /** Teacher tujuan import (hanya relevan untuk student). */
    protected function importTeacherId(ImportAccountsRequest $request): ?int
    {
        return null;
    }

    protected function baseQuery(): Builder
    {
        return User::query()->where('role', $this->role()->value);
    }

    protected function findOrFail(int $id): User
    {
        return $this->baseQuery()->findOrFail($id);
    }

    protected function listQuery(Request $request): Builder
    {
        $query = $this->baseQuery()->search($request->query('search'));

        match ($request->query('status')) {
            'active' => $query->where('is_active', true),
            'inactive' => $query->where('is_active', false),
            default => null,
        };

        $this->applyFilters($query, $request);
        $this->decorateQuery($query);

        $sort = in_array($request->query('sort'), self::SORTABLE, true) ? $request->query('sort') : 'created_at';
        $direction = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sort, $direction)->orderBy('id', $direction);
    }

    // ------------------------------------------------------------------
    // Daftar & detail
    // ------------------------------------------------------------------

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, self::PER_PAGE, true) ? $perPage : 10;

        return AccountResource::collection($this->listQuery($request)->paginate($perPage));
    }

    public function show(int $id): JsonResponse
    {
        $user = $this->findOrFail($id);
        $user->load('teacher:id,name,username')->loadCount('students');

        $detail = $this->accounts->detail($user);

        return response()->json([
            'data' => array_merge(AccountResource::make($user)->resolve(), [
                'stats' => $detail['stats'],
                'recent_activities' => ActivityLogResource::collection($detail['activities'])->resolve(),
            ]),
        ]);
    }

    // ------------------------------------------------------------------
    // Pembuatan & perubahan (dipanggil dari subclass dengan request spesifik)
    // ------------------------------------------------------------------

    protected function storeAccount(array $data): JsonResponse
    {
        [$user, $plain] = $this->accounts->create($this->role(), $data);
        $user->load('teacher:id,name,username');

        return response()->json([
            'message' => "Akun {$this->role()->label()} berhasil dibuat.",
            'data' => AccountResource::make($user)->resolve(),
            'credentials' => $this->credentialPayload([
                ['name' => $user->name, 'username' => $user->username, 'password' => $plain],
            ]),
        ], 201);
    }

    protected function updateAccount(int $id, array $data): JsonResponse
    {
        $user = $this->accounts->update($this->findOrFail($id), $data);
        $user->load('teacher:id,name,username');

        return response()->json([
            'message' => 'Data akun berhasil diperbarui.',
            'data' => AccountResource::make($user)->resolve(),
        ]);
    }

    // ------------------------------------------------------------------
    // Status, reset password, hapus
    // ------------------------------------------------------------------

    public function status(SetStatusRequest $request, int $id): JsonResponse
    {
        $user = $this->findOrFail($id);
        $active = $request->boolean('is_active');

        $this->accounts->setActive($user, $active);

        return response()->json([
            'message' => $active ? 'Akun berhasil diaktifkan.' : 'Akun berhasil dinonaktifkan.',
            'data' => AccountResource::make($user->refresh())->resolve(),
        ]);
    }

    public function resetPassword(Request $request, int $id): JsonResponse
    {
        $user = $this->findOrFail($id);
        $plain = $this->accounts->resetPassword($user);

        return response()->json([
            'message' => 'Password berhasil direset. Simpan kredensial baru berikut.',
            'credentials' => $this->credentialPayload([
                ['name' => $user->name, 'username' => $user->username, 'password' => $plain],
            ]),
        ]);
    }

    public function destroy(DeleteAccountRequest $request, int $id): JsonResponse
    {
        $user = $this->findOrFail($id);

        if (Str::lower((string) $request->input('confirm_username')) !== Str::lower($user->username)) {
            throw ValidationException::withMessages([
                'confirm_username' => ['Username konfirmasi tidak sesuai.'],
            ]);
        }

        $this->accounts->delete($user, [
            'students_action' => $request->input('students_action'),
            'transfer_to' => $request->input('transfer_to_teacher_id'),
        ]);

        return response()->json(['message' => "Akun {$user->name} berhasil dihapus."]);
    }

    // ------------------------------------------------------------------
    // Import & export
    // ------------------------------------------------------------------

    public function importPreview(ImportAccountsRequest $request): JsonResponse
    {
        return response()->json([
            'data' => $this->imports->preview($request->file('file'), $this->role()),
        ]);
    }

    public function import(ImportAccountsRequest $request): JsonResponse
    {
        $result = $this->imports->import(
            $request->file('file'),
            $this->role(),
            $this->importTeacherId($request)
        );

        return response()->json([
            'message' => "{$result['summary']['success']} akun berhasil diimport.",
            'summary' => $result['summary'],
            'failed' => $result['failed'],
            'credentials' => $this->credentialPayload($result['credentials']),
        ]);
    }

    public function importTemplate(): BinaryFileResponse
    {
        return Excel::download(new ImportTemplateExport(), "template-import-{$this->role()->value}.xlsx");
    }

    public function export(Request $request): BinaryFileResponse
    {
        $filename = "{$this->role()->value}-".now()->format('Ymd-His').'.xlsx';

        return Excel::download(new AccountsExport($this->listQuery($request), $this->role()), $filename);
    }

    // ------------------------------------------------------------------

    /**
     * Simpan salinan terenkripsi (sekali unduh) dan kembalikan data untuk ditampilkan satu kali.
     *
     * @param  array<int, array{name: string, username: string, password: string}>  $items
     */
    protected function credentialPayload(array $items): array
    {
        return [
            'items' => $items,
            'token' => $this->credentials->put(request()->user(), $items, $this->role()->value),
        ];
    }
}
