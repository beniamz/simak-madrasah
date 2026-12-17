<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\ParentProfile;
use App\Models\Payment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ParentPortalService
{
    public function __construct(private readonly AuditLogService $auditLogService) {}

    public function getActiveParentProfile(User $user): ?ParentProfile
    {
        if (! $user->canAccessPortal()) {
            return null;
        }

        $profile = $user->parentProfile;
        if (! $profile || ! $profile->is_active) {
            return null;
        }

        return $profile;
    }

    /**
     * @return Collection<int, Student>
     */
    public function getAccessibleStudents(User $user): Collection
    {
        $profile = $this->getActiveParentProfile($user);
        if (! $profile) {
            return collect();
        }

        return $profile->accessibleStudents()
            ->with(['activeEnrollment.schoolClass', 'activeEnrollment.academicYear'])
            ->orderBy('students.full_name')
            ->get();
    }

    /**
     * @return array<int, int>
     */
    public function getAccessibleStudentIds(User $user): array
    {
        $profile = $this->getActiveParentProfile($user);
        if (! $profile) {
            return [];
        }

        return $profile->accessibleStudents()
            ->pluck('students.id')
            ->map(fn ($id): int => (int) $id)
            ->values()
            ->all();
    }

    public function canAccessStudent(User $user, int $studentId): bool
    {
        $profile = $this->getActiveParentProfile($user);
        if (! $profile) {
            return false;
        }

        return $profile->accessibleStudents()
            ->where('students.id', $studentId)
            ->exists();
    }

    /**
     * @throws AuthorizationException
     */
    public function assertCanAccessStudent(User $user, int $studentId): void
    {
        if (! $this->canAccessStudent($user, $studentId)) {
            throw new AuthorizationException('Anda tidak memiliki hak akses untuk melihat data siswa ini.');
        }
    }

    /**
     * @throws AuthorizationException
     */
    public function resolveSelectedStudent(User $user, ?int $requestedStudentId = null): ?Student
    {
        $students = $this->getAccessibleStudents($user);
        if ($students->isEmpty()) {
            if ($requestedStudentId !== null) {
                throw new AuthorizationException('Anda tidak memiliki akses ke siswa yang dipilih.');
            }

            return null;
        }

        if ($requestedStudentId !== null) {
            $matched = $students->firstWhere('id', $requestedStudentId);
            if (! $matched) {
                throw new AuthorizationException('Anda tidak memiliki hak akses untuk melihat data siswa ini.');
            }

            return $matched;
        }

        return $students->first(fn (Student $student): bool => (bool) $student->pivot?->is_primary)
            ?? $students->first();
    }

    /**
     * Daftar akun user orang tua aktif yang berhak menerima notifikasi portal untuk siswa tertentu.
     *
     * @return Collection<int, User>
     */
    public function getNotifiableGuardianUsers(Student $student): Collection
    {
        return $student->parents()
            ->wherePivot('can_access_portal', true)
            ->where('parents.is_active', true)
            ->with('user.roles')
            ->get()
            ->pluck('user')
            ->filter(fn (?User $user): bool => $user !== null && $user->canAccessPortal())
            ->unique('id')
            ->values();
    }

    /**
     * Data ringkasan dashboard portal orang tua untuk semua anak terhubung atau anak terpilih.
     *
     * @return array{
     *     parentProfile: ?ParentProfile,
     *     students: Collection<int, Student>,
     *     selectedStudent: ?Student,
     *     summary: array{
     *         total_billed: string,
     *         total_paid: string,
     *         total_remaining: string,
     *         unpaid_count: int,
     *         overdue_count: int,
     *         payment_count: int
     *     },
     *     childSummaries: array<int, array{
     *         student: Student,
     *         total_billed: string,
     *         total_paid: string,
     *         total_remaining: string,
     *         unpaid_count: int,
     *         overdue_count: int
     *     }>,
     *     latestInvoices: Collection<int, Invoice>,
     *     latestPayments: Collection<int, Payment>,
     *     unreadNotificationsCount: int
     * }
     *
     * @throws AuthorizationException
     */
    public function getDashboardData(User $user, ?int $filterStudentId = null): array
    {
        $parentProfile = $this->getActiveParentProfile($user);
        $students = $this->getAccessibleStudents($user);
        $accessibleIds = $students->pluck('id')->map(fn ($id): int => (int) $id)->all();

        $selectedStudent = null;
        if ($filterStudentId !== null) {
            $selectedStudent = $this->resolveSelectedStudent($user, $filterStudentId);
            $scopedIds = [$selectedStudent->getKey()];
        } else {
            $scopedIds = $accessibleIds;
        }

        $childSummaries = [];
        foreach ($students as $student) {
            $childSummaries[$student->getKey()] = $this->buildFinancialSummary([$student->getKey()]) + [
                'student' => $student,
            ];
        }

        $summary = $this->buildFinancialSummary($scopedIds);

        $latestInvoices = $scopedIds === []
            ? collect()
            : Invoice::query()
                ->with(['student.activeEnrollment.schoolClass', 'academicYear', 'items.paymentType'])
                ->whereIn('student_id', $scopedIds)
                ->latest('issue_date')
                ->latest('id')
                ->limit(5)
                ->get();

        $latestPayments = $scopedIds === []
            ? collect()
            : Payment::query()
                ->with(['student', 'paymentMethod', 'allocations.invoice.items.paymentType'])
                ->whereIn('student_id', $scopedIds)
                ->latest('payment_date')
                ->latest('id')
                ->limit(5)
                ->get();

        return [
            'parentProfile' => $parentProfile,
            'students' => $students,
            'selectedStudent' => $selectedStudent,
            'summary' => $summary,
            'childSummaries' => $childSummaries,
            'latestInvoices' => $latestInvoices,
            'latestPayments' => $latestPayments,
            'unreadNotificationsCount' => $user->unreadNotifications()->count(),
        ];
    }

    /**
     * Daftar tagihan terpaginasi milik anak-anak yang terhubung dengan orang tua.
     *
     * @param  array{student_id?: ?int, status?: ?string, search?: ?string}  $filters
     *
     * @throws AuthorizationException
     */
    public function getPaginatedInvoices(User $user, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $accessibleIds = $this->getAccessibleStudentIds($user);

        if (! empty($filters['student_id'])) {
            $requestedId = (int) $filters['student_id'];
            if (! in_array($requestedId, $accessibleIds, true)) {
                throw new AuthorizationException('Anda tidak memiliki hak akses untuk melihat tagihan siswa ini.');
            }
            $scopedIds = [$requestedId];
        } else {
            $scopedIds = $accessibleIds;
        }

        $query = Invoice::query()
            ->with(['student.activeEnrollment.schoolClass', 'academicYear', 'items.paymentType'])
            ->when(
                $scopedIds === [],
                fn (Builder $q): Builder => $q->whereRaw('1 = 0'),
                fn (Builder $q): Builder => $q->whereIn('student_id', $scopedIds),
            )
            ->when(filled($filters['status'] ?? null), function (Builder $q) use ($filters): void {
                $status = (string) $filters['status'];
                if ($status === 'overdue') {
                    $q->whereIn('status', [InvoiceStatus::Unpaid->value, InvoiceStatus::Partial->value, InvoiceStatus::Overdue->value])
                        ->whereDate('due_date', '<', today())
                        ->where('remaining_amount', '>', 0);
                } else {
                    $q->where('status', $status);
                }
            })
            ->when(filled($filters['search'] ?? null), function (Builder $q) use ($filters): void {
                $search = trim((string) $filters['search']);
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('invoice_number', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%");
                });
            })
            ->latest('issue_date')
            ->latest('id');

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Daftar histori pembayaran terpaginasi milik anak-anak yang terhubung dengan orang tua.
     *
     * @param  array{student_id?: ?int, status?: ?string, search?: ?string}  $filters
     *
     * @throws AuthorizationException
     */
    public function getPaginatedPayments(User $user, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $accessibleIds = $this->getAccessibleStudentIds($user);

        if (! empty($filters['student_id'])) {
            $requestedId = (int) $filters['student_id'];
            if (! in_array($requestedId, $accessibleIds, true)) {
                throw new AuthorizationException('Anda tidak memiliki hak akses untuk melihat pembayaran siswa ini.');
            }
            $scopedIds = [$requestedId];
        } else {
            $scopedIds = $accessibleIds;
        }

        $query = Payment::query()
            ->with(['student.activeEnrollment.schoolClass', 'paymentMethod', 'cashAccount', 'allocations.invoice'])
            ->when(
                $scopedIds === [],
                fn (Builder $q): Builder => $q->whereRaw('1 = 0'),
                fn (Builder $q): Builder => $q->whereIn('student_id', $scopedIds),
            )
            ->when(filled($filters['status'] ?? null), fn (Builder $q): Builder => $q->where('status', (string) $filters['status']))
            ->when(filled($filters['search'] ?? null), function (Builder $q) use ($filters): void {
                $search = trim((string) $filters['search']);
                $q->where(function (Builder $sub) use ($search): void {
                    $sub->where('transaction_number', 'like', "%{$search}%")
                        ->orWhere('reference_number', 'like', "%{$search}%");
                });
            })
            ->latest('payment_date')
            ->latest('id');

        return $query->paginate($perPage)->withQueryString();
    }

    /**
     * Memperbarui data profil pribadi akun orang tua/wali sendiri.
     *
     * @param  array{name: string, phone?: ?string, address?: ?string, occupation?: ?string}  $data
     */
    public function updateOwnProfile(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data): User {
            $oldValues = [
                'name' => $user->name,
                'phone' => $user->phone,
            ];

            $user->forceFill([
                'name' => $data['name'],
                'phone' => $data['phone'] ?? null,
            ])->save();

            if ($profile = $user->parentProfile) {
                $profile->forceFill([
                    'name' => $data['name'],
                    'phone' => $data['phone'] ?? $profile->phone,
                    'address' => $data['address'] ?? $profile->address,
                    'occupation' => $data['occupation'] ?? $profile->occupation,
                ])->save();
            }

            $this->auditLogService->log(
                action: 'portal_profile_updated',
                description: "Orang tua/wali {$user->name} memperbarui profil akun portal.",
                auditable: $user,
                oldValues: $oldValues,
                newValues: ['name' => $user->name, 'phone' => $user->phone],
                actor: $user,
            );

            return $user->fresh('parentProfile');
        });
    }

    /**
     * Mengubah password akun portal sendiri.
     */
    public function updateOwnPassword(User $user, string $newPassword): void
    {
        DB::transaction(function () use ($user, $newPassword): void {
            $user->forceFill([
                'password' => Hash::make($newPassword),
            ])->save();

            $this->auditLogService->log(
                action: 'portal_password_changed',
                description: "Orang tua/wali {$user->name} mengubah kata sandi portal.",
                auditable: $user,
                actor: $user,
            );
        });
    }

    /**
     * @param  array<int, int>  $studentIds
     * @return array{
     *     total_billed: string,
     *     total_paid: string,
     *     total_remaining: string,
     *     unpaid_count: int,
     *     overdue_count: int,
     *     payment_count: int
     * }
     */
    private function buildFinancialSummary(array $studentIds): array
    {
        if ($studentIds === []) {
            return [
                'total_billed' => '0.00',
                'total_paid' => '0.00',
                'total_remaining' => '0.00',
                'unpaid_count' => 0,
                'overdue_count' => 0,
                'payment_count' => 0,
            ];
        }

        $invoiceAggregate = Invoice::query()
            ->whereIn('student_id', $studentIds)
            ->where('status', '!=', InvoiceStatus::Cancelled->value)
            ->selectRaw('COALESCE(SUM(total_amount), 0) as total_billed')
            ->selectRaw('COALESCE(SUM(paid_amount), 0) as total_paid')
            ->selectRaw('COALESCE(SUM(remaining_amount), 0) as total_remaining')
            ->first();

        $unpaidCount = Invoice::query()
            ->whereIn('student_id', $studentIds)
            ->unsettled()
            ->count();

        $overdueCount = Invoice::query()
            ->whereIn('student_id', $studentIds)
            ->unsettled()
            ->whereDate('due_date', '<', today())
            ->count();

        $paymentCount = Payment::query()
            ->whereIn('student_id', $studentIds)
            ->where('status', '!=', PaymentStatus::Voided->value)
            ->count();

        return [
            'total_billed' => number_format((float) ($invoiceAggregate->total_billed ?? 0), 2, '.', ''),
            'total_paid' => number_format((float) ($invoiceAggregate->total_paid ?? 0), 2, '.', ''),
            'total_remaining' => number_format((float) ($invoiceAggregate->total_remaining ?? 0), 2, '.', ''),
            'unpaid_count' => $unpaidCount,
            'overdue_count' => $overdueCount,
            'payment_count' => $paymentCount,
        ];
    }
}
