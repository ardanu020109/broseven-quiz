<?php

namespace App\Http\Controllers\Api\Teacher;

use App\Enums\UserRole;
use App\Exports\AccountsExport;
use App\Exports\ImportTemplateExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\ImportStudentsRequest;
use App\Http\Requests\Teacher\SetStatusRequest;
use App\Http\Requests\Teacher\StoreStudentRequest;
use App\Http\Requests\Teacher\UpdateStudentRequest;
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
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Manajemen student oleh Teacher. SEMUA query dikunci ke teacher_id pengguna
 * yang login (bukan dari input), sehingga student milik teacher lain => 404.
 */
class StudentController extends Controller
{
    private const SORTABLE = ['name', 'username', 'created_at', 'last_login_at', 'is_active'];

    private const PER_PAGE = [10, 25, 50, 100];

    public function __construct(
        private readonly AccountService $accounts,
        private readonly AccountImportService $imports,
        private readonly CredentialStore $credentials,
    ) {
    }

    private function ownStudents(Request $request): Builder
    {
        return User::query()->students()->where('teacher_id', $request->user()->id);
    }

    private function findOrFail(Request $request, int $id): User
    {
        return $this->ownStudents($request)->findOrFail($id);
    }

    private function listQuery(Request $request): Builder
    {
        $query = $this->ownStudents($request)->search($request->query('search'))->with('teacher:id,name,username');

        match ($request->query('status')) {
            'active' => $query->where('is_active', true),
            'inactive' => $query->where('is_active', false),
            default => null,
        };

        $sort = in_array($request->query('sort'), self::SORTABLE, true) ? $request->query('sort') : 'created_at';
        $direction = $request->query('dir') === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sort, $direction)->orderBy('id', $direction);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = (int) $request->query('per_page', 10);
        $perPage = in_array($perPage, self::PER_PAGE, true) ? $perPage : 10;

        return AccountResource::collection($this->listQuery($request)->paginate($perPage));
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $user = $this->findOrFail($request, $id)->load('teacher:id,name,username');
        $detail = $this->accounts->detail($user);

        return response()->json([
            'data' => array_merge(AccountResource::make($user)->resolve(), [
                'stats' => $detail['stats'],
                'recent_activities' => ActivityLogResource::collection($detail['activities'])->resolve(),
            ]),
        ]);
    }

    public function store(StoreStudentRequest $request): JsonResponse
    {
        $teacher = $request->user();

        // teacher_id SELALU milik teacher yang login.
        [$user, $plain] = $this->accounts->create(
            UserRole::Student,
            array_merge($request->validated(), ['teacher_id' => $teacher->id])
        );

        return response()->json([
            'message' => 'Akun Student berhasil dibuat.',
            'data' => AccountResource::make($user)->resolve(),
            'credentials' => $this->credentialPayload($teacher, [
                ['name' => $user->name, 'username' => $user->username, 'password' => $plain],
            ]),
        ], 201);
    }

    public function update(UpdateStudentRequest $request, int $id): JsonResponse
    {
        $user = $this->accounts->update($this->findOrFail($request, $id), $request->validated());

        return response()->json([
            'message' => 'Data akun berhasil diperbarui.',
            'data' => AccountResource::make($user)->resolve(),
        ]);
    }

    public function status(SetStatusRequest $request, int $id): JsonResponse
    {
        $user = $this->findOrFail($request, $id);
        $active = $request->boolean('is_active');

        $this->accounts->setActive($user, $active);

        return response()->json([
            'message' => $active ? 'Akun berhasil diaktifkan.' : 'Akun berhasil dinonaktifkan.',
            'data' => AccountResource::make($user->refresh())->resolve(),
        ]);
    }

    public function resetPassword(Request $request, int $id): JsonResponse
    {
        $user = $this->findOrFail($request, $id);
        $plain = $this->accounts->resetPassword($user);

        return response()->json([
            'message' => 'Password berhasil direset. Simpan kredensial baru berikut.',
            'credentials' => $this->credentialPayload($request->user(), [
                ['name' => $user->name, 'username' => $user->username, 'password' => $plain],
            ]),
        ]);
    }

    public function importPreview(ImportStudentsRequest $request): JsonResponse
    {
        return response()->json([
            'data' => $this->imports->preview($request->file('file'), UserRole::Student),
        ]);
    }

    public function import(ImportStudentsRequest $request): JsonResponse
    {
        $teacher = $request->user();

        $result = $this->imports->import($request->file('file'), UserRole::Student, $teacher->id);

        return response()->json([
            'message' => "{$result['summary']['success']} akun berhasil diimport.",
            'summary' => $result['summary'],
            'failed' => $result['failed'],
            'credentials' => $this->credentialPayload($teacher, $result['credentials']),
        ]);
    }

    public function importTemplate(): BinaryFileResponse
    {
        return Excel::download(new ImportTemplateExport(), 'template-import-student.xlsx');
    }

    public function export(Request $request): BinaryFileResponse
    {
        return Excel::download(
            new AccountsExport($this->listQuery($request), UserRole::Student),
            'student-'.now()->format('Ymd-His').'.xlsx'
        );
    }

    /** @param  array<int, array{name: string, username: string, password: string}>  $items */
    private function credentialPayload(User $teacher, array $items): array
    {
        return [
            'items' => $items,
            'token' => $this->credentials->put($teacher, $items, 'student'),
        ];
    }
}
